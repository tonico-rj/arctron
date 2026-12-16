<?php

namespace Tests\Feature\Api;

use App\Models\Cliente;
use App\Models\Compra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ListarComprasTest extends TestCase
{
    use RefreshDatabase;

    private Cliente $maria;

    private Cliente $joao;

    protected function setUp(): void
    {
        parent::setUp();

        $this->maria = Cliente::factory()->create([
            'nome' => 'Maria Silva', 'email' => 'maria@email.com', 'cpf' => '52998224725', 'uf' => 'RJ',
        ]);
        $this->joao = Cliente::factory()->create([
            'nome' => 'João Souza', 'email' => 'joao@empresa.com.br', 'cpf' => '11144477735', 'uf' => 'SP',
        ]);

        Compra::factory()->for($this->maria)->create([
            'codigo_referencia' => 'PED-100', 'valor_total' => 100, 'data_compra' => '2026-12-01 09:00:00',
        ]);
        Compra::factory()->for($this->maria)->doWooCommerce()->create([
            'codigo_referencia' => 'WOO-200', 'valor_total' => 250, 'data_compra' => '2026-12-10 23:59:00',
        ]);
        Compra::factory()->for($this->joao)->create([
            'codigo_referencia' => 'PED-300', 'valor_total' => 900, 'data_compra' => '2026-12-11 00:00:00',
        ]);
    }

    /**
     * Códigos de referência retornados pela listagem, na ordem da resposta.
     *
     * @param  array<string, mixed>  $filtros
     * @return list<string>
     */
    private function codigos(array $filtros = []): array
    {
        return $this->getJson('/api/compras?'.http_build_query($filtros))
            ->assertOk()
            ->json('data.*.codigo_referencia');
    }

    public function test_lista_todas_da_mais_recente_para_a_mais_antiga(): void
    {
        $this->getJson('/api/compras')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonStructure([
                'data' => [['id', 'codigo_referencia', 'valor_total', 'valor_desconto', 'valor_final', 'data_compra', 'cliente', 'produtos']],
                'links',
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ]);

        $this->assertSame(['PED-300', 'WOO-200', 'PED-100'], $this->codigos());
    }

    /**
     * @return array<string, array{array<string, mixed>, list<string>}>
     */
    public static function filtros(): array
    {
        return [
            'código parcial' => [['codigo_referencia' => 'PED'], ['PED-300', 'PED-100']],
            'nome do cliente parcial' => [['cliente_nome' => 'silva'], ['WOO-200', 'PED-100']],
            'e-mail do cliente parcial' => [['cliente_email' => 'empresa'], ['PED-300']],
            'CPF com pontuação' => [['cliente_cpf' => '529.982.247-25'], ['WOO-200', 'PED-100']],
            'CPF parcial' => [['cliente_cpf' => '111444'], ['PED-300']],
            'UF minúscula' => [['uf' => 'sp'], ['PED-300']],
            'origem' => [['origem' => 'woocommerce'], ['WOO-200']],
            'data inicial' => [['data_inicio' => '2026-12-10'], ['PED-300', 'WOO-200']],
            'data final inclui o dia inteiro' => [['data_fim' => '2026-12-10'], ['WOO-200', 'PED-100']],
            'período de um dia' => [['data_inicio' => '2026-12-11', 'data_fim' => '2026-12-11'], ['PED-300']],
            'valor mínimo' => [['valor_minimo' => 250], ['PED-300', 'WOO-200']],
            'faixa de valor' => [['valor_minimo' => 100, 'valor_maximo' => 250], ['WOO-200', 'PED-100']],
            'busca por código' => [['busca' => 'woo'], ['WOO-200']],
            'busca por nome' => [['busca' => 'joão'], ['PED-300']],
            'busca por e-mail' => [['busca' => 'maria@'], ['WOO-200', 'PED-100']],
            'busca por CPF' => [['busca' => '111.444'], ['PED-300']],
            'filtros combinados' => [['cliente_nome' => 'maria', 'valor_minimo' => 200], ['WOO-200']],
            'sem resultado' => [['cliente_nome' => 'inexistente'], []],
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @param  list<string>  $esperados
     */
    #[DataProvider('filtros')]
    public function test_filtra_compras(array $filtros, array $esperados): void
    {
        $this->assertSame($esperados, $this->codigos($filtros));
    }

    public function test_busca_com_letras_nao_procura_os_digitos_no_cpf(): void
    {
        // "WOO-2" tem o dígito 2, que aparece no CPF da Maria (529.982.247-25).
        // Antes da correção, os dígitos do termo eram buscados no CPF e a
        // compra PED-100 da Maria também aparecia.
        $this->assertSame(['WOO-200'], $this->codigos(['busca' => 'WOO-2']));
        $this->assertSame([], $this->codigos(['busca' => 'PED-5']));

        // Termo só com números e pontuação continua buscando no CPF
        $this->assertSame(['WOO-200', 'PED-100'], $this->codigos(['busca' => '529.98']));
    }

    public function test_busca_nao_ignora_os_demais_filtros(): void
    {
        // busca é agrupada entre parênteses: (código OR cliente) AND uf
        $this->assertSame(['PED-100'], $this->codigos(['busca' => 'PED', 'uf' => 'RJ']));
    }

    public function test_curingas_do_like_sao_buscados_literalmente(): void
    {
        $this->assertSame([], $this->codigos(['codigo_referencia' => '%']));
        $this->assertSame([], $this->codigos(['busca' => '_']));
    }

    public function test_ordena_por_valor(): void
    {
        $this->assertSame(
            ['PED-100', 'WOO-200', 'PED-300'],
            $this->codigos(['ordenar_por' => 'valor_total', 'direcao' => 'asc']),
        );
    }

    public function test_pagina_resultados(): void
    {
        $this->getJson('/api/compras?por_pagina=2&page=2')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo_referencia', 'PED-100');
    }

    public function test_links_de_paginacao_mantem_os_filtros(): void
    {
        $proxima = $this->getJson('/api/compras?por_pagina=1&cliente_nome=maria')->json('links.next');

        $this->assertStringContainsString('cliente_nome=maria', $proxima);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function filtrosInvalidos(): array
    {
        return [
            'data em outro formato' => [['data_inicio' => '01/12/2026'], 'data_inicio'],
            'data final antes da inicial' => [['data_inicio' => '2026-12-10', 'data_fim' => '2026-12-01'], 'data_fim'],
            'valor máximo menor que o mínimo' => [['valor_minimo' => 500, 'valor_maximo' => 100], 'valor_maximo'],
            'valor negativo' => [['valor_minimo' => -1], 'valor_minimo'],
            'ordenação por campo não permitido' => [['ordenar_por' => 'cliente_id'], 'ordenar_por'],
            'direção inválida' => [['direcao' => 'cima'], 'direcao'],
            'página grande demais' => [['por_pagina' => 1000], 'por_pagina'],
            'UF inexistente' => [['uf' => 'XX'], 'uf'],
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    #[DataProvider('filtrosInvalidos')]
    public function test_recusa_filtros_invalidos(array $filtros, string $campo): void
    {
        $this->getJson('/api/compras?'.http_build_query($filtros))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($campo);
    }

    public function test_listagem_nao_exige_token(): void
    {
        $this->getJson('/api/compras')->assertOk();
    }

    public function test_consulta_uma_compra(): void
    {
        $compra = Compra::where('codigo_referencia', 'WOO-200')->first();

        $this->getJson("/api/compras/{$compra->id}")
            ->assertOk()
            ->assertJsonPath('data.codigo_referencia', 'WOO-200')
            ->assertJsonPath('data.cliente.nome', 'Maria Silva');
    }

    public function test_compra_inexistente_retorna_404_em_portugues(): void
    {
        $this->getJson('/api/compras/999999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Recurso não encontrado.');
    }
}
