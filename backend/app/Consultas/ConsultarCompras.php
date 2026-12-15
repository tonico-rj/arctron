<?php

namespace App\Consultas;

use App\Models\Compra;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Listagem de compras com filtros, ordenação e paginação.
 */
class ConsultarCompras
{
    /**
     * @return LengthAwarePaginator<int, Compra>
     */
    public function executar(FiltrosCompras $filtros): LengthAwarePaginator
    {
        $consulta = Compra::query()->with(['cliente', 'itens.produto']);

        $this->aplicarFiltros($consulta, $filtros);

        return $consulta
            ->orderBy($filtros->ordenarPor, $filtros->direcao)
            // Desempate estável: sem ele, compras com a mesma data podem
            // aparecer em páginas diferentes a cada requisição
            ->orderBy('id', $filtros->direcao)
            ->paginate($filtros->porPagina)
            ->withQueryString();
    }

    /**
     * @param  Builder<Compra>  $consulta
     */
    private function aplicarFiltros(Builder $consulta, FiltrosCompras $filtros): void
    {
        $consulta
            ->when($filtros->busca, fn (Builder $q, string $texto) => $q->where(
                // Agrupado em parênteses: (código LIKE ... OR cliente LIKE ...) AND demais filtros
                fn (Builder $grupo) => $grupo
                    ->whereLike('codigo_referencia', $this->contendo($texto))
                    ->orWhereHas('cliente', fn (Builder $cliente) => $cliente
                        ->whereLike('nome', $this->contendo($texto))
                        ->orWhereLike('email', $this->contendo($texto))
                        ->when(
                            preg_replace('/\D/', '', $texto),
                            fn (Builder $c, string $digitos) => $c->orWhereLike('cpf', $this->contendo($digitos)),
                        )
                    )
            ))
            ->when($filtros->codigoReferencia, fn (Builder $q, string $codigo) => $q->whereLike('codigo_referencia', $this->contendo($codigo)))
            ->when($filtros->clienteNome, fn (Builder $q, string $nome) => $q->whereHas('cliente', fn (Builder $c) => $c->whereLike('nome', $this->contendo($nome))))
            ->when($filtros->clienteEmail, fn (Builder $q, string $email) => $q->whereHas('cliente', fn (Builder $c) => $c->whereLike('email', $this->contendo($email))))
            ->when($filtros->clienteCpf, fn (Builder $q, string $cpf) => $q->whereHas('cliente', fn (Builder $c) => $c->whereLike('cpf', $this->contendo($cpf))))
            ->when($filtros->uf, fn (Builder $q, string $uf) => $q->whereRelation('cliente', 'uf', $uf))
            ->when($filtros->origem, fn (Builder $q, $origem) => $q->where('origem', $origem))
            ->when($filtros->dataInicio, fn (Builder $q, $inicio) => $q->where('data_compra', '>=', $inicio))
            // "< dia seguinte" inclui o dia final inteiro e ainda usa o índice de data_compra
            ->when($filtros->dataFim, fn (Builder $q, $fim) => $q->where(
                'data_compra', '<', CarbonImmutable::instance($fim)->addDay()
            ))
            ->when($filtros->valorMinimo !== null, fn (Builder $q) => $q->where('valor_total', '>=', $filtros->valorMinimo))
            ->when($filtros->valorMaximo !== null, fn (Builder $q) => $q->where('valor_total', '<=', $filtros->valorMaximo));
    }

    /**
     * Monta o padrão "contém" do LIKE, escapando % e _ digitados pelo usuário
     * para que sejam buscados literalmente (e não como curingas).
     */
    private function contendo(string $texto): string
    {
        return '%'.addcslashes($texto, '%_\\').'%';
    }
}
