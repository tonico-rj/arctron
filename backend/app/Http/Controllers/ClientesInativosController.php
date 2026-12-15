<?php

namespace App\Http\Controllers;

use App\Consultas\ConsultarClientesInativos;
use App\Http\Requests\ClientesInativosRequest;
use Carbon\CarbonImmutable;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Indicadores', weight: 2)]
class ClientesInativosController extends Controller
{
    /**
     * Clientes sem comprar
     *
     * Quantos clientes estão em cada faixa de dias desde a última compra (até 30,
     * 31 a 60, 61 a 90 e mais de 90 dias), contados até hoje, e a lista paginada
     * dos clientes, de quem está há mais tempo sem comprar para o mais recente.
     *
     * O período do painel **não** se aplica: a última compra é sempre a mais
     * recente de todas. Aceita busca (nome, e-mail ou CPF), estado e origem.
     *
     * @unauthenticated
     */
    public function __invoke(ClientesInativosRequest $request, ConsultarClientesInativos $consultar): JsonResponse
    {
        $resultado = $consultar->executar($request->busca(), $request->uf(), $request->origem(), $request->faixa(), $request->porPagina());
        $clientes = $resultado['clientes'];

        return response()->json([
            'data' => [
                /** Data usada como "hoje" no cálculo dos dias. */
                'referencia' => $resultado['referencia'],
                'faixas' => $resultado['faixas'],
                'clientes' => collect($clientes->items())->map(fn (object $linha) => [
                    'cliente' => [
                        'id' => (int) $linha->id,
                        'nome' => $linha->nome,
                        'email' => $linha->email,
                        'cidade' => $linha->cidade,
                        'uf' => $linha->uf,
                    ],
                    'ultima_compra' => CarbonImmutable::parse($linha->ultima_compra)->toIso8601String(),
                    'dias_sem_comprar' => (int) $linha->dias_sem_comprar,
                    'faixa' => $linha->faixa,
                    'quantidade_compras' => (int) $linha->quantidade_compras,
                    'soma_valor_final' => $linha->soma_valor_final,
                ])->all(),
            ],
            'meta' => [
                'current_page' => $clientes->currentPage(),
                'per_page' => $clientes->perPage(),
                'total' => $clientes->total(),
                'last_page' => $clientes->lastPage(),
            ],
        ]);
    }
}
