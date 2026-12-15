<?php

namespace App\Http\Controllers;

use App\Acoes\RegistrarCompra;
use App\Http\Requests\RegistrarCompraRequest;
use App\Http\Resources\CompraResource;
use Illuminate\Http\JsonResponse;

class CompraController extends Controller
{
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
