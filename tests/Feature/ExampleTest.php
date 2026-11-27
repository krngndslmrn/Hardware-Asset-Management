<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_homepage_introduces_efcharisto_nexus(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Efcharisto Nexus')
            ->assertSee('About the system');
    }
}
