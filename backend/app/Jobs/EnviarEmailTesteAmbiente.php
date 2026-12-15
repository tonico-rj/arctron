<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Job de diagnóstico: confirma a cadeia completa
 * API -> fila (RabbitMQ) -> worker -> servidor de e-mail (Mailpit).
 */
class EnviarEmailTesteAmbiente implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $destinatario) {}

    public function handle(): void
    {
        Mail::raw(
            'Se você está lendo isto, a fila e o envio de e-mails estão funcionando.',
            fn ($mensagem) => $mensagem->to($this->destinatario)->subject('Arctron: teste do ambiente'),
        );
    }
}
