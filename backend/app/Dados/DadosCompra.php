<?php

namespace App\Dados;

use App\Enums\OrigemCompra;
use DateTimeInterface;

/**
 * Compra pronta para ser registrada, independente de onde veio
 * (API própria, WooCommerce...). Cada origem converte seu formato para cá
 * e todas usam a mesma ação RegistrarCompra.
 */
final readonly class DadosCompra
{
    /**
     * @param  list<DadosItemCompra>  $itens
     */
    public function __construct(
        public string $codigoReferencia,
        public int $valorTotalCentavos,
        public int $valorDescontoCentavos,
        public DateTimeInterface $dataCompra,
        public DadosCliente $cliente,
        public array $itens,
        public ?string $observacoes = null,
        public OrigemCompra $origem = OrigemCompra::Api,
    ) {}
}
