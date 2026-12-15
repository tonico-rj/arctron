<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itens_compra', function (Blueprint $tabela) {
            $tabela->id();
            // Itens não existem sem a compra: excluí-la remove os itens
            $tabela->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
            $tabela->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $tabela->unsignedInteger('quantidade');
            // Preço praticado nesta compra (pode variar entre compras)
            $tabela->decimal('valor_unitario', 12, 2);
            // Gravado pelo banco para acelerar as métricas por produto
            $tabela->decimal('valor_total', 12, 2)->storedAs('quantidade * valor_unitario');
            $tabela->timestamps();

            // Um produto aparece uma vez por compra (quantidades são somadas)
            $tabela->unique(['compra_id', 'produto_id']);
        });

        DB::statement('ALTER TABLE itens_compra
            ADD CONSTRAINT itens_compra_quantidade_positiva CHECK (quantidade > 0),
            ADD CONSTRAINT itens_compra_valor_unitario_positivo CHECK (valor_unitario >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('itens_compra');
    }
};
