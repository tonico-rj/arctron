<?php

namespace Tests\Feature\BancoDeDados;

use App\Models\Compra;
use App\Models\ItemCompra;
use App\Models\Produto;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regras garantidas pelo próprio banco na tabela itens_compra.
 */
class ItemCompraTest extends TestCase
{
    use RefreshDatabase;

    public function test_valor_total_do_item_e_calculado_pelo_banco(): void
    {
        $item = ItemCompra::factory()->create([
            'quantidade' => 3,
            'valor_unitario' => 19.90,
        ])->refresh();

        $this->assertSame('59.70', $item->valor_total);
    }

    public function test_quantidade_zero_e_recusada(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/3819/');

        ItemCompra::factory()->create(['quantidade' => 0]);
    }

    public function test_valor_unitario_negativo_e_recusado(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/3819/');

        ItemCompra::factory()->create(['valor_unitario' => -1]);
    }

    public function test_mesmo_produto_nao_se_repete_na_compra(): void
    {
        $compra = Compra::factory()->create();
        $produto = Produto::factory()->create();
        ItemCompra::factory()->for($compra)->for($produto)->create();

        $this->expectException(UniqueConstraintViolationException::class);

        ItemCompra::factory()->for($compra)->for($produto)->create();
    }

    public function test_produto_com_vendas_nao_pode_ser_excluido(): void
    {
        $item = ItemCompra::factory()->create();

        // Restrição de chave estrangeira: preserva o histórico de vendas
        $this->expectException(QueryException::class);

        $item->produto->delete();
    }
}
