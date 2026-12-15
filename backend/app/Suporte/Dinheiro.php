<?php

namespace App\Suporte;

/**
 * Operações com valores monetários sem usar float.
 *
 * Os valores são convertidos para centavos (inteiros) antes de qualquer
 * conta, evitando erros como 0.1 + 0.2 = 0.30000000000000004.
 */
final class Dinheiro
{
    /**
     * "19.90" | 19.9 -> 1990
     */
    public static function paraCentavos(string|int|float $valor): int
    {
        return (int) round(((float) $valor) * 100);
    }

    /**
     * 1990 -> "19.90" (formato aceito pelas colunas DECIMAL do banco)
     */
    public static function deCentavos(int $centavos): string
    {
        return number_format($centavos / 100, 2, '.', '');
    }

    /**
     * "1234.5" -> "R$ 1.234,50"
     */
    public static function formatar(string|int|float $valor): string
    {
        return 'R$ '.number_format((float) $valor, 2, ',', '.');
    }
}
