<?php

namespace App\Http\Controllers;

use App\Consultas\CalcularIndicadores;
use App\Http\Requests\IndicadoresRequest;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Indicadores', weight: 2)]
class IndicadorController extends Controller
{
    /**
     * Indicadores agregados
     *
     * Totais e médias de compras, descontos e produtos; rankings por cliente
     * (pelo valor pago) e por produto (pelo valor vendido); vendas por UF e
     * evolução mensal.
     *
     * Aceita **os mesmos filtros** da listagem de compras: os números sempre
     * correspondem às compras que a listagem retornaria. Valores de produtos são
     * brutos (o desconto é dado na compra inteira). Resultados ficam em cache e
     * são atualizados a cada compra registrada.
     *
     * @unauthenticated
     */
    public function __invoke(IndicadoresRequest $request, CalcularIndicadores $calcularIndicadores): JsonResponse
    {
        return response()->json([
            'data' => $calcularIndicadores->executar($request->paraFiltros(), $request->limite()),
        ]);
    }
}
