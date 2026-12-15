<?php

/**
 * Páginas, endereços e rodapé da loja em português.
 *
 * Traduz o título e o endereço das páginas criadas pelo WooCommerce e pelo
 * WordPress (lojas instaladas antes da tradução têm essas páginas em inglês).
 *
 * Atualiza só título e endereço, direto na tabela: wp_update_post revalidaria
 * o modelo da página da loja ("archive-product"), que o tema não declara.
 *
 * Executado com: wp eval-file paginas.php
 */
$paginas = [
    'woocommerce_shop_page_id' => ['Loja', 'loja'],
    'woocommerce_cart_page_id' => ['Carrinho', 'carrinho'],
    'woocommerce_checkout_page_id' => ['Finalizar compra', 'finalizar-compra'],
    'woocommerce_myaccount_page_id' => ['Minha conta', 'minha-conta'],
    'woocommerce_refund_returns_page_id' => ['Política de trocas e devoluções', 'trocas-e-devolucoes'],
    'wp_page_for_privacy_policy' => ['Política de privacidade', 'politica-de-privacidade'],
];

global $wpdb;

foreach ($paginas as $opcao => [$titulo, $endereco]) {
    $id = (int) get_option($opcao);

    if ($id > 0 && get_post($id)) {
        $wpdb->update($wpdb->posts, ['post_title' => $titulo, 'post_name' => $endereco], ['ID' => $id]);
        clean_post_cache($id);
    }
}

// Endereços dos produtos e categorias: /produto/... e /categoria/...
update_option('woocommerce_permalinks', array_merge((array) get_option('woocommerce_permalinks', []), [
    'product_base' => 'produto',
    'category_base' => 'categoria',
    'tag_base' => 'etiqueta',
]));

// Rodapé próprio no lugar do rodapé de exemplo do tema (links fictícios)
$rodape = <<<'HTML'
<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
<!-- wp:group {"align":"wide","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->
<div class="wp-block-group alignwide">
<!-- wp:group {"layout":{"type":"flex","orientation":"vertical"}} -->
<div class="wp-block-group"><!-- wp:site-title {"level":0} /-->
<!-- wp:site-tagline /--></div>
<!-- /wp:group -->
<!-- wp:paragraph {"fontSize":"small"} -->
<p class="has-small-font-size">Loja de demonstração do desafio Arctron.<br>Pedidos pagos são enviados à API por webhook.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
HTML;

$tema = get_stylesheet();
$existente = get_posts([
    'post_type' => 'wp_template_part',
    'name' => 'footer',
    'post_status' => 'any',
    'numberposts' => 1,
    'tax_query' => [['taxonomy' => 'wp_theme', 'field' => 'name', 'terms' => $tema]],
]);

$id = wp_insert_post([
    'ID' => $existente[0]->ID ?? 0,
    'post_type' => 'wp_template_part',
    'post_name' => 'footer',
    'post_title' => 'Rodapé',
    'post_status' => 'publish',
    'post_content' => $rodape,
], true);

if (is_wp_error($id)) {
    WP_CLI::error('Falha ao salvar o rodapé: '.$id->get_error_message());
}
wp_set_object_terms($id, $tema, 'wp_theme');
wp_set_object_terms($id, 'footer', 'wp_template_part_area');

WP_CLI::log('    páginas, endereços e rodapé em português');
