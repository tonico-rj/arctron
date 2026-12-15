<?php

namespace Database\Factories;

use App\Models\Compra;
use App\Models\ItemCompra;
use App\Models\Produto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemCompra>
 */
class ItemCompraFactory extends Factory
{
    public function definition(): array
    {
        return [
            'compra_id' => Compra::factory(),
            'produto_id' => Produto::factory(),
            'quantidade' => fake()->numberBetween(1, 5),
            'valor_unitario' => fake()->randomFloat(2, 19.9, 899.9),
        ];
    }
}
