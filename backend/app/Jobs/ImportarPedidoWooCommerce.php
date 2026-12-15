<?php

namespace App\Jobs;

use App\Acoes\RegistrarCompra;
use App\Enums\OrigemCompra;
use App\Http\Requests\RegistrarCompraRequest;
use App\Integracoes\WooCommerce\ConversorPedido;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Transforma um pedido recebido pelo webhook do WooCommerce em compra.
 *
 * Roda na fila: o webhook responde na hora e uma falha temporária (banco
 * fora do ar, por exemplo) é tentada de novo, sem o WooCommerce precisar
 * reenviar. Pedido com dados inválidos (sem CPF, por exemplo) não adianta
 * tentar de novo: falha direto e fica registrado em failed_jobs e no log.
 */
class ImportarPedidoWooCommerce implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    /**
     * @param  array<string, mixed>  $pedido
     */
    public function __construct(public array $pedido) {}

    public function handle(ConversorPedido $conversor, RegistrarCompra $registrarCompra): void
    {
        $contexto = ['pedido' => $this->pedido['id'] ?? null, 'status' => $this->pedido['status'] ?? null];

        if (! $conversor->pago($this->pedido)) {
            Log::info('WooCommerce: pedido ainda não pago, ignorado.', $contexto);

            return;
        }

        try {
            $dados = $this->validar($conversor->paraEntrada($this->pedido));
        } catch (ValidationException $erro) {
            Log::warning('WooCommerce: pedido com dados inválidos.', $contexto + ['erros' => $erro->errors()]);
            $this->fail($erro);

            return;
        }

        $resultado = $registrarCompra->executar(RegistrarCompraRequest::criarDados($dados, OrigemCompra::WooCommerce));

        Log::info('WooCommerce: pedido importado.', $contexto + [
            'compra' => $resultado->compra->id,
            'duplicada' => $resultado->duplicada,
        ]);
    }

    /**
     * Mesmas regras de POST /api/compras (CPF, UF, soma dos produtos...).
     *
     * @param  array<string, mixed>  $entrada
     * @return array<string, mixed>
     */
    private function validar(array $entrada): array
    {
        $requisicao = new RegistrarCompraRequest;

        return Validator::make(
            RegistrarCompraRequest::normalizar($entrada),
            $requisicao->rules(),
            attributes: $requisicao->attributes(),
        )
            ->after(RegistrarCompraRequest::validarRegrasDeNegocio(...))
            ->validate();
    }
}
