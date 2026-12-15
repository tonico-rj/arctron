<?php

namespace App\Dados;

/**
 * Dados do cliente já validados e normalizados (CPF só com dígitos, UF maiúscula).
 */
final readonly class DadosCliente
{
    public function __construct(
        public string $nome,
        public string $email,
        public string $cpf,
        public ?string $cidade = null,
        public ?string $uf = null,
    ) {}
}
