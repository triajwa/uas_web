<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_via_api(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test Customer',
            'email' => 'newcustomer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'company_name' => 'PT Logistik',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['message', 'user', 'token']);

        $this->assertDatabaseHas('users', [
            'email' => 'newcustomer@example.com',
            'role' => 'customer',
        ]);
    }

    public function test_valid_and_invalid_login(): void
    {
        User::factory()->create([
            'email' => 'ops@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->postJson('/api/login', [
            'email' => 'ops@example.com',
            'password' => 'wrongpass',
        ])->assertStatus(401);

        $this->postJson('/api/login', [
            'email' => 'ops@example.com',
            'password' => 'secret123',
        ])->assertStatus(200)->assertJsonStructure(['token', 'user']);
    }

    public function test_unauthenticated_access_is_rejected(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
        $this->getJson('/api/shipments')->assertStatus(401);
    }
}
