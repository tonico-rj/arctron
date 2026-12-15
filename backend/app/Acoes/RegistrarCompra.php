<?php

namespace App\Acoes;

use App\Dados\DadosCliente;
use App\Dados\DadosCompra;
use App\Dados\DadosItemCompra;
use App\Events\CompraRegistrada;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Produto;
use App\Suporte\Dinheiro;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Registra uma compra de forma idempotente: o mesmo código de referência
 * enviado de novo é ignorado e a compra original é devolvida.
 *
 * Usada pela API e pelas integrações (ex.: WooCommerce), que convertem seus
 * dados para DadosCompra.
 */
class RegistrarCompra
{
    public function executar(DadosCompra $dados): ResultadoRegistroCompra
    {
        // Caminho rápido: reenvio de uma compra já registrada
        if ($existente = $this->buscarExistente($dados->codigoReferencia)) {
            return new ResultadoRegistroCompra($existente, duplicada: true);
        }

        try {
            $compra = DB::transaction(fn () => $this->gravar($dados));
        } catch (UniqueConstraintViolationException $erro) {
            // Corrida: duas requisições com o mesmo código chegaram juntas e
            // passaram pela verificação acima. O índice único do banco barrou
            // a segunda; ela é tratada como duplicada, como no caminho rápido.
            $existente = $this->buscarExistente($dados->codigoReferencia);

            if (! $existente) {
                throw $erro; // violação de outro índice único: erro real
            }

            return new ResultadoRegistroCompra($existente, duplicada: true);
        }

        return new ResultadoRegistroCompra($compra, duplicada: false);
    }

    private function gravar(DadosCompra $dados): Compra
    {
        $cliente = $this->salvarCliente($dados->cliente);

        $compra = Compra::create([
            'codigo_referencia' => $dados->codigoReferencia,
            'cliente_id' => $cliente->id,
            'valor_total' => Dinheiro::deCentavos($dados->valorTotalCentavos),
            'valor_desconto' => Dinheiro::deCentavos($dados->valorDescontoCentavos),
            'data_compra' => $dados->dataCompra,
            'observacoes' => $dados->observacoes,
            'origem' => $dados->origem,
        ]);

        foreach ($this->agruparItens($dados->itens) as $item) {
            $produto = Produto::firstOrCreate(['nome' => $item->nomeProduto]);

            $compra->itens()->create([
                'produto_id' => $produto->id,
                'quantidade' => $item->quantidade,
                'valor_unitario' => Dinheiro::deCentavos($item->valorUnitarioCentavos),
            ]);
        }

        // ShouldDispatchAfterCommit: só é disparado se a transação for confirmada
        CompraRegistrada::dispatch($compra);

        // Recarrega para obter os valores calculados pelo banco (valor_final)
        return $compra->refresh()->load(['cliente', 'itens.produto']);
    }

    /**
     * O CPF identifica o cliente. Se ele já existe, os demais dados são
     * atualizados com os mais recentes (e-mail novo, mudança de cidade...).
     */
    private function salvarCliente(DadosCliente $dados): Cliente
    {
        return Cliente::updateOrCreate(
            ['cpf' => $dados->cpf],
            [
                'nome' => $dados->nome,
                'email' => $dados->email,
                'cidade' => $dados->cidade,
                'uf' => $dados->uf,
            ],
        );
    }

    /**
     * Junta itens do mesmo produto em uma linha, somando as quantidades
     * (o banco permite um produto por compra).
     *
     * @param  list<DadosItemCompra>  $itens
     * @return list<DadosItemCompra>
     */
    private function agruparItens(array $itens): array
    {
        $agrupados = [];

        foreach ($itens as $item) {
            $chave = DadosItemCompra::chaveProduto($item->nomeProduto);
            $anterior = $agrupados[$chave] ?? null;

            if ($anterior && $anterior->valorUnitarioCentavos !== $item->valorUnitarioCentavos) {
                // A validação da requisição já impede isso; proteção para outras origens
                throw new InvalidArgumentException(
                    "Produto \"{$item->nomeProduto}\" repetido com valores unitários diferentes."
                );
            }

            $agrupados[$chave] = new DadosItemCompra(
                nomeProduto: $anterior->nomeProduto ?? $item->nomeProduto,
                quantidade: ($anterior->quantidade ?? 0) + $item->quantidade,
                valorUnitarioCentavos: $item->valorUnitarioCentavos,
            );
        }

        return array_values($agrupados);
    }

    private function buscarExistente(string $codigoReferencia): ?Compra
    {
        return Compra::with(['cliente', 'itens.produto'])
            ->where('codigo_referencia', $codigoReferencia)
            ->first();
    }
}
