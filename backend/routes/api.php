<?php

use App\Http\Controllers\CompraController;
use App\Http\Controllers\IndicadorController;
use App\Http\Controllers\SaudeController;
use Illuminate\Support\Facades\Route;

// Rotas da API (prefixo /api aplicado automaticamente pelo Laravel)

Route::get('/saude', SaudeController::class)->name('saude');

// Consultas usadas pelo dashboard (abertas nesta fase: ver docs/decisoes/006)
Route::get('/compras', [CompraController::class, 'index'])->name('compras.index');
Route::get('/compras/{compra}', [CompraController::class, 'show'])->whereNumber('compra')->name('compras.show');
Route::get('/indicadores', IndicadorController::class)->name('indicadores');

// Envio de compras por sistemas externos: exige token (php artisan api:gerar-token)
Route::middleware(['auth:sanctum', 'throttle:ingestao'])->group(function () {
    Route::post('/compras', [CompraController::class, 'store'])->name('compras.store');
});
