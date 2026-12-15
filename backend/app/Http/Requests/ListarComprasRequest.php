<?php

namespace App\Http\Requests;

use App\Consultas\FiltrosCompras;
use Illuminate\Validation\Rule;

/**
 * Filtros de compras + ordenação e paginação da listagem.
 */
class ListarComprasRequest extends FiltrosComprasRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'ordenar_por' => ['nullable', Rule::in(FiltrosCompras::CAMPOS_ORDENACAO)],
            'direcao' => ['nullable', Rule::in(['asc', 'desc'])],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...parent::attributes(),
            'ordenar_por' => 'ordenação',
            'direcao' => 'direção',
            'por_pagina' => 'itens por página',
        ];
    }
}
