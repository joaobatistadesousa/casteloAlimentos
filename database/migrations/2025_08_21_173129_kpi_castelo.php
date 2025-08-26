<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id(); // chave primária

            $table->date('data')->nullable(); // Data
            $table->string('filial', 50)->nullable(); // Filial
            $table->string('pedido', 50)->nullable(); // Pedido
            $table->string('item', 100)->nullable(); // Item
            $table->integer('qt')->nullable(); // Quantidade
            $table->decimal('vltot', 12, 2)->nullable(); // Valor Total
            $table->string('nota', 50)->nullable(); // Nota
            $table->string('unidade_medida', 20)->nullable(); // Unidade de medida
            $table->string('tipo_frete', 20)->nullable(); // Tipo de frete
            $table->string('situacao_credito', 50)->nullable(); // Situação crédito
            $table->string('situacao_desconto_politica', 50)->nullable(); // Situação desconto política
            $table->string('agendado')->nullable();    // Agendado (sim/não)
            $table->string('liberado_fat')->nullable(); // Liberado para faturar (sim/não)
            $table->date('data_agendamento')->nullable(); // Data agendamento

            $table->timestamps(); // created_at / updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
