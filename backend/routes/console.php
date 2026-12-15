<?php

use App\Jobs\EnviarEmailTesteAmbiente;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

// Gera um token para um sistema externo enviar compras (POST /api/compras).
// Cada sistema (ex.: "woocommerce") tem seu próprio usuário técnico, para
// que o acesso possa ser revogado individualmente.
Artisan::command('api:gerar-token {sistema=integracao : Nome do sistema que usará o token}', function (string $sistema) {
    $identificador = Str::slug($sistema);

    $usuario = User::firstOrCreate(
        ['email' => "{$identificador}@integracao.arctron.local"],
        // Usuário técnico: não faz login por senha, só usa token
        ['name' => "Integração {$sistema}", 'password' => Str::password(32)],
    );

    $token = $usuario->createToken($identificador)->plainTextToken;

    $this->info("Token gerado para \"{$sistema}\". Guarde-o: ele não será exibido novamente.");
    $this->newLine();
    $this->line($token);
    $this->newLine();
    $this->comment('Uso: Authorization: Bearer <token>');
})->purpose('Gera um token de acesso para envio de compras pela API');

// Diagnóstico: envia um e-mail pela fila. Confira em http://localhost:8025
Artisan::command('ambiente:testar-fila {email=teste@arctron.local}', function (string $email) {
    EnviarEmailTesteAmbiente::dispatch($email);

    $this->info("E-mail de teste enviado para a fila. Destinatário: {$email}");
})->purpose('Envia um e-mail de teste pela fila para validar RabbitMQ, worker e Mailpit');
