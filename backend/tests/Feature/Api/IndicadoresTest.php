<?php

namespace Tests\Feature\Api;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\ItemCompra;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cenário com valores calculados à mão:
 *
 * | Compra | Cliente     | Data       | Itens                        | Total | Desconto | Final |
 * |--------|-------------|------------|------------------------------|-------|----------|-------|
 * | A      | Maria (RJ)  | 05/11/2026 | 2 Camiseta x 50              | 100   | 10       | 90    |
 * | B      | Maria (RJ)  | 02/12/2026 | 1 Camiseta x 50, 1 Boné x 150| 200   | 0        | 200   |
 * | C      | João (SP)   | 10/12/2026 | 2 Boné x 150                 | 300   | 30       | 270   |
 * | D      | Ana (sem UF)| 20/12/2026 | 4 Caneca x 25                | 100   | 0        | 100   |
 */
class IndicadoresTest extends TestCase
{
    use RefreshDatabase;

    private Produto $camiseta;

    private Produto $bone;

    private Produto $caneca;

    protected function setUp(): void
    {
        parent::setUp();

        $maria = Cliente::factory()->create(['nome' => 'Maria Silva', 'uf' => 'RJ']);
        $joao = Cliente::factory()->create(['nome' => 'João Souza', 'uf' => 'SP']);
        $ana = Cliente::factory()->semLocalizacao()->create(['nome' => 'Ana Lima']);

        $this->camiseta = Produto::factory()->create(['nome' => 'Camiseta']);
        $this->bone = Produto::factory()->create(['nome' => 'Boné']);
        $this->caneca = Produto::factory()->create(['nome' => 'Caneca']);

        $this->criarCompra($maria, '2026-11-05 10:00', 10, [[$this->camiseta, 2, 50]]);
        $this->criarCompra($maria, '2026-12-02 10:00', 0, [[$this->camiseta, 1, 50], [$this->bone, 1, 150]]);
        $this->criarCompra($joao, '2026-12-10 10:00', 30, [[$this->bone, 2, 150]]);
        $this->criarCompra($ana, '2026-12-20 10:00', 0, [[$this->caneca, 4, 25]]);
    }

    /**
     * @param  list<array{Produto, int, float}>  $itens  [produto, quantidade, valor unitário]
     */
    private function criarCompra(Cliente $cliente, string $data, float $desconto, array $itens): Compra
    {
        $total = array_sum(array_map(fn (array $item) => $item[1] * $item[2], $itens));

        $compra = Compra::factory()->for($cliente)->create([
            'data_compra' => $data,
            'valor_total' => $total,
            'valor_desconto' => $desconto,
        ]);

        foreach ($itens as [$produto, $quantidade, $valorUnitario]) {
            ItemCompra::factory()->for($compra)->for($produto)->create([
                'quantidade' => $quantidade,
                'valor_unitario' => $valorUnitario,
            ]);
        }

        return $compra;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function indicadores(array $filtros = []): array
    {
        return $this->getJson('/api/indicadores?'.http_build_query($filtros))->assertOk()->json('data');
    }

    public function test_resumo_das_compras(): void
    {
        $this->assertSame([
            'quantidade' => 4,
            'quantidade_clientes' => 3,
            'quantidade_com_desconto' => 2,
            'soma_valor_total' => '700.00',
            'media_valor_total' => '175.00',
            'soma_valor_desconto' => '40.00',
            'media_valor_desconto' => '10.00',
            // 40 / 700 = 5,714...%
            'percentual_desconto' => '5.71',
            'soma_valor_final' => '660.00',
            'media_valor_final' => '165.00',
            'media_valor_final_por_cliente' => '220.00',
        ], $this->indicadores()['compras']);
    }

    public function test_resumo_dos_produtos(): void
    {
        $this->assertSame([
            'quantidade_produtos_distintos' => 3,
            'quantidade_vendida' => 10,
            'soma_valor_total' => '700.00',
            'valor_medio_unitario' => '70.00',
        ], $this->indicadores()['produtos']);
    }

    public function test_ranking_por_cliente_pelo_valor_pago(): void
    {
        $porCliente = $this->indicadores()['por_cliente'];

        $this->assertSame(['Maria Silva', 'João Souza', 'Ana Lima'], array_column(array_column($porCliente, 'cliente'), 'nome'));
        $this->assertSame([
            'quantidade_compras' => 2,
            'soma_valor_total' => '300.00',
            'soma_valor_desconto' => '10.00',
            'soma_valor_final' => '290.00',
            'media_valor_final' => '145.00',
        ], array_diff_key($porCliente[0], ['cliente' => true]));
    }

    public function test_ranking_por_produto(): void
    {
        $porProduto = $this->indicadores()['por_produto'];

        $this->assertSame(['Boné', 'Camiseta', 'Caneca'], array_column(array_column($porProduto, 'produto'), 'nome'));
        $this->assertSame([
            'quantidade_compras' => 2,
            'quantidade_vendida' => 3,
            'soma_valor_total' => '450.00',
            'media_valor_por_compra' => '225.00',
            'valor_medio_unitario' => '150.00',
        ], array_diff_key($porProduto[0], ['produto' => true]));
    }

    public function test_vendas_por_uf_incluem_clientes_sem_localizacao(): void
    {
        $this->assertSame([
            ['uf' => 'RJ', 'quantidade_compras' => 2, 'soma_valor_final' => '290.00'],
            ['uf' => 'SP', 'quantidade_compras' => 1, 'soma_valor_final' => '270.00'],
            ['uf' => null, 'quantidade_compras' => 1, 'soma_valor_final' => '100.00'],
        ], $this->indicadores()['por_uf']);
    }

    public function test_evolucao_mensal(): void
    {
        $this->assertSame([
            ['mes' => '2026-11', 'quantidade_compras' => 1, 'soma_valor_total' => '100.00', 'soma_valor_desconto' => '10.00', 'soma_valor_final' => '90.00'],
            ['mes' => '2026-12', 'quantidade_compras' => 3, 'soma_valor_total' => '600.00', 'soma_valor_desconto' => '30.00', 'soma_valor_final' => '570.00'],
        ], $this->indicadores()['por_mes']);
    }

    public function test_respeita_filtro_de_periodo(): void
    {
        $indicadores = $this->indicadores(['data_inicio' => '2026-12-01', 'data_fim' => '2026-12-15']);

        // Somente B e C
        $this->assertSame(2, $indicadores['compras']['quantidade']);
        $this->assertSame('470.00', $indicadores['compras']['soma_valor_final']);
        $this->assertSame('500.00', $indicadores['produtos']['soma_valor_total']);
    }

    public function test_filtro_por_uf_tambem_restringe_os_produtos(): void
    {
        $indicadores = $this->indicadores(['uf' => 'RJ']);

        // Somente compras da Maria: Camiseta (150) e Boné (150); Caneca não aparece
        $this->assertSame(['Camiseta', 'Boné'], array_column(array_column($indicadores['por_produto'], 'produto'), 'nome'));
        $this->assertSame(4, $indicadores['produtos']['quantidade_vendida']);
    }

    public function test_indicadores_e_listagem_consideram_as_mesmas_compras(): void
    {
        $filtros = ['cliente_nome' => 'maria', 'valor_minimo' => 150];

        $totalListagem = $this->getJson('/api/compras?'.http_build_query($filtros))->json('meta.total');

        $this->assertSame($totalListagem, $this->indicadores($filtros)['compras']['quantidade']);
    }

    public function test_limite_dos_rankings(): void
    {
        $indicadores = $this->indicadores(['limite' => 1]);

        $this->assertCount(1, $indicadores['por_cliente']);
        $this->assertCount(1, $indicadores['por_produto']);
    }

    public function test_sem_compras_no_filtro_retorna_zeros(): void
    {
        $indicadores = $this->indicadores(['cliente_nome' => 'ninguém']);

        $this->assertSame(0, $indicadores['compras']['quantidade']);
        $this->assertSame('0.00', $indicadores['compras']['soma_valor_final']);
        $this->assertSame('0.00', $indicadores['compras']['media_valor_final']);
        $this->assertSame('0.00', $indicadores['produtos']['valor_medio_unitario']);
        $this->assertSame([], $indicadores['por_cliente']);
        $this->assertSame([], $indicadores['por_mes']);
    }

    public function test_resultado_fica_em_cache(): void
    {
        $this->indicadores();

        // Gravação direta no banco não dispara o evento: o cache continua valendo
        $this->criarCompra(Cliente::first(), '2026-12-21 10:00', 0, [[$this->caneca, 1, 25]]);

        $this->assertSame(4, $this->indicadores()['compras']['quantidade']);
    }

    public function test_compra_registrada_pela_api_invalida_o_cache(): void
    {
        $this->assertSame(4, $this->indicadores()['compras']['quantidade']);

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/compras', [
            'codigo_referencia' => 'PED-NOVO',
            'valor_total' => 50,
            'data_compra' => '2026-12-22T10:00:00-03:00',
            'cliente' => ['nome' => 'Carlos', 'email' => 'carlos@email.com', 'cpf' => '111.444.777-35'],
            'produtos' => [['nome' => 'Caneca', 'quantidade' => 2, 'valor_unitario' => 25]],
        ])->assertCreated();

        $this->assertSame(5, $this->indicadores()['compras']['quantidade']);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function filtrosInvalidos(): array
    {
        return [
            'limite zero' => [['limite' => 0], 'limite'],
            'limite acima de 50' => [['limite' => 51], 'limite'],
            'data final antes da inicial' => [['data_inicio' => '2026-12-10', 'data_fim' => '2026-12-01'], 'data_fim'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    #[DataProvider('filtrosInvalidos')]
    public function test_recusa_filtros_invalidos(array $filtros, string $campo): void
    {
        $this->getJson('/api/indicadores?'.http_build_query($filtros))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($campo);
    }
}
