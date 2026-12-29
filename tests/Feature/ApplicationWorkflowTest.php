<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\JobStatus;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_seeker_can_apply_to_an_open_job_and_duplicate_applications_are_prevented(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $job = Job::factory()->create(['employer_id' => $employer->id]);

        $this->actingAs($jobSeeker)
            ->post(route('jobs.apply', $job))
            ->assertRedirect()
            ->assertSessionHas('success');

        $application = Application::query()->sole();

        $this->assertSame(ApplicationStatus::PENDING, $application->status);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $employer->id,
            'action_url' => route('employer.applicants.show', $application),
        ]);

        $this->actingAs($jobSeeker)
            ->post(route('jobs.apply', $job))
            ->assertRedirect()
            ->assertSessionHas('error', 'You have already applied for this job.');

        $this->assertDatabaseCount('applications', 1);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_job_seekers_cannot_apply_to_closed_jobs(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $job = Job::factory()->create([
            'employer_id' => $employer->id,
            'status' => JobStatus::CLOSED,
        ]);

        $this->actingAs($jobSeeker)
            ->post(route('jobs.apply', $job))
            ->assertRedirect()
            ->assertSessionHas('error', 'This job is not open for applications.');

        $this->assertDatabaseCount('applications', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_employer_can_decide_a_pending_application_only_once(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $job = Job::factory()->create(['employer_id' => $employer->id]);
        $application = Application::factory()->create([
            'job_id' => $job->id,
            'job_seeker_id' => $jobSeeker->id,
        ]);

        $this->actingAs($employer)
            ->patch(route('employer.applicants.updateStatus', $application), [
                'status' => ApplicationStatus::ACCEPTED->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::ACCEPTED->value,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $jobSeeker->id,
            'action_url' => route('jobseeker.applications.show', $application),
        ]);

        $this->actingAs($employer)
            ->patch(route('employer.applicants.updateStatus', $application), [
                'status' => ApplicationStatus::REFUSED->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Only pending applications can be updated.');

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::ACCEPTED->value,
        ]);
        $this->assertDatabaseCount('notifications', 1);
    }
}
