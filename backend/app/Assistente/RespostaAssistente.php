<?php

namespace App\Assistente;

final readonly class RespostaAssistente
{
    /**
     * @param  list<array{nome: string, argumentos: array<string, mixed>}>  $ferramentasUsadas
     */
    public function __construct(
        public string $texto,
        public array $ferramentasUsadas = [],
    ) {}
}
