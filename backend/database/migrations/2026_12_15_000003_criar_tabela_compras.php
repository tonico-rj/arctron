<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $tabela) {
            $tabela->id();
            // Único: garante no banco que a mesma compra não é processada duas vezes
            $tabela->string('codigo_referencia', 100)->unique();
            $tabela->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();

            // Valores sempre positivos; o sinal negativo do desconto é só exibição.
            $tabela->decimal('valor_total', 12, 2)->index();
            $tabela->decimal('valor_desconto', 12, 2)->default(0);
            // Calculado e gravado pelo próprio banco: nunca fica inconsistente
            $tabela->decimal('valor_final', 12, 2)->storedAs('valor_total - valor_desconto')->index();

            $tabela->dateTime('data_compra')->index();
            $tabela->text('observacoes')->nullable();
            $tabela->string('origem', 30)->default('api');
            $tabela->timestamps();
        });

        // O schema builder do Laravel não tem API para CHECK; usamos SQL direto.
        // MySQL 8.0.16+ e MariaDB 10.2+ aplicam essas regras.
        DB::statement('ALTER TABLE compras
            ADD CONSTRAINT compras_valor_total_positivo CHECK (valor_total >= 0),
            ADD CONSTRAINT compras_valor_desconto_positivo CHECK (valor_desconto >= 0),
            ADD CONSTRAINT compras_desconto_ate_total CHECK (valor_desconto <= valor_total)');
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
