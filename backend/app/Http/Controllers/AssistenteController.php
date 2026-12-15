<?php

namespace App\Http\Controllers;

use App\Assistente\AssistenteIndisponivel;
use App\Assistente\AssistenteVendas;
use App\Assistente\ProvedorAssistente;
use App\Http\Requests\PerguntarAssistenteRequest;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;

#[Group('Assistente', weight: 4)]
class AssistenteController extends Controller
{
    /**
     * Situação do assistente
     *
     * Informa se o assistente de IA está configurado (chave do provedor no
     * .env) e qual modelo ele usa.
     *
     * @unauthenticated
     */
    public function show(ProvedorAssistente $provedor): JsonResponse
    {
        return response()->json([
            'data' => [
                'configurado' => $provedor->configurado(),
                'modelo' => $provedor->modelo(),
            ],
        ]);
    }

    /**
     * Perguntar ao assistente
     *
     * Responde em português a uma pergunta sobre as vendas. O modelo de IA não
     * acessa o banco diretamente: ele só chama consultas prontas (indicadores,
     * busca de compras e clientes sem comprar), e a lista das consultas usadas
     * volta em `ferramentas_usadas`.
     *
     * A conversa não fica guardada no servidor: envie as mensagens anteriores em
     * `historico` para perguntas de continuação ("e no mês passado?").
     * Limite de 10 perguntas por minuto.
     *
     * @unauthenticated
     */
    #[Response(503, 'Assistente não configurado ou provedor indisponível', type: 'array{message: string}')]
    public function store(PerguntarAssistenteRequest $request, AssistenteVendas $assistente): JsonResponse
    {
        try {
            $resposta = $assistente->perguntar($request->pergunta(), $request->historico());
        } catch (AssistenteIndisponivel $erro) {
            return response()->json(['message' => $erro->getMessage()], 503);
        }

        return response()->json([
            'data' => [
                'resposta' => $resposta->texto,
                'ferramentas_usadas' => $resposta->ferramentasUsadas,
            ],
        ]);
    }
}
