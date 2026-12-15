<?php

namespace App\Dados;

use Illuminate\Support\Str;

final readonly class DadosItemCompra
{
    public function __construct(
        public string $nomeProduto,
        public int $quantidade,
        /** Em centavos, para não depender de float */
        public int $valorUnitarioCentavos,
    ) {}

    /**
     * Chave para identificar o mesmo produto: ignora maiúsculas e espaços nas
     * pontas, como faz a collation do MySQL no índice único de produtos.nome.
     */
    public static function chaveProduto(string $nome): string
    {
        return Str::lower(trim($nome));
    }
}
