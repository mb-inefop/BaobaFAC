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
        Schema::create('clientes', function (Blueprint $table) {
    $table->id();
    $table->string('nome');
    $table->string('nif')->nullable()->unique();
    $table->string('telefone', 9)->nullable();
    $table->string('email')->nullable();
    $table->string('Localização')->nullable();
    $table->enum('tipo', ['particular', 'empresa'])->default('particular');
    $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
    $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
