<?php

namespace App\Http\Controllers;

use App\Acoes\RegistrarCompra;
use App\Consultas\ConsultarCompras;
use App\Http\Requests\ListarComprasRequest;
use App\Http\Requests\RegistrarCompraRequest;
use App\Http\Resources\CompraResource;
use App\Models\Compra;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

// Os comentários dos métodos públicos viram o texto da documentação (/docs/api)
#[Group('Compras', weight: 1)]
class CompraController extends Controller
{
    /**
     * Listar compras
     *
     * Lista compras com filtros, ordenação e paginação. Todos os filtros são
     * opcionais e podem ser combinados. Textos são buscados por "contém", sem
     * diferenciar maiúsculas e minúsculas.
     *
     * @unauthenticated
     */
    public function index(ListarComprasRequest $request, ConsultarCompras $consultarCompras): AnonymousResourceCollection
    {
        return CompraResource::collection($consultarCompras->executar($request->paraFiltros()));
    }

    /**
     * Consultar uma compra
     *
     * Retorna a compra com cliente e produtos.
     *
     * @unauthenticated
     */
    public function show(Compra $compra): CompraResource
    {
        return CompraResource::make($compra->load(['cliente', 'itens.produto']));
    }

    /**
     * Registrar uma compra
     *
     * Registra a compra, cadastrando ou atualizando o cliente (identificado pelo
     * CPF) e os produtos (identificados pelo nome). Um e-mail de confirmação é
     * enviado ao cliente pela fila.
     *
     * **Idempotente:** se o `codigo_referencia` já foi registrado, o envio é
     * ignorado e a compra original é devolvida com `"duplicada": true` e status
     * 200. Responder 200 (e não erro) evita que integrações como webhooks
     * fiquem reenviando a mesma compra.
     *
     * Regras: CPF válido (com ou sem pontuação); soma dos produtos
     * (quantidade × valor unitário) igual a `valor_total`; desconto entre 0 e o
     * total; o mesmo produto pode aparecer mais de uma vez com o mesmo valor
     * unitário (as quantidades são somadas).
     */
    #[Response(201, 'Compra registrada', type: 'array{data: CompraResource, duplicada: false}')]
    #[Response(200, 'Código de referência já registrado: envio ignorado, compra original devolvida', type: 'array{data: CompraResource, duplicada: true}')]
    #[Response(400, 'O corpo da requisição não é um JSON válido', type: 'array{message: string, detalhe: string}')]
    public function store(RegistrarCompraRequest $request, RegistrarCompra $registrarCompra): JsonResponse
    {
        $resultado = $registrarCompra->executar($request->paraDados());

        return CompraResource::make($resultado->compra)
            ->additional(['duplicada' => $resultado->duplicada])
            ->response()
            ->setStatusCode($resultado->duplicada ? 200 : 201);
    }
}
