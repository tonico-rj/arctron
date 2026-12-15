<?php

/**
 * Cupons de demonstração (executado por `wp eval-file`). Idempotente: cria o
 * cupom ou atualiza as regras se ele já existir. Cada cupom mostra uma regra
 * diferente do WooCommerce; ver a tabela no README.
 */
$calcados = get_term_by('slug', 'calcados', 'product_cat');

$cupons = [
    'arctron10' => [
        'descricao' => '10% de desconto no carrinho.',
        'tipo' => 'percent',
        'valor' => '10',
    ],
    'bemvindo20' => [
        'descricao' => 'R$ 20 de desconto em compras a partir de R$ 100, uma vez por cliente.',
        'tipo' => 'fixed_cart',
        'valor' => '20',
        'minimo' => '100',
        'usos_por_cliente' => 1,
    ],
    'calcados15' => [
        'descricao' => '15% de desconto nos produtos da categoria Calçados.',
        'tipo' => 'percent',
        'valor' => '15',
        'categorias' => $calcados ? [$calcados->term_id] : [],
    ],
    'fretegratis' => [
        'descricao' => 'Frete grátis (o frete não entra no valor da compra enviada à API).',
        'tipo' => 'fixed_cart',
        'valor' => '0',
        'frete_gratis' => true,
    ],
    'blackfriday' => [
        'descricao' => '30% de desconto, vencido em 30/11/2026 (a loja recusa).',
        'tipo' => 'percent',
        'valor' => '30',
        'validade' => '2026-11-30',
    ],
];

foreach ($cupons as $codigo => $regras) {
    $id = wc_get_coupon_id_by_code($codigo);
    $cupom = new WC_Coupon($id ?: 0);

    $cupom->set_code($codigo);
    $cupom->set_description($regras['descricao']);
    $cupom->set_discount_type($regras['tipo']);
    $cupom->set_amount($regras['valor']);
    $cupom->set_minimum_amount($regras['minimo'] ?? '');
    $cupom->set_usage_limit_per_user($regras['usos_por_cliente'] ?? 0);
    $cupom->set_product_categories($regras['categorias'] ?? []);
    $cupom->set_free_shipping($regras['frete_gratis'] ?? false);
    $cupom->set_date_expires(isset($regras['validade']) ? $regras['validade'].' 23:59:59' : null);
    $cupom->save();

    WP_CLI::log(sprintf('    %s: %s', $id ? 'atualizado' : 'criado', strtoupper($codigo)));
}
