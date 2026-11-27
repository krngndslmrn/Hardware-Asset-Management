<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivery_workflow_routes_are_not_available(): void
    {
        $this->get('/deliveries')->assertNotFound();
        $this->get('/deliveries/create')->assertNotFound();
        $this->get('/deliveries/1')->assertNotFound();
        $this->post('/deliveries')->assertNotFound();
    }
}
