<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_la_portada_redirige_a_disponibilidad(): void
    {
        $response = $this->get('/');

        $response->assertRedirectToRoute('disponibilidad');
    }
}
