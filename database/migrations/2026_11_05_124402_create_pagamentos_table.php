
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venda_id')->constrained('vendas')->restrictOnDelete();
            $table->foreignId('metodo_pagamento_id')
                ->constrained('metodos_pagamento')
                ->restrictOnDelete();
            $table->string('codigo_pagamento', 30)->unique();
            $table->decimal('valor', 15, 2);
            $table->string('referencia', 150)->nullable();
            $table->enum('estado', ['pendente', 'confirmado', 'cancelado'])->default('pendente');
            $table->text('observacoes')->nullable();
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->foreignId('confirmado_por')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('confirmado_em')->nullable();
            $table->timestamps();
            $table->index(['venda_id', 'estado']);
            $table->index(['metodo_pagamento_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos');
    }
};
