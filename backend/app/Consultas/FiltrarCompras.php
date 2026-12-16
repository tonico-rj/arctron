<?php

namespace App\Consultas;

use App\Models\Compra;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aplica os filtros de compras a uma consulta. Compartilhado pela listagem e
 * pelos indicadores, para que ambos considerem exatamente as mesmas compras.
 */
class FiltrarCompras
{
    // Colunas sempre qualificadas com "compras.": a consulta pode receber
    // JOINs (ex.: indicadores com clientes/produtos) e evitamos ambiguidade.

    /**
     * @param  Builder<Compra>  $consulta
     */
    public function aplicar(Builder $consulta, FiltrosCompras $filtros): void
    {
        $consulta
            ->when($filtros->busca, fn (Builder $q, string $texto) => $q->where(
                // Agrupado em parênteses: (código LIKE ... OR cliente LIKE ...) AND demais filtros
                fn (Builder $grupo) => $grupo
                    ->whereLike('compras.codigo_referencia', self::contendo($texto))
                    ->orWhereHas('cliente', fn (Builder $cliente) => $cliente
                        ->whereLike('nome', self::contendo($texto))
                        ->orWhereLike('email', self::contendo($texto))
                        ->when(
                            self::digitosDeCpf($texto),
                            fn (Builder $c, string $digitos) => $c->orWhereLike('cpf', self::contendo($digitos)),
                        )
                    )
            ))
            ->when($filtros->codigoReferencia, fn (Builder $q, string $codigo) => $q->whereLike('compras.codigo_referencia', self::contendo($codigo)))
            ->when($filtros->clienteNome, fn (Builder $q, string $nome) => $q->whereHas('cliente', fn (Builder $c) => $c->whereLike('nome', self::contendo($nome))))
            ->when($filtros->clienteEmail, fn (Builder $q, string $email) => $q->whereHas('cliente', fn (Builder $c) => $c->whereLike('email', self::contendo($email))))
            ->when($filtros->clienteCpf, fn (Builder $q, string $cpf) => $q->whereHas('cliente', fn (Builder $c) => $c->whereLike('cpf', self::contendo($cpf))))
            ->when($filtros->uf, fn (Builder $q, string $uf) => $q->whereRelation('cliente', 'uf', $uf))
            ->when($filtros->origem, fn (Builder $q, $origem) => $q->where('compras.origem', $origem))
            ->when($filtros->dataInicio, fn (Builder $q, $inicio) => $q->where('compras.data_compra', '>=', $inicio))
            // "< dia seguinte" inclui o dia final inteiro e ainda usa o índice de data_compra
            ->when($filtros->dataFim, fn (Builder $q, $fim) => $q->where(
                'compras.data_compra', '<', CarbonImmutable::instance($fim)->addDay()
            ))
            ->when($filtros->valorMinimo !== null, fn (Builder $q) => $q->where('compras.valor_total', '>=', $filtros->valorMinimo))
            ->when($filtros->valorMaximo !== null, fn (Builder $q) => $q->where('compras.valor_total', '<=', $filtros->valorMaximo));
    }

    /**
     * Dígitos do termo de busca, se ele parecer um CPF (só números, pontos,
     * traço e espaços): "529.982" vira "529982". Para qualquer outro termo,
     * como "WC-1", devolve null e o CPF não entra na busca; sem isso o "1"
     * de "WC-1" encontraria quase todos os clientes.
     */
    public static function digitosDeCpf(string $texto): ?string
    {
        if (! preg_match('/^[\d.\-\s]+$/', $texto)) {
            return null;
        }

        $digitos = preg_replace('/\D/', '', $texto);

        return $digitos === '' ? null : $digitos;
    }

    /**
     * Monta o padrão "contém" do LIKE, escapando % e _ digitados pelo usuário
     * para que sejam buscados literalmente (e não como curingas).
     */
    public static function contendo(string $texto): string
    {
        return '%'.addcslashes($texto, '%_\\').'%';
    }
}
