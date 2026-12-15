<?php

namespace App\Http\Controllers;

use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Throwable;

/**
 * Verifica se a API consegue se comunicar com os serviços dos quais depende.
 *
 * Retorna 200 quando tudo está ok e 503 quando algum serviço falha,
 * permitindo o uso em healthchecks e monitoramento.
 */
#[Group('Ambiente', weight: 5)]
class SaudeController extends Controller
{
    /**
     * Saúde da API
     *
     * Informa se a API consegue se comunicar com o banco de dados e com a fila.
     *
     * @unauthenticated
     */
    #[Response(503, 'Algum serviço está indisponível', type: 'array{status: "falha", servicos: array<string, array{ok: bool, mensagem: string}>}')]
    public function __invoke(): JsonResponse
    {
        $servicos = [
            'banco' => $this->verificar(fn () => DB::select('SELECT 1')),
            // size() obriga o driver da fila a abrir conexão com o broker
            'fila' => $this->verificar(fn () => Queue::connection()->size()),
        ];

        $tudoOk = collect($servicos)->every(fn (array $servico) => $servico['ok']);

        return response()->json([
            'status' => $tudoOk ? 'ok' : 'falha',
            'servicos' => $servicos,
        ], $tudoOk ? 200 : 503);
    }

    /**
     * Executa a verificação e converte exceções em um resultado legível.
     *
     * @return array{ok: bool, mensagem: string}
     */
    private function verificar(callable $verificacao): array
    {
        try {
            $verificacao();

            return ['ok' => true, 'mensagem' => 'Conectado'];
        } catch (Throwable $erro) {
            // Em produção não expomos detalhes internos da exceção
            return [
                'ok' => false,
                'mensagem' => app()->hasDebugModeEnabled() ? $erro->getMessage() : 'Indisponível',
            ];
        }
    }
}
