<?php

namespace Tests\Unit;

use App\Suporte\Dinheiro;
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

    public function test_converte_de_centavos_para_decimal(): void
    {
        $this->assertSame('19.90', Dinheiro::deCentavos(1990));
        $this->assertSame('0.05', Dinheiro::deCentavos(5));
    }

    public function test_formata_em_reais(): void
    {
        $this->assertSame('R$ 1.234,50', Dinheiro::formatar('1234.5'));
    }
}
