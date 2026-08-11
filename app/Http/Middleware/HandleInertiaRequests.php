<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Support\NotificationPresenter;
use App\Support\Privacy;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        // Spatie's permission resolver needs the roles relation, but the
        // browser only needs the small identity contract below. Keeping the
        // relation server-side avoids serializing role metadata, timestamps,
        // and account-security state into every Inertia response.
        $user?->loadMissing('roles');

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at?->toISOString(),
                ] : null,
            ],
            'school_name' => $user
                ? (Setting::get('school_name') ?? config('app.name'))
                : null,
            // Branding for the public/auth (guest) pages — the login screen,
            // registration and password flows show the school's own identity.
            // Only computed for guests; authenticated requests skip it.
            'public_school' => ! $user ? [
                'name' => Setting::get('school_name') ?? config('app.name'),
                'tagline' => Setting::get('school_tagline') ?? '',
                'logo_url' => Setting::assetUrls()['logo_path'],
                'primary_color' => Setting::get('primary_color') ?? '#3b82f6',
            ] : null,
            'can' => [
                'users.manage' => $user?->can('users.manage') ?? false,
                'classes.manage' => $user?->can('classes.manage') ?? false,
                'subjects.manage' => $user?->can('subjects.manage') ?? false,
                'students.manage' => $user?->can('students.manage') ?? false,
                'teachers.manage' => $user?->can('teachers.manage') ?? false,
                'guardians.manage' => $user?->can('guardians.manage') ?? false,
                'enrollments.manage' => $user?->can('enrollments.manage') ?? false,
                'academics.manage' => $user?->can('academics.manage') ?? false,
                'class-subjects.manage' => $user?->can('class-subjects.manage') ?? false,
                'theme.manage' => $user?->can('theme.manage') ?? false,
                'fee-plans.manage' => $user?->can('fee-plans.manage') ?? false,
                'invoices.manage' => $user?->can('invoices.manage') ?? false,
                'finance.view' => $user?->can('finance.view') ?? false,
                'payments.pay' => $user?->can('payments.pay') ?? false,
                'gateway.manage' => $user?->can('gateway.manage') ?? false,
                'releases.view' => $user?->can('releases.view') ?? false,
                'audit.view' => $user?->can('audit.view') ?? false,
                'privacy.manage' => $user?->can('privacy.manage') ?? false,
                'materials.manage' => $user?->can('materials.manage') ?? false,
                'materials.view' => $user?->can('materials.view') ?? false,
                'quizzes.manage' => $user?->can('quizzes.manage') ?? false,
                'quizzes.take' => $user?->can('quizzes.take') ?? false,
                'quizzes.grade' => $user?->can('quizzes.grade') ?? false,
                'attendance.manage' => $user?->can('attendance.manage') ?? false,
                'attendance.view' => $user?->can('attendance.view') ?? false,
                'grades.manage' => $user?->can('grades.manage') ?? false,
                'grades.view' => $user?->can('grades.view') ?? false,
                'reports.view' => $user?->can('reports.view') ?? false,
                'leads.manage' => $user?->can('leads.manage') ?? false,
                'announcements.manage' => $user?->can('announcements.manage') ?? false,
                'timetable.manage' => $user?->can('timetable.manage') ?? false,
                'timetable.view' => $user?->can('timetable.view') ?? false,
                'exams.manage' => $user?->can('exams.manage') ?? false,
                'exams.view' => $user?->can('exams.view') ?? false,
                'messages.manage' => $user?->can('messages.manage') ?? false,
                'messages.broadcast' => $user?->can('messages.broadcast') ?? false,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            // PDPL privacy state — whether the school is collecting national
            // IDs. Authenticated screens (student/guardian forms) use it to
            // hide the collection field when it is switched off.
            'privacy' => $user
                ? ['national_id_collection' => Privacy::nationalIdCollectionEnabled()]
                : null,
            // Bell payload — unread counts + the newest notifications, so the
            // badge is correct on first paint (the live poll refines it after).
            // Named 'bell' (not 'notifications') so it can never collide with
            // the Notifications/Index page prop of that name.
            'bell' => $user ? NotificationPresenter::snapshot($user) : null,
        ];
    }
}
