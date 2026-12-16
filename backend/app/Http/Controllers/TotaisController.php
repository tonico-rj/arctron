<?php

namespace App\Http\Controllers;

use App\Consultas\TotaisAgrupados;
use App\Http\Requests\TotaisRequest;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

#[Group('Indicadores', weight: 2)]
class TotaisController extends Controller
{
    /**
     * Totais por cliente
     *
     * Todos os clientes das compras filtradas, com quantidade de compras, valor
     * bruto, descontos, valor pago e ticket médio, de quem mais pagou para quem
     * menos pagou. É a lista completa do ranking por cliente de
     * `GET /api/indicadores` (mesmos números), com paginação.
     *
     * Aceita **os mesmos filtros** da listagem de compras.
     *
     * @unauthenticated
     */
    public function clientes(TotaisRequest $request, TotaisAgrupados $totais): JsonResponse
    {
        return $this->resposta($totais->paginarPorCliente($request->paraFiltros()));
    }

    /**
     * Totais por produto
     *
     * Todos os produtos das compras filtradas, com unidades vendidas, valor
     * vendido, média por compra e preço médio, do mais vendido (em valor) para o
     * menos vendido. É a lista completa do ranking por produto de
     * `GET /api/indicadores`, com paginação. Valores brutos: o desconto é dado
     * na compra inteira.
     *
     * Aceita **os mesmos filtros** da listagem de compras.
     *
     * @unauthenticated
     */
    public function produtos(TotaisRequest $request, TotaisAgrupados $totais): JsonResponse
    {
        return $this->resposta($totais->paginarPorProduto($request->paraFiltros()));
    }

    /**
     * @param  LengthAwarePaginator<int, array<string, mixed>>  $pagina
     */
    private function resposta(LengthAwarePaginator $pagina): JsonResponse
    {
        return response()->json([
            'data' => $pagina->items(),
            'meta' => [
                'current_page' => $pagina->currentPage(),
                'per_page' => $pagina->perPage(),
                'total' => $pagina->total(),
                'last_page' => $pagina->lastPage(),
            ],
        ]);
    }
}
