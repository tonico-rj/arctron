<?php

use App\Http\Controllers\AssistenteController;
use App\Http\Controllers\ClientesInativosController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\IndicadorController;
use App\Http\Controllers\SaudeController;
use App\Http\Controllers\TotaisController;
use App\Http\Controllers\WebhookWooCommerceController;
use App\Http\Middleware\ValidarAssinaturaWooCommerce;
use Illuminate\Support\Facades\Route;

// Rotas da API (prefixo /api aplicado automaticamente pelo Laravel)

Route::get('/saude', SaudeController::class)->name('saude');

// Consultas usadas pelo dashboard (abertas nesta fase: ver docs/decisoes/006)
Route::get('/compras', [CompraController::class, 'index'])->name('compras.index');
Route::get('/compras/{compra}', [CompraController::class, 'show'])->whereNumber('compra')->name('compras.show');
Route::get('/indicadores', IndicadorController::class)->name('indicadores');
Route::get('/indicadores/clientes-inativos', ClientesInativosController::class)->name('indicadores.clientes-inativos');
Route::get('/indicadores/clientes', [TotaisController::class, 'clientes'])->name('indicadores.clientes');
Route::get('/indicadores/produtos', [TotaisController::class, 'produtos'])->name('indicadores.produtos');

// Assistente de IA (perguntas sobre as vendas): cada pergunta chama um provedor
// externo, então o limite por IP protege a cota/custo (ver docs/decisoes/014)
Route::get('/assistente', [AssistenteController::class, 'show'])->name('assistente.show');
Route::post('/assistente/perguntas', [AssistenteController::class, 'store'])
    ->middleware('throttle:assistente')
    ->name('assistente.perguntas');

// Envio de compras por sistemas externos: exige token (php artisan api:gerar-token)
Route::middleware(['auth:sanctum', 'throttle:ingestao'])->group(function () {
    Route::post('/compras', [CompraController::class, 'store'])->name('compras.store');
});

// Webhook do WooCommerce: autenticado pela assinatura HMAC (ver docs/decisoes/012)
Route::post('/integracoes/woocommerce/pedidos', WebhookWooCommerceController::class)
    ->middleware(['throttle:ingestao', ValidarAssinaturaWooCommerce::class])
    ->name('integracoes.woocommerce.pedidos');
