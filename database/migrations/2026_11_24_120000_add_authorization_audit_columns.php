<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auditoria', function (Blueprint $table) {
            $table->foreignId('operador_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('autorizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('venda_id')->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('motivo', 255)->nullable();

            $table->index(['venda_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::table('auditoria', function (Blueprint $table) {
            $table->dropIndex(['venda_id', 'item_id']);
            $table->dropConstrainedForeignId('operador_id');
            $table->dropConstrainedForeignId('autorizado_por');
            $table->dropColumn(['venda_id', 'item_id', 'motivo']);
        });
    }
};
