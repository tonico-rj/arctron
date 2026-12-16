<?php

namespace App\Http\Requests;

/**
 * Filtros de compras + paginação das listas completas por cliente e por produto.
 */
class TotaisRequest extends FiltrosComprasRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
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
        return [...parent::attributes(), 'por_pagina' => 'itens por página'];
    }
}
