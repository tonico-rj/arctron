<?php

namespace App\Enums;

/**
 * Faixas de dias desde a última compra do cliente. São exclusivas: cada
 * cliente cai em uma só, então a soma das faixas é o total de clientes.
 */
enum FaixaInatividade: string
{
    case Ate30 = 'ate_30';
    case De31a60 = 'de_31_a_60';
    case De61a90 = 'de_61_a_90';
    case Mais90 = 'mais_de_90';

    public function rotulo(): string
    {
        return match ($this) {
            self::Ate30 => 'Até 30 dias',
            self::De31a60 => '31 a 60 dias',
            self::De61a90 => '61 a 90 dias',
            self::Mais90 => 'Mais de 90 dias',
        };
    }

    /** Maior número de dias da faixa (nulo = sem limite). */
    public function diasMaximo(): ?int
    {
        return match ($this) {
            self::Ate30 => 30,
            self::De31a60 => 60,
            self::De61a90 => 90,
            self::Mais90 => null,
        };
    }

    /**
     * Expressão SQL que classifica uma coluna de dias na faixa correspondente.
     */
    public static function expressaoSql(string $colunaDias): string
    {
        $casos = collect(self::cases())
            ->filter(fn (self $faixa) => $faixa->diasMaximo() !== null)
            ->map(fn (self $faixa) => "WHEN {$colunaDias} <= {$faixa->diasMaximo()} THEN '{$faixa->value}'")
            ->implode(' ');

        return "CASE {$casos} ELSE '".self::Mais90->value."' END";
    }
}
