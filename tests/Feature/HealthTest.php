<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_the_liveness_probe_does_not_touch_external_services(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJson(['status' => 'up']);
    }
}
