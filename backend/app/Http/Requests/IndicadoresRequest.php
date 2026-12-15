<?php

namespace App\Http\Requests;

/**
 * Filtros de compras + tamanho dos rankings (por cliente e por produto).
 */
class IndicadoresRequest extends FiltrosComprasRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            /** Quantidade de itens nos rankings por cliente e por produto. Padrão: 10. */
            'limite' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function limite(): int
    {
        return (int) ($this->validated('limite') ?? 10);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'limite' => 'limite'];
    }
}
