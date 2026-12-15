<?php

namespace App\Models;

use App\Enums\OrigemCompra;
use Database\Factories\CompraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Valores monetários são sempre positivos. valor_final é calculado pelo banco
 * (valor_total - valor_desconto) e por isso não é preenchível.
 */
#[Fillable([
    'codigo_referencia',
    'cliente_id',
    'valor_total',
    'valor_desconto',
    'data_compra',
    'observacoes',
    'origem',
])]
class Compra extends Model
{
    /** @use HasFactory<CompraFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            // decimal:2 devolve string ("10.50"), evitando imprecisão de float
            'valor_total' => 'decimal:2',
            'valor_desconto' => 'decimal:2',
            'valor_final' => 'decimal:2',
            'data_compra' => 'datetime',
            'origem' => OrigemCompra::class,
        ];
    }

    /**
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * @return HasMany<ItemCompra, $this>
     */
    public function itens(): HasMany
    {
        return $this->hasMany(ItemCompra::class);
    }

    /**
     * @return BelongsToMany<Produto, $this>
     */
    public function produtos(): BelongsToMany
    {
        return $this->belongsToMany(Produto::class, 'itens_compra')
            ->withPivot(['quantidade', 'valor_unitario', 'valor_total'])
            ->withTimestamps();
    }
}
