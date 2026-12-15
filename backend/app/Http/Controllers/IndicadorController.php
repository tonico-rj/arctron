<?php

namespace App\Http\Controllers;

use App\Consultas\CalcularIndicadores;
use App\Http\Requests\IndicadoresRequest;
use Illuminate\Http\JsonResponse;

class IndicadorController extends Controller
{
    /**
     * Dados agregados das compras, respeitando os mesmos filtros da listagem.
     */
    public function __invoke(IndicadoresRequest $request, CalcularIndicadores $calcularIndicadores): JsonResponse
    {
        return response()->json([
            'data' => $calcularIndicadores->executar($request->paraFiltros(), $request->limite()),
        ]);
    }
}
