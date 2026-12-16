<?php

namespace Tests\Feature\Api;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\ItemCompra;
use App\Models\Produto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Listas completas por cliente e por produto. Mesmo cenário de IndicadoresTest:
 *
 * | Compra | Cliente     | Data       | Itens                        | Total | Desconto | Final |
 * |--------|-------------|------------|------------------------------|-------|----------|-------|
 * | A      | Maria (RJ)  | 05/11/2026 | 2 Camiseta x 50              | 100   | 10       | 90    |
 * | B      | Maria (RJ)  | 02/12/2026 | 1 Camiseta x 50, 1 Boné x 150| 200   | 0        | 200   |
 * | C      | João (SP)   | 10/12/2026 | 2 Boné x 150                 | 300   | 30       | 270   |
 * | D      | Ana (sem UF)| 20/12/2026 | 4 Caneca x 25                | 100   | 0        | 100   |
 */
class TotaisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $maria = Cliente::factory()->create(['nome' => 'Maria Silva', 'uf' => 'RJ']);
        $joao = Cliente::factory()->create(['nome' => 'João Souza', 'uf' => 'SP']);
        $ana = Cliente::factory()->semLocalizacao()->create(['nome' => 'Ana Lima']);

        $camiseta = Produto::factory()->create(['nome' => 'Camiseta']);
        $bone = Produto::factory()->create(['nome' => 'Boné']);
        $caneca = Produto::factory()->create(['nome' => 'Caneca']);

        $this->criarCompra($maria, '2026-11-05 10:00', 10, [[$camiseta, 2, 50]]);
        $this->criarCompra($maria, '2026-12-02 10:00', 0, [[$camiseta, 1, 50], [$bone, 1, 150]]);
        $this->criarCompra($joao, '2026-12-10 10:00', 30, [[$bone, 2, 150]]);
        $this->criarCompra($ana, '2026-12-20 10:00', 0, [[$caneca, 4, 25]]);
    }

    /**
     * @param  list<array{Produto, int, float}>  $itens  [produto, quantidade, valor unitário]
     */
    private function criarCompra(Cliente $cliente, string $data, float $desconto, array $itens): void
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
    }

    public function test_totais_por_cliente_com_valores_calculados_a_mao(): void
    {
        $resposta = $this->getJson('/api/indicadores/clientes')->assertOk();

        $this->assertSame(['Maria Silva', 'João Souza', 'Ana Lima'], array_column(array_column($resposta->json('data'), 'cliente'), 'nome'));
        $this->assertSame([
            'quantidade_compras' => 2,
            'soma_valor_total' => '300.00',
            'soma_valor_desconto' => '10.00',
            'soma_valor_final' => '290.00',
            'media_valor_final' => '145.00',
        ], array_diff_key($resposta->json('data.0'), ['cliente' => true]));
        $resposta->assertJsonPath('meta', ['current_page' => 1, 'per_page' => 15, 'total' => 3, 'last_page' => 1]);
    }

    public function test_totais_por_produto_com_valores_calculados_a_mao(): void
    {
        $resposta = $this->getJson('/api/indicadores/produtos')->assertOk();

        $this->assertSame(['Boné', 'Camiseta', 'Caneca'], array_column(array_column($resposta->json('data'), 'produto'), 'nome'));
        $this->assertSame([
            'quantidade_compras' => 2,
            'quantidade_vendida' => 3,
            'soma_valor_total' => '450.00',
            'media_valor_por_compra' => '225.00',
            'valor_medio_unitario' => '150.00',
        ], array_diff_key($resposta->json('data.0'), ['produto' => true]));
        $resposta->assertJsonPath('meta.total', 3);
    }

    public function test_lista_completa_vai_alem_do_limite_do_ranking(): void
    {
        $produto = Produto::factory()->create();
        foreach (Cliente::factory()->count(12)->create() as $cliente) {
            $this->criarCompra($cliente, '2026-12-01 10:00', 0, [[$produto, 1, 10]]);
        }

        $this->assertCount(10, $this->getJson('/api/indicadores')->json('data.por_cliente'));
        $this->getJson('/api/indicadores/clientes?por_pagina=100')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 15);
    }

    public function test_paginacao_mantem_a_ordem_entre_paginas(): void
    {
        $primeira = $this->getJson('/api/indicadores/clientes?por_pagina=2')->assertOk();
        $segunda = $this->getJson('/api/indicadores/clientes?por_pagina=2&page=2')->assertOk();

        $primeira->assertJsonPath('meta', ['current_page' => 1, 'per_page' => 2, 'total' => 3, 'last_page' => 2]);
        $this->assertSame(['Maria Silva', 'João Souza'], array_column(array_column($primeira->json('data'), 'cliente'), 'nome'));
        $this->assertSame(['Ana Lima'], array_column(array_column($segunda->json('data'), 'cliente'), 'nome'));
    }

    public function test_mesmos_numeros_do_ranking_dos_indicadores(): void
    {
        $indicadores = $this->getJson('/api/indicadores')->json('data');

        $this->assertSame($indicadores['por_cliente'], $this->getJson('/api/indicadores/clientes')->json('data'));
        $this->assertSame($indicadores['por_produto'], $this->getJson('/api/indicadores/produtos')->json('data'));
    }

    public function test_respeita_os_filtros(): void
    {
        $clientes = $this->getJson('/api/indicadores/clientes?uf=rj')->assertOk()->json('data');
        $this->assertSame(['Maria Silva'], array_column(array_column($clientes, 'cliente'), 'nome'));

        // Dezembro: só compras B, C e D. A Camiseta perde a compra A
        $produtos = $this->getJson('/api/indicadores/produtos?data_inicio=2026-12-01&data_fim=2026-12-31')->json('data');
        $camiseta = collect($produtos)->firstWhere('produto.nome', 'Camiseta');
        $this->assertSame(1, $camiseta['quantidade_vendida']);
        $this->assertSame('50.00', $camiseta['soma_valor_total']);
    }

    public function test_sem_compras_no_filtro_retorna_lista_vazia(): void
    {
        $this->getJson('/api/indicadores/produtos?uf=AM')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function paginacaoInvalida(): array
    {
        return [
            'zero itens por página' => ['por_pagina=0'],
            'mais de 100 por página' => ['por_pagina=101'],
            'página zero' => ['page=0'],
        ];
    }

    #[DataProvider('paginacaoInvalida')]
    public function test_recusa_paginacao_invalida(string $parametro): void
    {
        $campo = explode('=', $parametro)[0];

        $this->getJson('/api/indicadores/clientes?'.$parametro)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($campo);
    }
}
