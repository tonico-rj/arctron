<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome', 150);
            $tabela->string('email', 150)->index();
            // Somente dígitos. Identifica o cliente: compras do mesmo CPF
            // reaproveitam o cadastro em vez de duplicá-lo.
            $tabela->char('cpf', 11)->unique();
            // Opcionais (não exigidos pelo desafio): alimentam gráficos por região
            $tabela->string('cidade', 100)->nullable();
            $tabela->char('uf', 2)->nullable()->index();
            $tabela->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
