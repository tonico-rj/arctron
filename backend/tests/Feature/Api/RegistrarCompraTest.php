<?php

namespace Tests\Feature\Api;

use App\Events\CompraRegistrada;
use App\Listeners\EnviarConfirmacaoCompra;
use App\Mail\CompraConfirmada;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrarCompraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * Payload válido de exemplo; $alteracoes sobrescreve campos (notação com ponto).
     *
     * @param  array<string, mixed>  $alteracoes
     * @return array<string, mixed>
     */
    private function payload(array $alteracoes = []): array
    {
        $payload = [
            'codigo_referencia' => 'PED-1001',
            'valor_total' => 250.00,
            'valor_desconto' => 20.00,
            'data_compra' => '2026-12-15T10:30:00-03:00',
            'observacoes' => 'Produto enviado para o cliente por SEDEX',
            'cliente' => [
                'nome' => 'Maria Silva',
                'email' => 'maria@email.com',
                'cpf' => '529.982.247-25',
                'cidade' => 'Niterói',
                'uf' => 'rj',
            ],
            'produtos' => [
                ['nome' => 'Camiseta Básica Azul', 'quantidade' => 2, 'valor_unitario' => 50.00],
                ['nome' => 'Boné Aba Curva Preto', 'quantidade' => 1, 'valor_unitario' => 150.00],
            ],
        ];

        foreach ($alteracoes as $chave => $valor) {
            data_set($payload, $chave, $valor);
        }

        return $payload;
    }

    public function test_registra_compra_nova(): void
    {
        Event::fake([CompraRegistrada::class]);

        $this->postJson('/api/compras', $this->payload())
            ->assertCreated()
            ->assertJsonPath('duplicada', false)
            ->assertJsonPath('data.codigo_referencia', 'PED-1001')
            ->assertJsonPath('data.valor_total', '250.00')
            ->assertJsonPath('data.valor_desconto', '20.00')
            ->assertJsonPath('data.valor_final', '230.00')
            ->assertJsonPath('data.origem', 'api')
            ->assertJsonPath('data.cliente.cpf', '52998224725')
            ->assertJsonPath('data.cliente.uf', 'RJ')
            ->assertJsonCount(2, 'data.produtos');

        $this->assertDatabaseHas('compras', ['codigo_referencia' => 'PED-1001', 'valor_final' => 230.00]);
        $this->assertDatabaseCount('itens_compra', 2);
        Event::assertDispatched(CompraRegistrada::class);
    }

    public function test_data_com_fuso_e_convertida_para_horario_de_brasilia(): void
    {
        // 13:30 UTC = 10:30 em Brasília
        $this->postJson('/api/compras', $this->payload(['data_compra' => '2026-12-15T13:30:00Z']))
            ->assertCreated()
            ->assertJsonPath('data.data_compra', '2026-12-15T10:30:00-03:00');
    }

    public function test_compra_duplicada_e_ignorada_e_devolve_a_original(): void
    {
        $this->postJson('/api/compras', $this->payload())->assertCreated();

        Event::fake([CompraRegistrada::class]);

        // Reenvio com outros dados: nada deve mudar
        $this->postJson('/api/compras', $this->payload(['observacoes' => 'Outra observação']))
            ->assertOk()
            ->assertJsonPath('duplicada', true)
            ->assertJsonPath('data.observacoes', 'Produto enviado para o cliente por SEDEX');

        $this->assertSame(1, Compra::count());
        Event::assertNotDispatched(CompraRegistrada::class);
    }

    public function test_cliente_existente_e_reaproveitado_e_atualizado(): void
    {
        Cliente::factory()->create(['cpf' => '52998224725', 'email' => 'antigo@email.com', 'cidade' => 'Rio de Janeiro']);

        $this->postJson('/api/compras', $this->payload())->assertCreated();

        $this->assertSame(1, Cliente::count());
        $this->assertDatabaseHas('clientes', [
            'cpf' => '52998224725',
            'email' => 'maria@email.com',
            'cidade' => 'Niterói',
        ]);
    }

    public function test_produto_existente_e_reaproveitado_ignorando_maiusculas(): void
    {
        $produto = Produto::factory()->create(['nome' => 'CAMISETA BÁSICA AZUL']);

        $this->postJson('/api/compras', $this->payload())->assertCreated();

        $this->assertSame(2, Produto::count());
        $this->assertDatabaseHas('itens_compra', ['produto_id' => $produto->id, 'quantidade' => 2]);
    }

    public function test_produto_repetido_com_mesmo_preco_tem_quantidades_somadas(): void
    {
        $payload = $this->payload([
            'valor_total' => 150.00,
            'valor_desconto' => 0,
            'produtos' => [
                ['nome' => 'Camiseta Básica Azul', 'quantidade' => 1, 'valor_unitario' => 50.00],
                ['nome' => 'camiseta básica azul ', 'quantidade' => 2, 'valor_unitario' => 50.00],
            ],
        ]);

        $this->postJson('/api/compras', $payload)
            ->assertCreated()
            ->assertJsonCount(1, 'data.produtos')
            ->assertJsonPath('data.produtos.0.quantidade', 3);
    }

    public function test_campos_opcionais_podem_ser_omitidos(): void
    {
        $payload = $this->payload();
        unset($payload['valor_desconto'], $payload['observacoes'], $payload['cliente']['cidade'], $payload['cliente']['uf']);
        $payload['valor_total'] = 250.00;

        $this->postJson('/api/compras', $payload)
            ->assertCreated()
            ->assertJsonPath('data.valor_desconto', '0.00')
            ->assertJsonPath('data.valor_final', '250.00')
            ->assertJsonPath('data.cliente.cidade', null);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function payloadsInvalidos(): array
    {
        return [
            'CPF inválido' => [['cliente.cpf' => '529.982.247-26'], 'cliente.cpf'],
            'e-mail inválido' => [['cliente.email' => 'maria'], 'cliente.email'],
            'UF inexistente' => [['cliente.uf' => 'XX'], 'cliente.uf'],
            'soma dos produtos diferente do total' => [['valor_total' => 300.00], 'valor_total'],
            'desconto maior que o total' => [['valor_desconto' => 250.01], 'valor_desconto'],
            'desconto negativo' => [['valor_desconto' => -1], 'valor_desconto'],
            'valor unitário negativo' => [['produtos.0.valor_unitario' => -50], 'produtos.0.valor_unitario'],
            'quantidade zero' => [['produtos.0.quantidade' => 0], 'produtos.0.quantidade'],
            'mais de 2 casas decimais' => [['valor_total' => 250.001], 'valor_total'],
            'sem produtos' => [['produtos' => []], 'produtos'],
            'data inválida' => [['data_compra' => '31/02/2026'], 'data_compra'],
            'sem código de referência' => [['codigo_referencia' => ''], 'codigo_referencia'],
            'produto repetido com preços diferentes' => [[
                'produtos' => [
                    ['nome' => 'Camiseta Básica Azul', 'quantidade' => 1, 'valor_unitario' => 100.00],
                    ['nome' => 'Camiseta Básica Azul', 'quantidade' => 1, 'valor_unitario' => 150.00],
                ],
            ], 'produtos.1.valor_unitario'],
        ];
    }

    /**
     * @param  array<string, mixed>  $alteracoes
     */
    #[DataProvider('payloadsInvalidos')]
    public function test_recusa_dados_invalidos(array $alteracoes, string $campoComErro): void
    {
        $this->postJson('/api/compras', $this->payload($alteracoes))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($campoComErro);

        $this->assertSame(0, Compra::count());
    }

    public function test_mensagem_de_erro_em_portugues(): void
    {
        $this->postJson('/api/compras', $this->payload(['valor_total' => 300.00]))
            ->assertJsonPath(
                'errors.valor_total.0',
                'O valor total (R$ 300,00) deve ser igual à soma dos produtos (R$ 250,00).',
            );
    }

    public function test_json_malformado_retorna_400(): void
    {
        $this->call('POST', '/api/compras', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '{"codigo_referencia": "PED-1",}')
            ->assertBadRequest()
            ->assertJsonStructure(['message', 'detalhe']);
    }

    public function test_confirmacao_e_enviada_pela_fila(): void
    {
        Queue::fake();

        $this->postJson('/api/compras', $this->payload())->assertCreated();

        Queue::assertPushed(
            CallQueuedListener::class,
            fn (CallQueuedListener $job) => $job->class === EnviarConfirmacaoCompra::class,
        );
    }

    public function test_email_de_confirmacao_vai_para_o_cliente(): void
    {
        Mail::fake();

        // Fila "sync" nos testes: o listener roda na hora
        $this->postJson('/api/compras', $this->payload())->assertCreated();

        Mail::assertSent(CompraConfirmada::class, fn (CompraConfirmada $email) => $email->hasTo('maria@email.com'));
    }

    public function test_email_de_confirmacao_mostra_itens_e_desconto_negativo(): void
    {
        $this->postJson('/api/compras', $this->payload())->assertCreated();

        $html = (new CompraConfirmada(Compra::first()))->render();

        $this->assertStringContainsString('Camiseta Básica Azul', $html);
        $this->assertStringContainsString('-R$ 20,00', $html);
        $this->assertStringContainsString('R$ 230,00', $html);
    }

    public function test_exige_token(): void
    {
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/compras', $this->payload())
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Não autenticado. Envie um token válido no cabeçalho Authorization: Bearer <token>.');
    }

    public function test_sem_token_e_sem_accept_json_tambem_responde_401(): void
    {
        $this->app['auth']->forgetGuards();

        $this->post('/api/compras', $this->payload())->assertUnauthorized();
    }

    public function test_token_gerado_pelo_comando_da_acesso(): void
    {
        $this->app['auth']->forgetGuards();

        $this->artisan('api:gerar-token', ['sistema' => 'woocommerce'])->assertSuccessful();
        $usuario = User::where('email', 'woocommerce@integracao.arctron.local')->firstOrFail();
        $token = $usuario->createToken('teste')->plainTextToken;

        $this->withToken($token)->postJson('/api/compras', $this->payload())->assertCreated();
    }
}
