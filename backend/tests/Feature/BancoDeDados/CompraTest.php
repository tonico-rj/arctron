<?php

namespace Tests\Feature\BancoDeDados;

use App\Enums\OrigemCompra;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\ItemCompra;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Regras garantidas pelo próprio banco na tabela compras.
 */
class CompraTest extends TestCase
{
    use RefreshDatabase;

    public function test_valor_final_e_calculado_pelo_banco(): void
    {
        $compra = Compra::factory()->create([
            'valor_total' => 250.00,
            'valor_desconto' => 30.50,
        ])->refresh();

        $this->assertSame('219.50', $compra->valor_final);
    }

    public function test_valor_final_acompanha_alteracao_do_desconto(): void
    {
        $compra = Compra::factory()->create(['valor_total' => 100, 'valor_desconto' => 0]);

        $compra->update(['valor_desconto' => 25]);

        $this->assertSame('75.00', $compra->refresh()->valor_final);
    }

    public function test_codigo_de_referencia_duplicado_e_recusado(): void
    {
        Compra::factory()->create(['codigo_referencia' => 'PED-123']);

        $this->expectException(UniqueConstraintViolationException::class);

        Compra::factory()->create(['codigo_referencia' => 'PED-123']);
    }

    /**
     * @return array<string, array{array<string, float>}>
     */
    public static function valoresInvalidos(): array
    {
        return [
            'valor total negativo' => [['valor_total' => -10, 'valor_desconto' => 0]],
            'desconto negativo' => [['valor_total' => 100, 'valor_desconto' => -5]],
            'desconto maior que o total' => [['valor_total' => 100, 'valor_desconto' => 100.01]],
        ];
    }

    /**
     * @param  array<string, float>  $valores
     */
    #[DataProvider('valoresInvalidos')]
    public function test_banco_recusa_valores_invalidos(array $valores): void
    {
        // CHECK constraint violada: MySQL retorna erro 3819
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/3819/');

        Compra::factory()->create($valores);
    }

    public function test_desconto_igual_ao_total_e_permitido(): void
    {
        $compra = Compra::factory()->create(['valor_total' => 80, 'valor_desconto' => 80])->refresh();

        $this->assertSame('0.00', $compra->valor_final);
    }

    public function test_compra_com_itens_tem_total_igual_a_soma_dos_itens(): void
    {
        $compra = Compra::factory()->comItens(3)->create();

        $this->assertCount(3, $compra->itens);
        // Soma feita pelo MySQL (decimal exato). Somar em PHP converteria para
        // float e daria resultados como 1644.2099999999998.
        $this->assertEquals($compra->itens()->sum('valor_total'), $compra->valor_total);
        $this->assertEquals(
            round($compra->valor_total - $compra->valor_desconto, 2),
            (float) $compra->valor_final,
        );
    }

    public function test_excluir_compra_remove_seus_itens(): void
    {
        $compra = Compra::factory()->comItens(2)->create();

        $compra->delete();

        $this->assertSame(0, ItemCompra::count());
    }

    public function test_relacionamentos_e_origem(): void
    {
        $cliente = Cliente::factory()->create();
        $compra = Compra::factory()->for($cliente)->doWooCommerce()->comItens(2)->create();

        $this->assertTrue($compra->cliente->is($cliente));
        $this->assertCount(2, $compra->produtos);
        $this->assertSame(OrigemCompra::WooCommerce, $compra->origem);
        $this->assertNotNull($compra->produtos->first()->pivot->valor_unitario);
    }
}
