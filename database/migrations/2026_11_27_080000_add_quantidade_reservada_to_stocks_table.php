<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->unsignedInteger('quantidade_reservada')->default(0)->after('quantidade');
        });

        DB::table('stocks')
            ->orderBy('id')
            ->get(['id', 'produto_id'])
            ->each(function (object $stock): void {
                $reserved = DB::table('venda_itens')
                    ->join('vendas', 'vendas.id', '=', 'venda_itens.venda_id')
                    ->where('vendas.estado', 'pendente')
                    ->where('venda_itens.produto_id', $stock->produto_id)
                    ->sum('venda_itens.quantidade');

                if ($reserved > 0) {
                    DB::table('stocks')
                        ->where('id', $stock->id)
                        ->update(['quantidade_reservada' => $reserved]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn('quantidade_reservada');
        });
    }
};
