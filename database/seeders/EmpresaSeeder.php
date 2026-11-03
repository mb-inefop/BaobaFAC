<?php

namespace Database\Seeders;

use App\Models\Empresa;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EmpresaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Empresa::create([
            'nome' => 'LordTech',
            'nif' => '5566778891',
            'endereco' => 'Talatona, Luanda',
            'email' => 'lordtech2@gmail.com',
            'telefone' => '932535353',
            'logo' => 'logo.png',
        ]);
    }
}
