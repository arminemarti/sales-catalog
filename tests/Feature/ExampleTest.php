<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_application_homepage_returns_successful_response(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }
}