<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'woocommerce' => [
        // Mesmo segredo informado no webhook da loja (WooCommerce > Configurações > Avançado > Webhooks)
        'segredo_webhook' => env('WOOCOMMERCE_SEGREDO_WEBHOOK'),
    ],

    'assistente' => [
        // Provedor de IA do assistente de vendas (hoje só "gemini"; ver docs/decisoes/014)
        'provedor' => env('ASSISTENTE_PROVEDOR', 'gemini'),
        // Máximo de rodadas de ferramentas por pergunta
        'maximo_iteracoes' => (int) env('ASSISTENTE_MAXIMO_ITERACOES', 5),
    ],

    'gemini' => [
        // Chave gratuita em https://aistudio.google.com (Get API key)
        'chave' => env('GEMINI_API_KEY'),
        'modelo' => env('GEMINI_MODELO', 'gemini-3.5-flash-lite'),
        'url' => env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta'),
    ],

];
