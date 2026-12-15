<?php

namespace App\Consultas;

use App\Models\Compra;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Listagem de compras com filtros, ordenação e paginação.
 */
class ConsultarCompras
{
    public function __construct(private FiltrarCompras $filtrarCompras) {}

    /**
     * @return LengthAwarePaginator<int, Compra>
     */
    public function executar(FiltrosCompras $filtros): LengthAwarePaginator
    {
        $consulta = Compra::query()->with(['cliente', 'itens.produto']);

        $this->filtrarCompras->aplicar($consulta, $filtros);

        return $consulta
            ->orderBy($filtros->ordenarPor, $filtros->direcao)
            // Desempate estável: sem ele, compras com a mesma data podem
            // aparecer em páginas diferentes a cada requisição
            ->orderBy('id', $filtros->direcao)
            ->paginate($filtros->porPagina)
            ->withQueryString();
    }
}
