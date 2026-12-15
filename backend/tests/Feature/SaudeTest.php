<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaudeTest extends TestCase
{
    public function test_retorna_ok_quando_todos_os_servicos_respondem(): void
    {
        $this->getJson('/api/saude')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'servicos' => [
                    'banco' => ['ok' => true],
                    'fila' => ['ok' => true],
                ],
            ]);
    }

    public function test_retorna_503_quando_o_banco_falha(): void
    {
        DB::shouldReceive('select')->andThrow(new \RuntimeException('Conexão recusada'));

        $this->getJson('/api/saude')
            ->assertStatus(503)
            ->assertJsonPath('status', 'falha')
            ->assertJsonPath('servicos.banco.ok', false);
    }
}
