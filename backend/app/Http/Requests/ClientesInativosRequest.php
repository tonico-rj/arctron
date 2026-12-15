<?php

namespace App\Http\Requests;

use App\Enums\FaixaInatividade;
use App\Enums\OrigemCompra;
use App\Enums\Uf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Filtros dos clientes inativos. Não herda os filtros de compras de propósito:
 * período, valor e busca não fazem sentido para "dias desde a última compra".
 */
class ClientesInativosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->query('uf'))) {
            $this->merge(['uf' => Str::upper(trim($this->query('uf')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Os comentários abaixo (descrição e @example) aparecem na documentação da API
        return [
            /**
             * Parte do nome, do e-mail ou do CPF do cliente.
             *
             * @example maria
             */
            'busca' => ['nullable', 'string', 'max:150'],
            /** Estado do cliente. */
            'uf' => ['nullable', Rule::enum(Uf::class)],
            /** Considera só as compras desta origem. */
            'origem' => ['nullable', Rule::enum(OrigemCompra::class)],
            /**
             * Lista só os clientes desta faixa de dias sem comprar.
             *
             * @example mais_de_90
             */
            'faixa' => ['nullable', Rule::enum(FaixaInatividade::class)],
            /** Clientes por página. Padrão: 10. */
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:100'],
            /** Página. */
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function busca(): ?string
    {
        $texto = trim((string) $this->validated('busca'));

        return $texto === '' ? null : $texto;
    }

    public function uf(): ?string
    {
        return $this->validated('uf');
    }

    public function origem(): ?OrigemCompra
    {
        return OrigemCompra::tryFrom((string) $this->validated('origem'));
    }

    public function faixa(): ?FaixaInatividade
    {
        return FaixaInatividade::tryFrom((string) $this->validated('faixa'));
    }

    public function porPagina(): int
    {
        return (int) ($this->validated('por_pagina') ?? 10);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['faixa' => 'faixa', 'por_pagina' => 'clientes por página'];
    }
}
