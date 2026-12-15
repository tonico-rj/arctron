<?php

/**
 * Cria um pedido pago na loja, com cliente e produtos sorteados, seguindo o
 * caminho de um checkout: o pedido nasce pendente (a API ignora), recebe
 * itens, frete e cupom, e só então é pago. Esse último evento chega à API
 * pelo webhook e vira a compra WC-<número>.
 *
 * Executado com: wp eval-file criar-pedido.php [CUPOM]
 * Sem cupom, metade dos pedidos usa o ARCTRON10.
 */
$codigoCupom = strtolower($args[0] ?? (random_int(0, 1) === 1 ? 'arctron10' : ''));
$cupom = null;
if ($codigoCupom !== '') {
    if (! wc_get_coupon_id_by_code($codigoCupom)) {
        WP_CLI::error('Cupom '.strtoupper($codigoCupom).' não existe. Cupons: ARCTRON10, BEMVINDO20, CALCADOS15, FRETEGRATIS, BLACKFRIDAY.');
    }
    $cupom = new WC_Coupon($codigoCupom);
}

$clientes = [
    ['Ana', 'Ribeiro', 'ana.ribeiro@exemplo.com', '526.018.159-06', 'Niterói', 'RJ'],
    ['Bruno', 'Carvalho', 'bruno.carvalho@exemplo.com', '083.016.613-05', 'Campinas', 'SP'],
    ['Carla', 'Mendes', 'carla.mendes@exemplo.com', '186.091.390-34', 'Belo Horizonte', 'MG'],
    ['Diego', 'Farias', 'diego.farias@exemplo.com', '996.030.824-30', 'Salvador', 'BA'],
    ['Elisa', 'Prado', 'elisa.prado@exemplo.com', '628.194.821-12', 'Curitiba', 'PR'],
    ['Fábio', 'Nunes', 'fabio.nunes@exemplo.com', '993.518.190-19', 'Recife', 'PE'],
];
[$nome, $sobrenome, $email, $cpf, $cidade, $uf] = $clientes[array_rand($clientes)];

$pedido = wc_create_order();
$pedido->set_address([
    'first_name' => $nome,
    'last_name' => $sobrenome,
    'email' => $email,
    'address_1' => 'Rua Exemplo, 100',
    'city' => $cidade,
    'state' => $uf,
    'postcode' => '20000-000',
    'country' => 'BR',
], 'billing');
$pedido->update_meta_data('billing_cpf', $cpf);

$produtos = wc_get_products(['status' => 'publish', 'limit' => -1]);
shuffle($produtos);

// Cupom restrito a categorias: o pedido precisa ter um produto delas
if ($cupom && $cupom->get_product_categories()) {
    usort($produtos, fn ($produto) => array_intersect($produto->get_category_ids(), $cupom->get_product_categories()) ? -1 : 1);
}
$escolhidos = array_slice($produtos, 0, random_int(1, 3));
foreach ($escolhidos as $produto) {
    $pedido->add_product($produto, random_int(1, 3));
}

// Cupom com valor mínimo: acrescenta unidades até atingir o mínimo
while ($cupom && (float) $cupom->get_minimum_amount() > 0 && $pedido->get_subtotal() < (float) $cupom->get_minimum_amount()) {
    $pedido->add_product($escolhidos[0], 1);
    $pedido->calculate_totals(false);
}

$freteGratis = $cupom && $cupom->get_free_shipping();
$frete = new WC_Order_Item_Shipping;
$frete->set_method_title($freteGratis ? 'Frete grátis' : 'Frete fixo');
$frete->set_method_id($freteGratis ? 'free_shipping' : 'flat_rate');
$frete->set_total($freteGratis ? '0.00' : '20.00');
$pedido->add_item($frete);

$pedido->set_payment_method('cod');
$pedido->set_payment_method_title('Pagamento na entrega');
$pedido->calculate_totals();

// O WooCommerce valida o cupom (validade, mínimo, uso por cliente) e recalcula os totais
if ($cupom) {
    $resultado = $pedido->apply_coupon($codigoCupom);
    if (is_wp_error($resultado)) {
        $pedido->delete(true);
        WP_CLI::error('Cupom '.strtoupper($codigoCupom).' recusado pela loja: '.html_entity_decode(wp_strip_all_tags($resultado->get_error_message())));
    }
}
$pedido->save();

$pedido->update_status('processing', 'Pedido de teste criado pelo WP-CLI.');

WP_CLI::success(sprintf(
    'Pedido #%s de %s %s (%s/%s), total %s%s. Compra esperada na API: WC-%s',
    $pedido->get_order_number(),
    $nome,
    $sobrenome,
    $cidade,
    $uf,
    html_entity_decode(wp_strip_all_tags(wc_price($pedido->get_total()))),
    $cupom ? ' com cupom '.strtoupper($codigoCupom) : '',
    $pedido->get_order_number(),
));
