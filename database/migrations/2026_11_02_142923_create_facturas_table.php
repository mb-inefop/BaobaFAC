
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facturas', function (Blueprint $table) {
            $table->id();

            // Relação com a venda
            $table->foreignId('venda_id')
                ->unique()
                ->constrained('vendas')
                ->restrictOnDelete();

            // Identificação da factura
            $table->string('codigo_factura')->unique();
            $table->timestamp('data_emissao');

            // Dados históricos da empresa emitente
            $table->string('empresa_nome');
            $table->string('empresa_nif', 30);
            $table->string('empresa_endereco');
            $table->string('empresa_email')->nullable();
            $table->string('empresa_telefone', 30)->nullable();

            // Dados históricos do cliente
            $table->foreignId('cliente_id')
                ->nullable()
                ->constrained('clientes')
                ->nullOnDelete();

            $table->string('cliente_nome')->nullable();
            $table->string('cliente_nif', 30)->nullable();
            $table->string('cliente_endereco')->nullable();

            // Totais financeiros
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('desconto_total', 15, 2)->default(0);
            $table->decimal('total_iva', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);

            // Estado da factura
            $table->string('estado', 20)->default('emitida');

            $table->timestamps();

            $table->index(['estado', 'data_emissao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('facturas');
    }
};
