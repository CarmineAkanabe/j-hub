<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicJobSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_job_search_filters_open_jobs_by_keyword(): void
    {
        $employer = User::factory()->employer()->create();
        Job::factory()->create([
            'employer_id' => $employer->id,
            'title' => 'Senior PostgreSQL Engineer',
        ]);
        Job::factory()->create([
            'employer_id' => $employer->id,
            'title' => 'Frontend Designer',
        ]);

        $this->get(route('jobs.index', ['search' => 'PostgreSQL']))
            ->assertOk()
            ->assertSeeText('Senior PostgreSQL Engineer')
            ->assertDontSeeText('Frontend Designer');
    }
}
