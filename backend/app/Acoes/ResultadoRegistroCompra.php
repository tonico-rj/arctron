<?php

namespace App\Acoes;

use App\Models\Compra;

final readonly class ResultadoRegistroCompra
{
    public function __construct(
        public Compra $compra,
        /** true quando o código de referência já existia e o envio foi ignorado */
        public bool $duplicada,
    ) {}
}
