<?php

namespace Tests\Unit;

use App\Suporte\Cpf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CpfTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function cpfs(): array
    {
        return [
            'válido sem pontuação' => ['52998224725', true],
            'válido com pontuação' => ['529.982.247-25', true],
            'outro válido' => ['111.444.777-35', true],
            'primeiro dígito errado' => ['529.982.247-35', false],
            'segundo dígito errado' => ['529.982.247-26', false],
            'todos os dígitos iguais' => ['111.111.111-11', false],
            'curto demais' => ['5299822472', false],
            'longo demais' => ['529982247250', false],
            'vazio' => ['', false],
        ];
    }

    #[DataProvider('cpfs')]
    public function test_valida_digitos_verificadores(string $cpf, bool $esperado): void
    {
        $this->assertSame($esperado, Cpf::valido($cpf));
    }

    public function test_remove_pontuacao(): void
    {
        $this->assertSame('52998224725', Cpf::somenteDigitos(' 529.982.247-25 '));
    }
}
