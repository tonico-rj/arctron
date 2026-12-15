<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Produto;
use Illuminate\Database\Seeder;

/**
 * Popula o banco com dados realistas para o dashboard não começar vazio.
 */
class ComprasDemonstracaoSeeder extends Seeder
{
    private const TOTAL_COMPRAS = 50;

    public function run(): void
    {
        $clientes = Cliente::factory()->count(20)->create()
            // alguns clientes sem cidade/UF, já que os campos são opcionais
            ->merge(Cliente::factory()->count(3)->semLocalizacao()->create());

        $produtos = Produto::factory()->count(30)->create();

        // Clientes se repetem entre compras (recycle), como acontece na vida real
        for ($i = 0; $i < self::TOTAL_COMPRAS; $i++) {
            Compra::factory()
                ->recycle($clientes)
                ->comItens(fake()->numberBetween(1, 4), $produtos)
                ->create();
        }
    }
}
