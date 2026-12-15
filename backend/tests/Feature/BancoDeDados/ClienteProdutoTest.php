<?php

namespace Tests\Feature\BancoDeDados;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\ItemCompra;
use App\Models\Produto;
use Database\Seeders\ComprasDemonstracaoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClienteProdutoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cpf_duplicado_e_recusado(): void
    {
        Cliente::factory()->create(['cpf' => '52998224725']);

        $this->expectException(UniqueConstraintViolationException::class);

        Cliente::factory()->create(['cpf' => '52998224725']);
    }

    public function test_cidade_e_uf_sao_opcionais(): void
    {
        $cliente = Cliente::factory()->semLocalizacao()->create();

        $this->assertNull($cliente->refresh()->cidade);
        $this->assertNull($cliente->uf);
    }

    public function test_cliente_com_compras_nao_pode_ser_excluido(): void
    {
        $compra = Compra::factory()->create();

        $this->expectException(QueryException::class);

        $compra->cliente->delete();
    }

    public function test_nome_de_produto_duplicado_e_recusado(): void
    {
        Produto::factory()->create(['nome' => 'Caneca Personalizada']);

        $this->expectException(UniqueConstraintViolationException::class);

        Produto::factory()->create(['nome' => 'Caneca Personalizada']);
    }

    public function test_seeder_de_demonstracao_gera_dados_consistentes(): void
    {
        $this->seed(ComprasDemonstracaoSeeder::class);

        $this->assertSame(50, Compra::count());
        $this->assertSame(23, Cliente::count());
        $this->assertGreaterThanOrEqual(50, ItemCompra::count());

        // Nenhuma compra pode ter total diferente da soma dos seus itens
        $inconsistentes = DB::table('compras')
            ->whereRaw('valor_total <> (SELECT SUM(valor_total) FROM itens_compra WHERE compra_id = compras.id)')
            ->count();

        $this->assertSame(0, $inconsistentes);
    }
}
