<?php

namespace App\Http\Controllers\JobSeeker;

use App\Enums\ApplicationStatus;
use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Job;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Application::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $applications = $user->applications()->with('job.employer')->latest()->paginate(10);

        return view('jobseeker.applications.index', compact('applications'));
    }

    public function show(Application $application)
    {
        $application->load('job.employer');

        Gate::authorize('view', $application);

        return view('jobseeker.applications.show', compact('application'));
    }

    public function store(Request $request, Job $job)
    {
        Gate::authorize('create', [Application::class, $job]);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        if ($job->status !== JobStatus::OPEN) {
            return back()->with('error', 'This job is not open for applications.');
        }

        $application = DB::transaction(function () use ($user, $job) {
            $application = $user->applications()->firstOrCreate(
                ['job_id' => $job->id],
                [
                    'status' => ApplicationStatus::PENDING,
                    'date' => now()->toDateString(),
                ],
            );

            if (! $application->wasRecentlyCreated) {
                return null;
            }

            $employer = $job->employer;
            if ($employer) {
                $employer->notifications()->create([
                    'message' => "New application received from {$user->name} for {$job->title}.",
                    'action_url' => route('employer.applicants.show', $application),
                    'date' => now()->toDateString(),
                ]);
            }

            return $application;
        });

        if (! $application) {
            return back()->with('error', 'You have already applied for this job.');
        }

        return back()->with('success', 'Your application has been submitted successfully.');
    }
}
