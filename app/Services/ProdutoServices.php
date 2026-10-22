<?php
namespace App\Services;

use App\Models\Produtos;
use App\Repositories\ProdutoRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ProdutoServices
{
    public function __construct(
        private ProdutoRepository $produtoRepository
    ){}

    public function getAll(): Collection
    {
        return $this->produtoRepository->getAll();
    }

    public function findOne(int $id): Produtos
    {
        return $this->produtoRepository->findOne($id);
    }

    public function create(array $produtoRequest): Produtos
    {
        return DB::transaction( function () use ($produtoRequest ){
        $codigoProduto = 'PROD-'.random_int(1000, 9999);
        $codigoBarra= random_int(10000000, 999999999);
        $produtoRequest['codigo_barra'] =  $codigoBarra;
        $produtoRequest['codigo_produto']= $codigoProduto;


       return $this->produtoRepository->create($produtoRequest);
        } 
        );
    }

    public function update(int $id, array $produtoRequest): Produtos
    {
        return DB::transaction(function () use ($id, $produtoRequest): Produtos {
            $produto = $this->produtoRepository->findOne($id);

            return $this->produtoRepository->update($produto, $produtoRequest);
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $produto = $this->produtoRepository->findOne($id);

            return $this->produtoRepository->delete($produto);
        });
    }
}