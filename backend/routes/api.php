<?php

use App\Http\Controllers\SaudeController;
use Illuminate\Support\Facades\Route;

// Rotas da API (prefixo /api aplicado automaticamente pelo Laravel)

Route::get('/saude', SaudeController::class)->name('saude');
