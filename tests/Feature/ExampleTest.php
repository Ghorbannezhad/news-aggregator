<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    /**
     * Test that the API routes are properly configured.
     */
    public function test_api_routes_are_accessible(): void
    {
        // Test that API routes exist (even if they require authentication)
        $response = $this->withHeaders(['Accept' => 'application/json'])->get('/api/news');
        $response->assertStatus(401); // Should require authentication

        $response = $this->withHeaders(['Accept' => 'application/json'])->get('/api/news/categories/list');
        $response->assertStatus(401); // Should require authentication
    }

    /**
     * Test that the application has proper error handling.
     */
    public function test_application_handles_404_gracefully(): void
    {
        $response = $this->get('/nonexistent-route');
        $response->assertStatus(404);
    }
}
