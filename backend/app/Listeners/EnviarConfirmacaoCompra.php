<?php

namespace App\Listeners;

use App\Events\CompraRegistrada;
use App\Mail\CompraConfirmada;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/**
 * Envia ao cliente o e-mail de confirmação da compra.
 *
 * ShouldQueue: roda no worker da fila (RabbitMQ), então a API responde
 * imediatamente, sem esperar o servidor de e-mail.
 */
class EnviarConfirmacaoCompra implements ShouldQueue
{
    /** Tentativas antes de considerar o envio como falho */
    public int $tries = 3;

    /** Segundos de espera entre as tentativas */
    public int $backoff = 30;

    public function handle(CompraRegistrada $evento): void
    {
        $compra = $evento->compra->loadMissing(['cliente', 'itens.produto']);

        Mail::to($compra->cliente->email, $compra->cliente->nome)
            ->send(new CompraConfirmada($compra));
    }
}
