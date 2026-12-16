<?php

namespace App\Consultas;

use App\Models\Compra;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Totais e médias de compras por cliente e por produto (item 3 do enunciado).
 *
 * A mesma consulta serve ao ranking do painel (primeiras linhas, em
 * CalcularIndicadores) e à lista completa paginada: os números dos dois
 * nunca divergem.
 */
class TotaisAgrupados
{
    public function __construct(private FiltrarCompras $filtrarCompras) {}

    /**
     * Todos os clientes das compras filtradas, de quem mais pagou para quem menos pagou.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginarPorCliente(FiltrosCompras $filtros): LengthAwarePaginator
    {
        return $this->porCliente($this->compras($filtros))
            ->paginate($filtros->porPagina)
            ->through(fn (object $linha) => self::linhaCliente($linha));
    }

    /**
     * Todos os produtos das compras filtradas, do mais vendido (em valor) para o menos vendido.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginarPorProduto(FiltrosCompras $filtros): LengthAwarePaginator
    {
        return $this->porProduto($this->compras($filtros))
            ->paginate($filtros->porPagina)
            ->through(fn (object $linha) => self::linhaProduto($linha));
    }

    /**
     * @param  Builder<Compra>  $compras  compras já filtradas
     */
    public function porCliente(Builder $compras): QueryBuilder
    {
        return (clone $compras)->toBase()
            ->join('clientes', 'clientes.id', '=', 'compras.cliente_id')
            ->groupBy('clientes.id', 'clientes.nome', 'clientes.cidade', 'clientes.uf')
            ->selectRaw('
                clientes.id, clientes.nome, clientes.cidade, clientes.uf,
                COUNT(*) AS quantidade_compras,
                SUM(compras.valor_total) AS soma_valor_total,
                SUM(compras.valor_desconto) AS soma_valor_desconto,
                SUM(compras.valor_final) AS soma_valor_final,
                ROUND(AVG(compras.valor_final), 2) AS media_valor_final
            ')
            ->orderByDesc('soma_valor_final')
            // Desempate estável: a mesma posição em todas as páginas
            ->orderBy('clientes.id');
    }

    /**
     * Valores de produtos vêm dos itens (preço praticado × quantidade), sem o
     * desconto, que é concedido na compra como um todo.
     *
     * @param  Builder<Compra>  $compras  compras já filtradas
     */
    public function porProduto(Builder $compras): QueryBuilder
    {
        return DB::table('itens_compra')
            ->whereIn('itens_compra.compra_id', (clone $compras)->select('compras.id'))
            ->join('produtos', 'produtos.id', '=', 'itens_compra.produto_id')
            ->groupBy('produtos.id', 'produtos.nome')
            ->selectRaw('
                produtos.id, produtos.nome,
                COUNT(*) AS quantidade_compras,
                SUM(itens_compra.quantidade) AS quantidade_vendida,
                SUM(itens_compra.valor_total) AS soma_valor_total,
                ROUND(AVG(itens_compra.valor_total), 2) AS media_valor_por_compra,
                ROUND(SUM(itens_compra.valor_total) / SUM(itens_compra.quantidade), 2) AS valor_medio_unitario
            ')
            ->orderByDesc('soma_valor_total')
            ->orderBy('produtos.id');
    }

    /**
     * @return array<string, mixed>
     */
    public static function linhaCliente(object $linha): array
    {
        return [
            'cliente' => [
                'id' => (int) $linha->id,
                'nome' => $linha->nome,
                'cidade' => $linha->cidade,
                'uf' => $linha->uf,
            ],
            'quantidade_compras' => (int) $linha->quantidade_compras,
            'soma_valor_total' => $linha->soma_valor_total,
            'soma_valor_desconto' => $linha->soma_valor_desconto,
            'soma_valor_final' => $linha->soma_valor_final,
            'media_valor_final' => $linha->media_valor_final,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function linhaProduto(object $linha): array
    {
        return [
            'produto' => ['id' => (int) $linha->id, 'nome' => $linha->nome],
            // Um produto aparece uma vez por compra (índice único), então o
            // número de linhas é o número de compras que o incluíram
            'quantidade_compras' => (int) $linha->quantidade_compras,
            'quantidade_vendida' => (int) $linha->quantidade_vendida,
            'soma_valor_total' => $linha->soma_valor_total,
            'media_valor_por_compra' => $linha->media_valor_por_compra,
            'valor_medio_unitario' => $linha->valor_medio_unitario,
        ];
    }

    /**
     * @return Builder<Compra>
     */
    private function compras(FiltrosCompras $filtros): Builder
    {
        $compras = Compra::query();
        $this->filtrarCompras->aplicar($compras, $filtros);

        return $compras;
    }
}
