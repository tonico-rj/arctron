<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Confere se a requisição veio mesmo do WooCommerce: ele assina o corpo com
 * HMAC-SHA256 usando o segredo configurado no webhook e envia o resultado
 * (base64) no cabeçalho X-WC-Webhook-Signature.
 */
class ValidarAssinaturaWooCommerce
{
    public const CABECALHO = 'X-WC-Webhook-Signature';

    public function handle(Request $request, Closure $next): Response
    {
        $segredo = config('services.woocommerce.segredo_webhook');

        if (blank($segredo)) {
            return response()->json([
                'message' => 'Integração com o WooCommerce não configurada (WOOCOMMERCE_SEGREDO_WEBHOOK).',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        // Ao criar o webhook, o WooCommerce envia um "ping" sem assinatura
        // (corpo "webhook_id=N") e só ativa o webhook se receber 2xx. O ping
        // não executa nada, então pode passar sem assinatura.
        if (self::ehPing($request)) {
            return $next($request);
        }

        $esperada = base64_encode(hash_hmac('sha256', $request->getContent(), $segredo, true));

        // hash_equals compara em tempo constante (evita ataque por tempo de resposta)
        if (! hash_equals($esperada, (string) $request->header(self::CABECALHO))) {
            return response()->json(['message' => 'Assinatura do webhook inválida.'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }

    public static function ehPing(Request $request): bool
    {
        return ! $request->hasHeader(self::CABECALHO)
            && preg_match('/^webhook_id=\d+$/', trim($request->getContent())) === 1;
    }
}
