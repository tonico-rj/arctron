<?php

namespace Tests\Unit;

use App\Suporte\Dinheiro;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DinheiroTest extends TestCase
{
    public function test_converte_para_centavos_sem_erro_de_float(): void
    {
        // Em float, 0.1 + 0.2 = 0.30000000000000004; em centavos a conta é exata
        $this->assertSame(30, Dinheiro::paraCentavos(0.1) + Dinheiro::paraCentavos(0.2));
        $this->assertSame(1990, Dinheiro::paraCentavos('19.90'));
        $this->assertSame(1644_21, Dinheiro::paraCentavos(1644.2099999999998));
    }

    /**
     * @return array<string, array{string|int|float, int}>
     */
    public static function valores(): array
    {
        return [
            'texto com 2 casas' => ['19.90', 1990],
            'texto com 1 casa' => ['19.9', 1990],
            'texto inteiro' => ['250', 25000],
            'inteiro' => [250, 25000],
            'float vindo do JSON' => [19.9, 1990],
            'float com erro binário' => [0.29, 29],
            'só centavos' => ['0.05', 5],
            'sem zero à esquerda' => ['.5', 50],
            'terceira casa arredonda para cima' => ['10.005', 1001],
            'terceira casa arredonda para baixo' => ['10.004', 1000],
            'maior valor aceito pela API' => ['9999999999.99', 999999999999],
            'negativo' => ['-5.25', -525],
            'espaços em volta' => [' 7.50 ', 750],
        ];
    }

    #[DataProvider('valores')]
    public function test_le_valores_em_varios_formatos(string|int|float $valor, int $centavos): void
    {
        $this->assertSame($centavos, Dinheiro::paraCentavos($valor));
    }

    public function test_recusa_texto_que_nao_e_numero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Dinheiro::paraCentavos('12,50');
    }

    public function test_converte_de_centavos_para_decimal(): void
    {
        $this->assertSame('19.90', Dinheiro::deCentavos(1990));
        $this->assertSame('0.05', Dinheiro::deCentavos(5));
        $this->assertSame('9999999999.99', Dinheiro::deCentavos(999999999999));
        $this->assertSame('-5.25', Dinheiro::deCentavos(-525));
    }

    public function test_formata_em_reais(): void
    {
        $this->assertSame('R$ 1.234,50', Dinheiro::formatar('1234.5'));
        $this->assertSame('R$ 0,05', Dinheiro::formatar(0.05));
        $this->assertSame('R$ 1.234.567,89', Dinheiro::formatarCentavos(123456789));
        $this->assertSame('R$ 999,00', Dinheiro::formatarCentavos(99900));
    }
}
