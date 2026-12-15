<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $tabela) {
            $tabela->id();
            // O desafio identifica o produto apenas pelo nome.
            // O preço não fica aqui: ele é registrado em cada item de compra.
            $tabela->string('nome', 150)->unique();
            $tabela->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};
