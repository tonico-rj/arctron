<?php

namespace Tests\Feature\Api;

use App\Enums\OrigemCompra;
use App\Models\Cliente;
use App\Models\Compra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * "Hoje" fixado em 15/12/2026. Cada cliente tem a última compra a um número
 * conhecido de dias, nos limites das faixas (30/31, 60/61, 90/91).
 */
class ClientesInativosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-15 10:00:00');
    }

    private function clienteComUltimaCompraHa(int $dias, string $nome, float $valor = 100, array $cliente = []): Cliente
    {
        $modelo = Cliente::factory()->create(['nome' => $nome, ...$cliente]);
        Compra::factory()->for($modelo)->create([
            // Hora no fim do dia: os dias contam por data, não por 24 horas
            'data_compra' => Carbon::parse('2026-12-15 23:30:00')->subDays($dias),
            'valor_total' => $valor,
            'valor_desconto' => 0,
        ]);

        return $modelo;
    }

    /**
     * @return array<string, mixed>
     */
    private function consultar(array $filtros = []): array
    {
        return $this->getJson('/api/indicadores/clientes-inativos?'.http_build_query($filtros))->assertOk()->json();
    }

    public function test_faixas_exclusivas_nos_limites_de_dias(): void
    {
        foreach ([0, 30, 31, 60, 61, 90, 91, 200] as $dias) {
            $this->clienteComUltimaCompraHa($dias, "Cliente {$dias}");
        }

        $resposta = $this->consultar();

        $this->assertSame('2026-12-15', $resposta['data']['referencia']);
        $this->assertSame(
            ['ate_30' => 2, 'de_31_a_60' => 2, 'de_61_a_90' => 2, 'mais_de_90' => 2],
            array_column($resposta['data']['faixas'], 'quantidade_clientes', 'faixa'),
        );
        $this->assertSame(
            ['Até 30 dias', '31 a 60 dias', '61 a 90 dias', 'Mais de 90 dias'],
            array_column($resposta['data']['faixas'], 'rotulo'),
        );
    }

    public function test_usa_a_compra_mais_recente_de_cada_cliente(): void
    {
        $cliente = $this->clienteComUltimaCompraHa(120, 'Maria', 300);
        Compra::factory()->for($cliente)->create([
            'data_compra' => '2026-12-05 10:00:00',
            'valor_total' => 50,
            'valor_desconto' => 10,
        ]);

        $linha = $this->consultar()['data']['clientes'][0];

        $this->assertSame(10, $linha['dias_sem_comprar']);
        $this->assertSame('ate_30', $linha['faixa']);
        $this->assertSame(2, $linha['quantidade_compras']);
        $this->assertSame('340.00', $linha['soma_valor_final']);
        $this->assertStringStartsWith('2026-12-05T10:00:00', $linha['ultima_compra']);
    }

    public function test_lista_quem_esta_ha_mais_tempo_sem_comprar_primeiro(): void
    {
        $this->clienteComUltimaCompraHa(10, 'Recente');
        $this->clienteComUltimaCompraHa(95, 'Antigo');
        $this->clienteComUltimaCompraHa(45, 'Médio');

        $nomes = array_column(array_column($this->consultar()['data']['clientes'], 'cliente'), 'nome');

        $this->assertSame(['Antigo', 'Médio', 'Recente'], $nomes);
    }

    public function test_filtra_a_lista_pela_faixa_sem_mudar_o_resumo(): void
    {
        $this->clienteComUltimaCompraHa(10, 'Recente');
        $this->clienteComUltimaCompraHa(95, 'Antigo');

        $resposta = $this->consultar(['faixa' => 'mais_de_90']);

        $this->assertSame(['Antigo'], array_column(array_column($resposta['data']['clientes'], 'cliente'), 'nome'));
        $this->assertSame(1, $resposta['meta']['total']);
        $this->assertSame(2, array_sum(array_column($resposta['data']['faixas'], 'quantidade_clientes')));
    }

    public function test_filtros_de_estado_e_origem(): void
    {
        $this->clienteComUltimaCompraHa(10, 'Carioca', cliente: ['uf' => 'RJ']);
        $paulista = $this->clienteComUltimaCompraHa(100, 'Paulista', cliente: ['uf' => 'SP']);
        Compra::factory()->for($paulista)->create([
            'data_compra' => '2026-12-14 10:00:00',
            'origem' => OrigemCompra::WooCommerce,
        ]);

        $nomesRj = array_column(array_column($this->consultar(['uf' => 'rj'])['data']['clientes'], 'cliente'), 'nome');
        $this->assertSame(['Carioca'], $nomesRj);

        // Só compras da API: a compra recente do paulista (WooCommerce) não conta
        $paulistaApi = collect($this->consultar(['origem' => 'api'])['data']['clientes'])->firstWhere('cliente.nome', 'Paulista');
        $this->assertSame(100, $paulistaApi['dias_sem_comprar']);
    }

    public function test_busca_por_nome_email_ou_cpf(): void
    {
        $this->clienteComUltimaCompraHa(10, 'Maria Souza', cliente: ['email' => 'maria@exemplo.com', 'cpf' => '52998224725']);
        $this->clienteComUltimaCompraHa(95, 'João Lima', cliente: ['email' => 'joao@exemplo.com', 'cpf' => '11144477735']);

        $nomes = fn (string $busca) => array_column(array_column($this->consultar(['busca' => $busca])['data']['clientes'], 'cliente'), 'nome');

        $this->assertSame(['Maria Souza'], $nomes('mari'));
        $this->assertSame(['João Lima'], $nomes('joao@'));
        $this->assertSame(['João Lima'], $nomes('111.444'));
        $this->assertSame([], $nomes('100%'));
        // Termo com letras não procura os dígitos no CPF: o 5 de "lima 5" está no CPF da Maria
        $this->assertSame([], $nomes('lima 5'));
        // O resumo também considera só os clientes encontrados
        $this->assertSame(1, array_sum(array_column($this->consultar(['busca' => 'mari'])['data']['faixas'], 'quantidade_clientes')));
    }

    public function test_compra_com_data_futura_conta_como_zero_dias(): void
    {
        $this->clienteComUltimaCompraHa(-3, 'Futuro');

        $linha = $this->consultar()['data']['clientes'][0];

        $this->assertSame(0, $linha['dias_sem_comprar']);
        $this->assertSame('ate_30', $linha['faixa']);
    }

    public function test_paginacao(): void
    {
        foreach (range(1, 5) as $i) {
            $this->clienteComUltimaCompraHa($i * 10, "Cliente {$i}");
        }

        $resposta = $this->consultar(['por_pagina' => 2, 'page' => 2]);

        $this->assertSame(['Cliente 3', 'Cliente 2'], array_column(array_column($resposta['data']['clientes'], 'cliente'), 'nome'));
        $this->assertSame(['current_page' => 2, 'per_page' => 2, 'total' => 5, 'last_page' => 3], $resposta['meta']);
    }

    public function test_sem_compras_retorna_faixas_zeradas(): void
    {
        $resposta = $this->consultar();

        $this->assertSame([0, 0, 0, 0], array_column($resposta['data']['faixas'], 'quantidade_clientes'));
        $this->assertSame('0.00', $resposta['data']['faixas'][0]['soma_valor_final']);
        $this->assertSame([], $resposta['data']['clientes']);
    }

    public function test_valida_os_parametros(): void
    {
        $this->getJson('/api/indicadores/clientes-inativos?faixa=ontem&por_pagina=0&uf=XX')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['faixa', 'por_pagina', 'uf']);
    }
}
