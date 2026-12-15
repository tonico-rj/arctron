<?php

use App\Http\Controllers\CompraController;
use App\Http\Controllers\SaudeController;
use Illuminate\Support\Facades\Route;

// Rotas da API (prefixo /api aplicado automaticamente pelo Laravel)

Route::get('/saude', SaudeController::class)->name('saude');

// Envio de compras por sistemas externos: exige token (php artisan api:gerar-token)
Route::middleware(['auth:sanctum', 'throttle:ingestao'])->group(function () {
    Route::post('/compras', [CompraController::class, 'store'])->name('compras.store');
});
