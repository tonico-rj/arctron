<?php

namespace Tests\Feature\Integracoes;

use App\Enums\OrigemCompra;
use App\Jobs\ImportarPedidoWooCommerce;
use App\Mail\CompraConfirmada;
use App\Models\Compra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WebhookWooCommerceTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/integracoes/woocommerce/pedidos';

    private const SEGREDO = 'segredo-dos-testes';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.woocommerce.segredo_webhook' => self::SEGREDO]);
        Mail::fake();
    }

    private function pedido(array $alteracoes = []): array
    {
        $pedido = json_decode(file_get_contents(base_path('tests/Fixtures/pedido-woocommerce.json')), true);

        return array_replace_recursive($pedido, $alteracoes);
    }

    /** Envia como o WooCommerce: JSON assinado com HMAC-SHA256 em base64 */
    private function enviar(array $pedido, string $evento = 'order.updated', ?string $segredo = self::SEGREDO): TestResponse
    {
        $corpo = json_encode($pedido);

        return $this->call('POST', self::URL, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_WC_WEBHOOK_TOPIC' => $evento,
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => base64_encode(hash_hmac('sha256', $corpo, $segredo, true)),
        ], content: $corpo);
    }

    #[Test]
    public function pedido_pago_vira_compra_de_origem_woocommerce(): void
    {
        $this->enviar($this->pedido())
            ->assertAccepted()
            ->assertJson(['mensagem' => 'Pedido recebido.']);

        $compra = Compra::with('cliente', 'itens')->sole();
        $this->assertSame('WC-727', $compra->codigo_referencia);
        $this->assertSame(OrigemCompra::WooCommerce, $compra->origem);
        $this->assertSame('300.00', $compra->valor_total);
        $this->assertSame('15.00', $compra->valor_desconto);
        $this->assertSame('285.00', $compra->valor_final);
        // 13:30 UTC = 10:30 em Brasília
        $this->assertSame('2026-12-15 10:30:00', $compra->data_compra->format('Y-m-d H:i:s'));
        $this->assertSame('52998224725', $compra->cliente->cpf);
        $this->assertSame('RJ', $compra->cliente->uf);
        $this->assertCount(2, $compra->itens);

        Mail::assertSent(CompraConfirmada::class, fn (CompraConfirmada $email) => $email->hasTo('maria.souza@exemplo.com'));
    }

    #[Test]
    public function o_processamento_acontece_na_fila(): void
    {
        Queue::fake();

        $this->enviar($this->pedido())->assertAccepted();

        Queue::assertPushed(ImportarPedidoWooCommerce::class, fn ($job) => $job->pedido['id'] === 727);
        $this->assertDatabaseCount('compras', 0);
    }

    #[Test]
    public function reenvio_do_mesmo_pedido_nao_duplica_a_compra(): void
    {
        $this->enviar($this->pedido(), 'order.created')->assertAccepted();
        $this->enviar($this->pedido(['status' => 'completed']))->assertAccepted();

        $this->assertDatabaseCount('compras', 1);
    }

    #[Test]
    public function pedido_ainda_nao_pago_e_ignorado(): void
    {
        $this->enviar($this->pedido(['status' => 'pending']))->assertAccepted();

        $this->assertDatabaseCount('compras', 0);
    }

    #[Test]
    public function pedido_sem_cpf_nao_vira_compra(): void
    {
        $this->enviar($this->pedido(['billing' => ['cpf' => '']]))->assertAccepted();

        $this->assertDatabaseCount('compras', 0);
        $this->assertDatabaseCount('clientes', 0);
    }

    #[Test]
    public function assinatura_invalida_e_recusada(): void
    {
        $this->enviar($this->pedido(), segredo: 'outro-segredo')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Assinatura do webhook inválida.']);

        $this->assertDatabaseCount('compras', 0);
    }

    #[Test]
    public function requisicao_sem_assinatura_e_recusada(): void
    {
        $this->postJson(self::URL, $this->pedido(), ['X-WC-Webhook-Topic' => 'order.updated'])->assertUnauthorized();
    }

    #[Test]
    public function corpo_alterado_invalida_a_assinatura(): void
    {
        $corpo = json_encode($this->pedido());
        $assinatura = base64_encode(hash_hmac('sha256', $corpo, self::SEGREDO, true));
        $adulterado = str_replace('"15.00"', '"300.00"', $corpo);

        $this->call('POST', self::URL, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WC_WEBHOOK_TOPIC' => 'order.updated',
            'HTTP_X_WC_WEBHOOK_SIGNATURE' => $assinatura,
        ], content: $adulterado)->assertUnauthorized();
    }

    #[Test]
    public function responde_ao_ping_de_criacao_do_webhook(): void
    {
        $this->call('POST', self::URL, server: ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'], content: 'webhook_id=3')
            ->assertOk()
            ->assertJson(['mensagem' => 'Webhook conectado.']);
    }

    #[Test]
    public function outros_eventos_sao_ignorados(): void
    {
        $this->enviar(['id' => 10, 'name' => 'Produto'], 'product.updated')
            ->assertOk()
            ->assertJson(['mensagem' => 'Evento "product.updated" ignorado.']);
    }

    #[Test]
    public function sem_segredo_configurado_a_integracao_fica_indisponivel(): void
    {
        config(['services.woocommerce.segredo_webhook' => null]);

        $this->enviar($this->pedido())->assertServiceUnavailable();
    }
}
