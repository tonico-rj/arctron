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
            /** Campo de ordenação. Padrão: data_compra. */
            'ordenar_por' => ['nullable', Rule::in(FiltrosCompras::CAMPOS_ORDENACAO)],
            /** Padrão: desc (mais recentes/maiores primeiro). */
            'direcao' => ['nullable', Rule::in(['asc', 'desc'])],
            /** Itens por página. Padrão: 15. */
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:100'],
            /** Página. */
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
