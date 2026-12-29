<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_seeker_can_create_update_and_delete_their_comment(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $job = Job::factory()->create(['employer_id' => $employer->id]);

        $this->actingAs($jobSeeker)
            ->post(route('comments.store', $job), ['content' => 'First comment'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $comment = Comment::query()->sole();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $employer->id,
            'action_url' => route('jobs.show', $job).'#comment-'.$comment->id,
        ]);

        $this->actingAs($jobSeeker)
            ->patch(route('jobseeker.comments.update', $comment), ['content' => 'Updated comment'])
            ->assertRedirect(route('jobseeker.comments.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Updated comment',
        ]);

        $this->actingAs($jobSeeker)
            ->delete(route('jobseeker.comments.destroy', $comment))
            ->assertRedirect(route('jobseeker.comments.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
        $this->assertDatabaseCount('notifications', 3);
    }
}
