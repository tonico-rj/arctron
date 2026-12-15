<?php

namespace Database\Factories;

use App\Models\Produto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produto>
 */
class ProdutoFactory extends Factory
{
    private const TIPOS = [
        'Camiseta Básica', 'Calça Jeans', 'Tênis Esportivo', 'Mochila Executiva',
        'Jaqueta Corta-Vento', 'Boné Aba Curva', 'Relógio Digital', 'Fone Bluetooth',
        'Garrafa Térmica', 'Carteira de Couro', 'Óculos de Sol', 'Moletom Canguru',
    ];

    private const VARIANTES = [
        'Preto', 'Branco', 'Azul', 'Cinza', 'Verde', 'Vermelho', 'Bege', 'Grafite',
    ];

    public function definition(): array
    {
        return [
            'nome' => fake()->unique()->randomElement(self::nomesPossiveis()),
        ];
    }

    /**
     * Todas as combinações tipo + variante: 12 x 8 = 96 nomes únicos.
     *
     * @return list<string>
     */
    private static function nomesPossiveis(): array
    {
        static $nomes = null;

        return $nomes ??= collect(self::TIPOS)
            ->crossJoin(self::VARIANTES)
            ->map(fn (array $par) => implode(' ', $par))
            ->all();
    }
}
