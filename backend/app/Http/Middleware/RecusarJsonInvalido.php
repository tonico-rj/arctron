<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Por padrão o Laravel trata um JSON malformado como corpo vazio, e o
 * integrador recebe "campo obrigatório" para todos os campos, sem entender
 * o motivo. Aqui respondemos 400 com a causa real.
 */
class RecusarJsonInvalido
{
    public function handle(Request $request, Closure $next): Response
    {
        $conteudo = $request->getContent();

        if ($request->isJson() && trim($conteudo) !== '') {
            json_decode($conteudo);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return response()->json([
                    'message' => 'O corpo da requisição não é um JSON válido (verifique a sintaxe e se o texto está em UTF-8).',
                    'detalhe' => json_last_error_msg(),
                ], Response::HTTP_BAD_REQUEST);
            }
        }

        return $next($request);
    }
}
