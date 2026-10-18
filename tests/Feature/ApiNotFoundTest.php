<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiNotFoundTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_api_route_returns_a_generic_not_found_message(): void
    {
        $this->postJson('/api/v1/unidade-medida', [
            'nome' => 'Quilograma',
            'sigla' => 'kg',
        ])
            ->assertNotFound()
            ->assertExactJson([
                'status' => false,
                'message' => 'O recurso solicitado não foi encontrado.',
            ]);
    }
}
