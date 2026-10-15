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
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('descrição');
            $table->string('marca')->nullable();
            $table->string('codigo_produto')->unique();
            $table->string('codigo_barra')->nullable()->unique();
            $table->decimal('preço_compra', 15, 2);
            $table->decimal('preço_venda',15, 2);
            $table->foreignId('id_categoria')->constrained('categorias')->restrictOnDelete()->cascadeOnUpdate();
            $table->decimal('IVA', 5, 2)->default(14.00);
            $table->foreignId('id_unidade')->constrained('unidade_medidas')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('id_stock')->constrained('stocks')->restrictOnDelete()->cascadeOnUpdate();
            $table->decimal('min_stock', 12, 3)->default(0);
            $table->enum('estado', ['activo', 'inactivo'])->default('activo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};
