<?php

namespace App\Suporte;

/**
 * Normalização e validação de CPF.
 */
final class Cpf
{
    /**
     * Remove pontuação: "529.982.247-25" -> "52998224725".
     */
    public static function somenteDigitos(string $cpf): string
    {
        return preg_replace('/\D/', '', $cpf) ?? '';
    }

    /**
     * Valida os dois dígitos verificadores.
     *
     * Cada dígito verificador é calculado a partir dos dígitos anteriores,
     * multiplicados por pesos decrescentes (10..2 para o 1º e 11..2 para o 2º).
     * O dígito é 0 se o resto da soma * 10 por 11 for 10; senão, é o próprio resto.
     */
    public static function valido(string $cpf): bool
    {
        $cpf = self::somenteDigitos($cpf);

        // Sequências como 111.111.111-11 passam no cálculo, mas são inválidas
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }

        foreach ([9, 10] as $posicaoDigito) {
            $soma = 0;
            for ($i = 0; $i < $posicaoDigito; $i++) {
                $soma += (int) $cpf[$i] * ($posicaoDigito + 1 - $i);
            }

            $digitoEsperado = ($soma * 10) % 11 % 10;

            if ((int) $cpf[$posicaoDigito] !== $digitoEsperado) {
                return false;
            }
        }

        return true;
    }
}
