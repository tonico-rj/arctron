<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Garante que a documentação (gerada a partir do código) continua sendo
 * produzida e descreve corretamente rotas e autenticação.
 */
class DocumentacaoApiTest extends TestCase
{
    public function test_pagina_da_documentacao_abre_fora_do_ambiente_local(): void
    {
        $this->app['env'] = 'production';

        $this->get('/docs/api')->assertOk();
    }

    public function test_especificacao_openapi_lista_todos_os_endpoints(): void
    {
        $especificacao = $this->getJson('/docs/api.json')->assertOk()->json();

        $this->assertSame('Arctron — API de Compras', $especificacao['info']['title']);
        $this->assertEqualsCanonicalizing(
            [
                '/compras',
                '/compras/{compra}',
                '/indicadores',
                '/indicadores/clientes-inativos',
                '/indicadores/clientes',
                '/indicadores/produtos',
                '/saude',
                '/integracoes/woocommerce/pedidos',
                '/assistente',
                '/assistente/perguntas',
            ],
            array_keys($especificacao['paths']),
        );
    }

    public function test_somente_o_envio_de_compras_exige_token(): void
    {
        $caminhos = $this->getJson('/docs/api.json')->json('paths');

        // POST herda a exigência global de token; consultas declaram security vazio
        $this->assertArrayNotHasKey('security', $caminhos['/compras']['post']);
        $this->assertSame([], $caminhos['/compras']['get']['security']);
        $this->assertSame([], $caminhos['/indicadores']['get']['security']);
        $this->assertSame([], $caminhos['/indicadores/clientes-inativos']['get']['security']);
        $this->assertSame([], $caminhos['/indicadores/clientes']['get']['security']);
        $this->assertSame([], $caminhos['/indicadores/produtos']['get']['security']);
        // O webhook é autenticado pela assinatura HMAC, não pelo token
        $this->assertSame([], $caminhos['/integracoes/woocommerce/pedidos']['post']['security']);
        $this->assertSame([], $caminhos['/assistente/perguntas']['post']['security']);
    }

    public function test_assistente_documenta_resposta_503(): void
    {
        $respostas = $this->getJson('/docs/api.json')->json('paths./assistente/perguntas.post.responses');

        $this->assertArrayHasKey('200', $respostas);
        $this->assertArrayHasKey('422', $respostas);
        $this->assertSame('Assistente não configurado ou provedor indisponível', $respostas['503']['description']);
    }

    public function test_envio_de_compras_documenta_respostas_201_e_200(): void
    {
        $respostas = $this->getJson('/docs/api.json')->json('paths./compras.post.responses');

        $this->assertArrayHasKey('201', $respostas);
        $this->assertArrayHasKey('200', $respostas);
        $this->assertArrayHasKey('422', $respostas);
    }
}
