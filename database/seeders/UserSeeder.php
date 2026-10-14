<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;


class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if(!User::where('email','bartolomeunhongo@gmail.com')->exists())
        {
            User::create([
               'name'=>'Bartolomeu Nhongo',
               'email'=>'bartolomeunhongo@gmail.com', 
               'BI'=>'0092772LA010',
               'telefone'=>927727277,
               'pin_caixa'=>241250,
               'role'=>'Admin',
               'ultimo_login'=>now(),
               'estado'=>'Activo',
               'password'=>Hash::make('12345678')
               ]);
        }

        if(!User::where('email','Paula.Silva@gmail.com')->exists())
        {
            User::create([
               'name'=>'Paula Silva',
               'email'=>'Paula.Silva@gmail.com', 
               'BI'=>'0099872LA220',
               'telefone'=>927727277,
               'pin_caixa'=>55555,
               'role'=>'Gerente',
                'ultimo_login'=>now(),
               'estado'=>'Activo',
               'password'=>Hash::make('12345678')
               ]);
        }

          if(!User::where('email','Roberto@gmail.com')->exists())
        {
            User::create([
               'name'=>'Roberto Santos',
               'email'=>'Roberto@gmail.com', 
               'BI'=>'0098872HA222',
               'telefone'=>927727277,
               'ultimo_login'=>now(),
               'estado'=>'Activo',
               'password'=>Hash::make('12345678')
               ]);
        }
        
    }
}
