<?php

use App\Jobs\EnviarEmailTesteAmbiente;
use Illuminate\Support\Facades\Artisan;

// Diagnóstico: envia um e-mail pela fila. Confira em http://localhost:8025
Artisan::command('ambiente:testar-fila {email=teste@arctron.local}', function (string $email) {
    EnviarEmailTesteAmbiente::dispatch($email);

    $this->info("E-mail de teste enviado para a fila. Destinatário: {$email}");
})->purpose('Envia um e-mail de teste pela fila para validar RabbitMQ, worker e Mailpit');
