<?php

namespace App\Suporte;

use InvalidArgumentException;

/**
 * Operações com valores monetários sem contas em float.
 *
 * Os valores são convertidos para centavos (inteiros) antes de qualquer
 * conta, evitando erros como 0.1 + 0.2 = 0.30000000000000004. A conversão
 * lê o valor como texto, casa a casa, e a volta para decimal e para reais
 * usa divisão inteira: nenhum passo depende da aproximação binária do float.
 */
final class Dinheiro
{
    /**
     * "19.90" | 19.9 | 20 -> 1990 | 1990 | 2000
     *
     * Valores com mais de 2 casas são arredondados na terceira casa, como o
     * round() do PHP (a partir de 5, para longe do zero).
     */
    public static function paraCentavos(string|int|float $valor): int
    {
        // O JSON chega ao PHP com os números já em float: o json_decode não
        // oferece outra opção. Aqui ele vira texto com 10 casas (o PHP
        // arredonda corretamente nessa conversão) e daí em diante só há texto
        // e inteiros. 19.9, guardado como 19.899999999999998..., vira "19.9000000000".
        $texto = is_float($valor) ? number_format($valor, 10, '.', '') : trim((string) $valor);

        if (! preg_match('/^([+-]?)(\d*)(?:\.(\d*))?$/', $texto, $partes) || ($partes[2] === '' && ($partes[3] ?? '') === '')) {
            throw new InvalidArgumentException("Valor monetário inválido: \"{$texto}\".");
        }

        [, $sinal, $reais] = $partes;
        $decimais = str_pad($partes[3] ?? '', 3, '0');

        $centavos = (int) $reais * 100 + (int) substr($decimais, 0, 2);
        if ($decimais[2] >= '5') {
            $centavos++;
        }

        return $sinal === '-' ? -$centavos : $centavos;
    }

    /**
     * 1990 -> "19.90" (formato aceito pelas colunas DECIMAL do banco)
     */
    public static function deCentavos(int $centavos): string
    {
        $absoluto = abs($centavos);

        return sprintf('%s%d.%02d', $centavos < 0 ? '-' : '', intdiv($absoluto, 100), $absoluto % 100);
    }

    /**
     * "1234.5" -> "R$ 1.234,50"
     */
    public static function formatar(string|int|float $valor): string
    {
        return self::formatarCentavos(self::paraCentavos($valor));
    }

    /**
     * 123450 -> "R$ 1.234,50"
     */
    public static function formatarCentavos(int $centavos): string
    {
        $absoluto = abs($centavos);
        // Ponto a cada 3 dígitos, da direita para a esquerda: 1234567 -> 1.234.567
        $reais = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', (string) intdiv($absoluto, 100));

        return sprintf('%sR$ %s,%02d', $centavos < 0 ? '-' : '', $reais, $absoluto % 100);
    }
}
