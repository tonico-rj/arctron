<?php

namespace App\Enums;

/**
 * De onde a compra chegou ao sistema.
 */
enum OrigemCompra: string
{
    case Api = 'api';
    case WooCommerce = 'woocommerce';
}
