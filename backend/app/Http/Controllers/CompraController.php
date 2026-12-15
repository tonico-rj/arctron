<?php

namespace App\Http\Controllers;

use App\Acoes\RegistrarCompra;
use App\Consultas\ConsultarCompras;
use App\Http\Requests\ListarComprasRequest;
use App\Http\Requests\RegistrarCompraRequest;
use App\Http\Resources\CompraResource;
use App\Models\Compra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CompraController extends Controller
{
    /**
     * Lista compras com filtros (ver ListarComprasRequest), ordenação e paginação.
     */
    public function index(ListarComprasRequest $request, ConsultarCompras $consultarCompras): AnonymousResourceCollection
    {
        return CompraResource::collection($consultarCompras->executar($request->paraFiltros()));
    }

    public function show(Compra $compra): CompraResource
    {
        return CompraResource::make($compra->load(['cliente', 'itens.produto']));
    }

    /**
     * Registra uma compra.
     *
     * 201: compra nova. 200: código de referência já registrado; o envio é
     * ignorado e a compra original é devolvida com "duplicada": true.
     * Responder 200 (e não erro) evita que integrações como webhooks do
     * WooCommerce fiquem reenviando a mesma compra.
     */
    public function store(RegistrarCompraRequest $request, RegistrarCompra $registrarCompra): JsonResponse
    {
        $resultado = $registrarCompra->executar($request->paraDados());

        return CompraResource::make($resultado->compra)
            ->additional(['duplicada' => $resultado->duplicada])
            ->response()
            ->setStatusCode($resultado->duplicada ? 200 : 201);
    }
}
