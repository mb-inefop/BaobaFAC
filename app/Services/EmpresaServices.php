<?php

namespace App\Services;

use App\Http\Requests\EmpresaRequest;
use App\Models\Empresa;
use App\Repositories\EmpresaRepository;

class EmpresaServices
{
    public function __construct(
       private EmpresaRepository $empresaRepository
    ){}

    public function create(array $EmpresaRequest){

    return $this->empresaRepository->create($EmpresaRequest);    
        
    }
    public function getEmpresa(int $id): Empresa{

    return $this->empresaRepository->getEmpresa($id);
    }

    public function update(int $id, array $empresaRequest){
        $empresa = $this->empresaRepository->getEmpresa($id);
        return $this->empresaRepository->update($empresa, $empresaRequest);
    }

}