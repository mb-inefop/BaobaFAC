<?php

namespace Tests\Feature;

use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpresaPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_empresa_endereco_is_persisted_on_create_and_update(): void
    {
        $empresa = Empresa::create([
            'nome' => 'GetTech',
            'nif' => '2323467544',
            'endereco' => 'Luanda/Talatona',
        ]);

        $this->assertDatabaseHas('empresa', [
            'id' => $empresa->id,
            'endereco' => 'Luanda/Talatona',
        ]);

        $empresa->update(['endereco' => 'Luanda/Maianga']);

        $this->assertDatabaseHas('empresa', [
            'id' => $empresa->id,
            'endereco' => 'Luanda/Maianga',
        ]);
    }
}
