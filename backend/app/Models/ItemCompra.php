<?php

namespace App\Models;

use Database\Factories\ItemCompraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * valor_total do item é calculado pelo banco (quantidade * valor_unitario).
 */
#[Table('itens_compra')] // o plural automático do Laravel seria "item_compras"
#[Fillable(['compra_id', 'produto_id', 'quantidade', 'valor_unitario'])]
class ItemCompra extends Model
{
    /** @use HasFactory<ItemCompraFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'quantidade' => 'integer',
            'valor_unitario' => 'decimal:2',
            'valor_total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Compra, $this>
     */
    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }

    /**
     * @return BelongsTo<Produto, $this>
     */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }
}
