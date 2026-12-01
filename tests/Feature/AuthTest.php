<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_returns_token_that_grants_access(): void
    {
        $token = $this->postJson('/api/login', [
            'email' => 'manager@example.com',
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', 'manager@example.com');
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $this->postJson('/api/login', [
            'email' => 'manager@example.com',
            'password' => 'wrong',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_unauthenticated_api_request_returns_json_401_without_accept_header(): void
    {
        $this->get('/api/cars/available')
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }
}
