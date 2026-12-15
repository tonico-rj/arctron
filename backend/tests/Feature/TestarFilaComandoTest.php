<?php

namespace Tests\Feature;

use App\Jobs\EnviarEmailTesteAmbiente;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TestarFilaComandoTest extends TestCase
{
    public function test_comando_envia_job_para_a_fila(): void
    {
        Queue::fake();

        $this->artisan('ambiente:testar-fila', ['email' => 'gestor@arctron.local'])
            ->assertSuccessful();

        Queue::assertPushed(
            EnviarEmailTesteAmbiente::class,
            fn (EnviarEmailTesteAmbiente $job) => $job->destinatario === 'gestor@arctron.local',
        );
    }

    public function test_job_envia_email_ao_destinatario(): void
    {
        (new EnviarEmailTesteAmbiente('gestor@arctron.local'))->handle();

        // Nos testes MAIL_MAILER=array: os e-mails ficam guardados em memória.
        // (Mail::fake() não registra e-mails enviados com Mail::raw.)
        $enviados = Mail::mailer()->getSymfonyTransport()->messages();

        $this->assertCount(1, $enviados);
        $this->assertSame(
            'gestor@arctron.local',
            $enviados->first()->getEnvelope()->getRecipients()[0]->getAddress(),
        );
    }
}
