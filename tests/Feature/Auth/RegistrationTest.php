<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password12',
            'password_confirmation' => 'password12',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_requires_a_password_of_at_least_ten_characters(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'short@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('password');
    }

    public function test_registration_rejects_duplicate_email_regardless_of_case(): void
    {
        User::factory()->create([
            'email' => 'owner@example.com',
        ]);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Other User',
            'email' => 'Owner@Example.com',
            'password' => 'password12',
            'password_confirmation' => 'password12',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }
}
