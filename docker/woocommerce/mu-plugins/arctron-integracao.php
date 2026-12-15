<?php
/**
 * Plugin Name: Arctron - Integração
 * Description: Ajustes da loja de demonstração para enviar pedidos à API Arctron.
 *
 * Carregado automaticamente (mu-plugin) pelo docker-compose; não faz parte de
 * uma loja real, onde o CPF costuma vir do plugin "Brazilian Market".
 */

defined('ABSPATH') || exit;

// O WordPress bloqueia requisições para endereços de rede interna; a API está
// em http://nginx, dentro da rede do Docker.
add_filter('http_request_host_is_external', function ($externo, $host) {
    return $externo || $host === 'nginx';
}, 10, 2);

// Campo CPF no checkout (bloco de checkout do WooCommerce)
add_action('woocommerce_init', function () {
    if (! function_exists('woocommerce_register_additional_checkout_field')) {
        return;
    }

    woocommerce_register_additional_checkout_field([
        'id' => 'arctron/cpf',
        'label' => 'CPF',
        'location' => 'contact',
        'required' => true,
        'attributes' => ['autocomplete' => 'off', 'inputmode' => 'numeric'],
    ]);
});

// Inclui o CPF no JSON do pedido (REST API e webhooks), no mesmo lugar em
// que o plugin "Brazilian Market" o coloca: billing.cpf
add_filter('woocommerce_rest_prepare_shop_order_object', function ($resposta, $pedido) {
    $dados = $resposta->get_data();
    $dados['billing']['cpf'] = $pedido->get_meta('_wc_other/arctron/cpf') ?: $pedido->get_meta('billing_cpf');
    $resposta->set_data($dados);

    return $resposta;
}, 10, 2);

// E-mails da loja vão para o Mailpit (http://localhost:8025), como os da API
add_action('phpmailer_init', function ($mailer) {
    $mailer->isSMTP();
    $mailer->Host = 'mailpit';
    $mailer->Port = 1025;
    $mailer->SMTPAuth = false;
    $mailer->SMTPAutoTLS = false;
});

// Frases do WooCommerce que ainda não têm tradução no pacote pt_BR
add_filter('ngettext_woocommerce', function ($traducao, $singular, $plural, $quantidade) {
    $frases = ['Category:' => ['Categoria:', 'Categorias:'], 'Tag:' => ['Tag:', 'Tags:']];

    return isset($frases[$singular]) ? $frases[$singular][$quantidade === 1 ? 0 : 1] : $traducao;
}, 10, 4);
add_filter('gettext_woocommerce', function ($traducao, $texto) {
    return ['Category:' => 'Categoria:', 'Categories:' => 'Categorias:'][$texto] ?? $traducao;
}, 10, 2);

// O modelo de bloco da página de produto traz o prefixo "Category: " fixo no HTML
// (não passa pela tradução), então o trocamos na renderização do bloco.
add_filter('render_block_core/post-terms', function ($html) {
    return strtr($html, ['Category: ' => 'Categoria: ', 'Tags: ' => 'Etiquetas: ']);
});

// O medidor de força de senha do WooCommerce muda de altura quando o campo perde
// o foco e empurra o botão "Cadastre-se" para fora do clique (era preciso clicar
// duas vezes). Na loja de demonstração ele é desligado; qualquer senha é aceita.
add_action('wp_enqueue_scripts', function () {
    wp_dequeue_script('wc-password-strength-meter');
}, 100);

// Com o cupom de frete grátis, mostra só o frete grátis (sem o frete fixo ao lado).
add_filter('woocommerce_package_rates', function ($fretes) {
    $gratis = array_filter($fretes, fn ($frete) => $frete->get_method_id() === 'free_shipping');

    return $gratis ?: $fretes;
});
