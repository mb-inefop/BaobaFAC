<?php

namespace App\Repositories;

use App\Models\Empresa;

class EmpresaRepository 
{
    public function getEmpresa(int $id): Empresa 
    {
        return Empresa::findOrFail($id);
    }

    public function getEmpresaPrincipal(): Empresa
    {
        return Empresa::query()->orderBy('id')->firstOrFail();
    }

    public function create(array $data): Empresa
    {
        return Empresa::create($data);    
    }
    public function update(Empresa $empresa, array $data): Empresa 
    {
        $empresa->update($data);
        
        return $empresa->refresh();
    }

}