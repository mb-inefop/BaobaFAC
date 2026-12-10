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
          $bartolomeu =  User::create([
               'name'=>'Bartolomeu Nhongo',
               'email'=>'bartolomeunhongo@gmail.com', 
               'BI'=>'0092772LA010',
               'telefone'=>927727277,
               'ultimo_login'=>now(),
               'estado'=>'Activo',
               'password'=>Hash::make('12345678')
               ]);
             $bartolomeu->assignRole('admin');
        }
       if(!User::where('email','andersonCosta@gmail.com')->exists())
            {
            $anderson = User::create([
                   'name'=>'Anderson Costa',
                   'email'=>'andersonCosta@gmail.com', 
                   'BI'=>'0052772LA010',
                   'telefone'=>936427597,
                   'ultimo_login'=>now(),
                   'estado'=>'Activo',
                   'password'=>Hash::make('02345678')
                   ]);
                $anderson->assignRole('admin');
            }
        if(!User::where('email','Paula.Silva@gmail.com')->exists())
        {
         $paula = User::create([
               'name'=>'Paula Silva',
               'email'=>'Paula.Silva@gmail.com', 
               'BI'=>'0099872LA220',
               'telefone'=>927727277,
                'ultimo_login'=>now(),
               'estado'=>'Activo',
               'password'=>Hash::make('12345678')
               ]);
            $paula->assignRole('gerente');
        }

          if(!User::where('email','Roberto@gmail.com')->exists())
        {
          $roberto =   User::create([
               'name'=>'Roberto Santos',
               'email'=>'Roberto@gmail.com', 
               'BI'=>'0098872HA222',
               'telefone'=>927727277,
               'ultimo_login'=>now(),
               'estado'=>'Activo',
               'password'=>Hash::make('12345678')
               ]);

        $roberto->assignRole('caixa');
        }
        
    }
}
