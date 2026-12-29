<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_seekers_can_register_an_account(): void
    {
        $this->post(route('register.jobseeker.store'), [
            'name' => 'Jamie Seeker',
            'email' => 'jamie@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect('/jobseeker/dashboard');

        $this->assertDatabaseHas('users', [
            'name' => 'Jamie Seeker',
            'email' => 'jamie@example.test',
            'role' => UserRole::JOBSEEKER->value,
        ]);
        $this->assertAuthenticated();
    }

    public function test_users_are_redirected_to_their_role_dashboard_after_login(): void
    {
        $jobSeeker = User::factory()->jobSeeker()->create([
            'email' => 'jamie@example.test',
            'password' => 'password123',
        ]);

        $this->post(route('login.store'), [
            'email' => 'jamie@example.test',
            'password' => 'password123',
        ])
            ->assertRedirect('/jobseeker/dashboard');

        $this->assertAuthenticatedAs($jobSeeker);
    }
}
