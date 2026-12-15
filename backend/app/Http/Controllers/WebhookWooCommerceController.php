<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ValidarAssinaturaWooCommerce;
use App\Jobs\ImportarPedidoWooCommerce;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

#[Group('Integrações', weight: 3)]
class WebhookWooCommerceController extends Controller
{
    /** Eventos de pedido tratados; os demais são aceitos e ignorados */
    private const EVENTOS = ['order.created', 'order.updated'];

    /**
     * Webhook de pedidos do WooCommerce
     *
     * Recebe os eventos `order.created` e `order.updated` de uma loja WooCommerce.
     * O pedido é processado na fila: quando estiver pago (`processing` ou `completed`),
     * vira uma compra com código `WC-{número do pedido}`, passando pelas mesmas
     * validações de `POST /compras`. Reenvios do mesmo pedido são ignorados.
     *
     * A autenticação é feita pela assinatura HMAC-SHA256 do corpo, calculada com o
     * segredo configurado no webhook (variável `WOOCOMMERCE_SEGREDO_WEBHOOK`).
     *
     * @unauthenticated
     */
    #[HeaderParameter('X-WC-Webhook-Signature', 'Assinatura do corpo: base64(HMAC-SHA256(corpo, segredo)).', required: true, example: 'q2Z0Yk1hc2lnbmF0dXJhLWRlLWV4ZW1wbG8=')]
    #[HeaderParameter('X-WC-Webhook-Topic', 'Evento do WooCommerce.', example: 'order.updated')]
    #[Response(202, 'Pedido recebido e enviado para processamento', type: 'array{mensagem: string}')]
    #[Response(200, 'Ping do WooCommerce ou evento ignorado', type: 'array{mensagem: string}')]
    #[Response(401, 'Assinatura inválida', type: 'array{message: string}')]
    public function __invoke(Request $request): JsonResponse
    {
        if (ValidarAssinaturaWooCommerce::ehPing($request)) {
            return response()->json(['mensagem' => 'Webhook conectado.']);
        }

        $evento = $request->header('X-WC-Webhook-Topic');

        if (! in_array($evento, self::EVENTOS, true) || ! $request->filled('id')) {
            Log::info('WooCommerce: evento ignorado.', ['evento' => $evento, 'campos' => array_keys($request->all()), 'corpo' => mb_substr($request->getContent(), 0, 300)]);

            return response()->json(['mensagem' => "Evento \"{$evento}\" ignorado."]);
        }

        ImportarPedidoWooCommerce::dispatch($request->all());

        return response()->json(['mensagem' => 'Pedido recebido.'], 202);
    }
}
