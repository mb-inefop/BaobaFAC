<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venda_itens', function (Blueprint $table) {
            $table->string('descricao_produto')->nullable()->after('produto_id');
            $table->string('codigo_produto')->nullable()->after('descricao_produto');
        });

        DB::table('venda_itens')
            ->join('produtos', 'produtos.id', '=', 'venda_itens.produto_id')
            ->select(
                'venda_itens.id as venda_item_id',
                'produtos.nome as descricao_produto',
                'produtos.codigo_produto as codigo_produto'
            )
            ->orderBy('venda_itens.id')
            ->chunkById(500, function ($itens): void {
                foreach ($itens as $item) {
                    DB::table('venda_itens')
                        ->where('id', $item->venda_item_id)
                        ->update([
                            'descricao_produto' => $item->descricao_produto,
                            'codigo_produto' => $item->codigo_produto,
                        ]);
                }
            }, 'venda_itens.id', 'venda_item_id');
    }

    public function down(): void
    {
        Schema::table('venda_itens', function (Blueprint $table) {
            $table->dropColumn(['descricao_produto', 'codigo_produto']);
        });
    }
};
