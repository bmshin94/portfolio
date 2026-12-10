<?php

namespace Tests\Feature;

use Tests\TestCase;

class SmokeTest extends TestCase
{
    public function test_health_endpoint_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_app_uses_no_database_backed_drivers(): void
    {
        $this->assertSame('ko', config('app.locale'));
        $this->assertNotSame('database', config('session.driver'));
        $this->assertNotSame('database', config('cache.default'));
    }
}
