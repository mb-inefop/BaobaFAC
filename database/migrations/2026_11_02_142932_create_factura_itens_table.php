
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factura_itens', function (Blueprint $table) {
            $table->id();

            // Relação com a factura
            $table->foreignId('factura_id')
                ->constrained('facturas')
                ->restrictOnDelete();

            // Item original da venda
            $table->foreignId('venda_item_id')
                ->unique()
                ->constrained('venda_itens')
                ->restrictOnDelete();

            // Fotografia dos dados do produto
            $table->string('descricao');
            $table->string('codigo_produto')->nullable();

            // Dados financeiros do item
            $table->decimal('quantidade', 15, 3);
            $table->decimal('preco_unitario', 15, 2);
            $table->decimal('desconto', 15, 2)->default(0);

            $table->decimal('taxa_iva', 5, 2);
            $table->decimal('valor_iva', 15, 2);

            $table->decimal('subtotal', 15, 2);
            $table->decimal('total', 15, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factura_itens');
    }
};
