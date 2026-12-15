<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            // Provider pt_BR do Faker gera CPFs com dígitos verificadores válidos
            'cpf' => fake()->unique()->cpf(false),
            'cidade' => fake()->city(),
            'uf' => fake()->stateAbbr(),
        ];
    }

    /**
     * Cliente sem localização (campos opcionais).
     */
    public function semLocalizacao(): static
    {
        return $this->state(['cidade' => null, 'uf' => null]);
    }
}
