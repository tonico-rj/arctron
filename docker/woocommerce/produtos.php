<?php

/**
 * Cria os produtos da loja de demonstração ou completa os que já existem
 * (descrição, categoria e imagem). Pode rodar várias vezes.
 *
 * Executado com: wp eval-file produtos.php
 */
require_once ABSPATH.'wp-admin/includes/file.php';
require_once ABSPATH.'wp-admin/includes/media.php';
require_once ABSPATH.'wp-admin/includes/image.php';

$produtos = [
    [
        'nome' => 'Camiseta Básica Azul',
        'preco' => '59.90',
        'categoria' => 'Roupas',
        'imagem' => 'camiseta-basica-azul.png',
        'resumo' => 'Camiseta de algodão penteado, macia e leve, com gola careca.',
        'descricao' => "Camiseta básica de caimento reto, feita em malha 100% algodão penteado.\n\nA gola careca com ribana e as costuras reforçadas garantem durabilidade, e o tecido respirável deixa a peça confortável o dia inteiro. Combina com tudo.",
    ],
    [
        'nome' => 'Moletom Canguru Cinza',
        'preco' => '189.90',
        'categoria' => 'Roupas',
        'imagem' => 'moletom-canguru-cinza.png',
        'resumo' => 'Moletom flanelado com capuz, bolso canguru e punhos em ribana.',
        'descricao' => "Moletom de algodão com poliéster, flanelado por dentro para os dias frios.\n\nTem capuz com cordão ajustável, bolso canguru frontal e punhos e barra em ribana, que mantêm o caimento depois de várias lavagens.",
    ],
    [
        'nome' => 'Boné Aba Curva Preto',
        'preco' => '79.90',
        'categoria' => 'Acessórios',
        'imagem' => 'bone-aba-curva-preto.png',
        'resumo' => 'Boné de sarja com aba curva e regulagem traseira.',
        'descricao' => "Boné de seis gomos em sarja de algodão, com aba curva estruturada.\n\nOs ilhoses bordados ajudam na ventilação e a regulagem traseira ajusta o tamanho. Tamanho único.",
    ],
    [
        'nome' => 'Tênis Esportivo Branco',
        'preco' => '349.90',
        'categoria' => 'Calçados',
        'imagem' => 'tenis-esportivo-branco.png',
        'resumo' => 'Tênis leve para corrida e dia a dia, com amortecimento no solado.',
        'descricao' => "Tênis com cabedal em tecido respirável e reforços sintéticos na biqueira e no calcanhar.\n\nA entressola em EVA amortece o impacto e o solado de borracha com ranhuras oferece aderência em diferentes pisos. Palmilha removível.",
    ],
    [
        'nome' => 'Mochila Executiva Preta',
        'preco' => '229.90',
        'categoria' => 'Acessórios',
        'imagem' => 'mochila-executiva-preta.png',
        'resumo' => 'Mochila resistente à água com compartimento acolchoado para notebook.',
        'descricao' => "Mochila em poliéster resistente à água, com compartimento acolchoado para notebook de até 15,6 polegadas.\n\nTem bolso frontal com zíper para objetos pequenos, alças almofadadas reguláveis e alça de mão reforçada. Capacidade de 20 litros.",
    ],
    [
        'nome' => 'Garrafa Térmica Inox',
        'preco' => '99.90',
        'categoria' => 'Acessórios',
        'imagem' => 'garrafa-termica-inox.png',
        'resumo' => 'Garrafa de aço inox com parede dupla: 750 ml, mantém a temperatura por horas.',
        'descricao' => "Garrafa térmica de aço inoxidável com parede dupla a vácuo.\n\nMantém bebidas geladas por até 24 horas e quentes por até 12 horas. Tampa rosqueável com vedação, livre de BPA. Capacidade de 750 ml.",
    ],
];

foreach ($produtos as $dados) {
    $existente = get_posts([
        'post_type' => 'product',
        'title' => $dados['nome'],
        'post_status' => 'any',
        'fields' => 'ids',
        'numberposts' => 1,
    ]);
    $produto = $existente ? wc_get_product($existente[0]) : new WC_Product_Simple;

    if (! $existente) {
        $produto->set_name($dados['nome']);
        $produto->set_regular_price($dados['preco']);
        $produto->set_status('publish');
    }

    $produto->set_short_description($dados['resumo']);
    $produto->set_description($dados['descricao']);
    $produto->set_category_ids([categoria($dados['categoria'])]);

    if (! $produto->get_image_id()) {
        $produto->set_image_id(importarImagem($dados['imagem'], $dados['nome']));
    }

    $produto->save();
    WP_CLI::log(sprintf('    %s: %s', $existente ? 'atualizado' : 'criado', $dados['nome']));
}

function categoria(string $nome): int
{
    $termo = term_exists($nome, 'product_cat') ?: wp_insert_term($nome, 'product_cat');

    return (int) $termo['term_id'];
}

/** Copia a imagem para a biblioteca de mídia do WordPress (que move o arquivo recebido) */
function importarImagem(string $arquivo, string $descricao): int
{
    $temporario = wp_tempnam($arquivo);
    copy(__DIR__."/imagens/{$arquivo}", $temporario);

    $id = media_handle_sideload(['name' => $arquivo, 'tmp_name' => $temporario], 0, $descricao);

    if (is_wp_error($id)) {
        WP_CLI::error("Falha ao importar {$arquivo}: ".$id->get_error_message());
    }

    update_post_meta($id, '_wp_attachment_image_alt', $descricao);

    return $id;
}
