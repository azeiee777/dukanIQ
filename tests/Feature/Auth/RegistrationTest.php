<?php

namespace Tests\Feature\Auth;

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
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        // Registration is finished by the emailed code, so nobody is signed in yet.
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'email_verified_at' => null]);
        $response->assertRedirect(route('otp.verify', ['email' => 'test@example.com', 'purpose' => 'signup_verification']));
    }
}
