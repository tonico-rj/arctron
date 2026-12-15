<?php

namespace Database\Factories;

use App\Enums\OrigemCompra;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\ItemCompra;
use App\Models\Produto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Compra>
 */
class CompraFactory extends Factory
{
    private const OBSERVACOES = [
        'Produto enviado para o cliente por SEDEX',
        'Entrega agendada para horário comercial',
        'Cliente solicitou embalagem para presente',
        'Retirada na loja',
    ];

    /**
     * Compra "avulsa", sem itens: útil para testar regras da própria tabela.
     * Para compras consistentes (total = soma dos itens), use comItens().
     */
    public function definition(): array
    {
        $valorTotal = fake()->randomFloat(2, 50, 3000);

        return [
            'codigo_referencia' => 'PED-'.fake()->unique()->numerify('######'),
            'cliente_id' => Cliente::factory(),
            'valor_total' => $valorTotal,
            'valor_desconto' => 0,
            'data_compra' => fake()->dateTimeBetween('-6 months'),
            'observacoes' => fake()->optional(0.4)->randomElement(self::OBSERVACOES),
            'origem' => OrigemCompra::Api,
        ];
    }

    /**
     * Cria a compra com itens e recalcula os valores para que
     * valor_total seja exatamente a soma dos itens.
     *
     * @param  Collection<int, Produto>|null  $produtos  produtos já existentes a sortear;
     *                                                   sem eles, novos produtos são criados
     */
    public function comItens(int $quantidadeItens = 2, ?Collection $produtos = null): static
    {
        return $this->afterCreating(function (Compra $compra) use ($quantidadeItens, $produtos) {
            $produtosDaCompra = $produtos
                ? $produtos->random(min($quantidadeItens, $produtos->count()))
                : Produto::factory()->count($quantidadeItens)->create();

            foreach ($produtosDaCompra as $produto) {
                ItemCompra::factory()->for($compra)->for($produto)->create();
            }

            // valor_total dos itens é calculado pelo banco
            $valorTotal = (float) $compra->itens()->sum('valor_total');

            // ~40% das compras recebem desconto de 5% a 15%
            $percentualDesconto = fake()->boolean(40) ? fake()->numberBetween(5, 15) : 0;

            $compra->update([
                'valor_total' => $valorTotal,
                'valor_desconto' => round($valorTotal * $percentualDesconto / 100, 2),
            ]);
            // Recarrega para trazer o valor_final recalculado pelo banco
            $compra->refresh();
        });
    }

    public function comDesconto(float $valorDesconto): static
    {
        return $this->state(['valor_desconto' => $valorDesconto]);
    }

    public function doWooCommerce(): static
    {
        return $this->state(['origem' => OrigemCompra::WooCommerce]);
    }
}
