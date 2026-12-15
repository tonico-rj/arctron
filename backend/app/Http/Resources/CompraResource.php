<?php

namespace App\Http\Resources;

use App\Models\Compra;
use Dedoc\Scramble\Attributes\SchemaName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Valores monetários são devolvidos como string ("250.00") para não perder
 * precisão em clientes que convertem números JSON para float.
 *
 * @mixin Compra
 */
#[SchemaName('Compra')]
class CompraResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo_referencia' => $this->codigo_referencia,
            'valor_total' => $this->valor_total,
            'valor_desconto' => $this->valor_desconto,
            'valor_final' => $this->valor_final,
            'data_compra' => $this->data_compra->toIso8601String(),
            'observacoes' => $this->observacoes,
            'origem' => $this->origem,
            'cliente' => [
                'id' => $this->cliente->id,
                'nome' => $this->cliente->nome,
                'email' => $this->cliente->email,
                'cpf' => $this->cliente->cpf,
                'cidade' => $this->cliente->cidade,
                'uf' => $this->cliente->uf,
            ],
            'produtos' => $this->itens->map(fn ($item) => [
                'id' => $item->produto->id,
                'nome' => $item->produto->nome,
                'quantidade' => $item->quantidade,
                'valor_unitario' => $item->valor_unitario,
                'valor_total' => $item->valor_total,
            ]),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
