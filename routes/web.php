<?php

use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ClassSubjectController;
use App\Http\Controllers\CourseMaterialController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FeePlanController;
use App\Http\Controllers\GatewayController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\GuardianController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MoyasarWebhookController;
use App\Http\Controllers\MyTeachingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayTabsWebhookController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicContentController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\QuizAttemptController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuizReviewController;
use App\Http\Controllers\ReleaseController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentFeePlanController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

// Multi-page public site — the welcome landing plus the About / Programs /
// Contact pages it links to. All read the same theme + live data, and none
// of them require authentication.
Route::get('/', WelcomeController::class)->name('welcome');
Route::get('/about', [PublicPageController::class, 'about'])->name('about');
Route::get('/programs', [PublicPageController::class, 'programs'])->name('programs');
Route::get('/programs/{grade}', [PublicPageController::class, 'programShow'])->name('programs.show');
Route::get('/contact', [PublicPageController::class, 'contact'])->name('contact');
// SEO plumbing — crawler-facing XML sitemap and robots directives.
Route::get('/sitemap.xml', [PublicPageController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PublicPageController::class, 'robots'])->name('robots');
// Public lead form — throttled so bots can't flood the leads table.
Route::post('/leads', [LeadController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('leads.store');

// Role-aware dashboard: finance / class / attendance / grades / leads stats.
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Self-service TOTP two-factor authentication — the controller restricts
    // setup to the admin and accountant roles.
    Route::post('/profile/two-factor/enable', [TwoFactorController::class, 'enable'])->name('profile.two-factor.enable');
    Route::post('/profile/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('profile.two-factor.confirm');
    Route::delete('/profile/two-factor', [TwoFactorController::class, 'disable'])->name('profile.two-factor.disable');
    Route::post('/profile/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateCodes'])->name('profile.two-factor.recovery-codes');
});

/*
|--------------------------------------------------------------------------
| Management CRUD (Phase 2) — every route enforces a named permission.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'permission:users.manage'])->group(function () {
    Route::resource('users', UserController::class)->except('show');
});

Route::middleware(['auth', 'verified', 'permission:classes.manage'])->group(function () {
    Route::resource('classes', SchoolClassController::class)
        ->parameters(['classes' => 'school_class'])
        ->except('show');
});

Route::middleware(['auth', 'verified', 'permission:subjects.manage'])->group(function () {
    Route::resource('subjects', SubjectController::class)->except('show');
});

Route::middleware(['auth', 'verified', 'permission:students.manage'])->group(function () {
    Route::resource('students', StudentController::class)->except('show');
});

Route::middleware(['auth', 'verified', 'permission:teachers.manage'])->group(function () {
    Route::resource('teachers', TeacherController::class)->except('show');
});

Route::middleware(['auth', 'verified', 'permission:guardians.manage'])->group(function () {
    Route::resource('guardians', GuardianController::class)->except('show');
});

Route::middleware(['auth', 'verified', 'permission:enrollments.manage'])->group(function () {
    Route::resource('enrollments', EnrollmentController::class)->except('show');
});

/*
|--------------------------------------------------------------------------
| Academic setup (Phase 9) — years, semesters, class-subject assignments
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'permission:academics.manage'])->group(function () {
    Route::get('/academics', [AcademicYearController::class, 'index'])->name('academics.index');
    Route::post('/academics/years', [AcademicYearController::class, 'store'])->name('academics.years.store');
    Route::put('/academics/years/{academic_year}', [AcademicYearController::class, 'update'])->name('academics.years.update');
    Route::delete('/academics/years/{academic_year}', [AcademicYearController::class, 'destroy'])->name('academics.years.destroy');
    Route::post('/academics/semesters', [SemesterController::class, 'store'])->name('academics.semesters.store');
    Route::put('/academics/semesters/{semester}', [SemesterController::class, 'update'])->name('academics.semesters.update');
    Route::delete('/academics/semesters/{semester}', [SemesterController::class, 'destroy'])->name('academics.semesters.destroy');
});

Route::middleware(['auth', 'verified', 'permission:class-subjects.manage'])->group(function () {
    Route::get('/class-subjects', [ClassSubjectController::class, 'index'])->name('class-subjects.index');
    Route::post('/class-subjects', [ClassSubjectController::class, 'store'])->name('class-subjects.store');
    Route::delete('/class-subjects/{class_subject}', [ClassSubjectController::class, 'destroy'])->name('class-subjects.destroy');
});

Route::middleware(['auth', 'verified', 'permission:theme.manage'])->group(function () {
    Route::get('/theme', [ThemeController::class, 'edit'])->name('theme.edit');
    Route::put('/theme', [ThemeController::class, 'update'])->name('theme.update');
    // Public Content — every word on the public site, editable from here.
    Route::get('/public-content', [PublicContentController::class, 'edit'])->name('public-content.edit');
    Route::put('/public-content', [PublicContentController::class, 'update'])->name('public-content.update');
});

// Hidden release notes — admin only, reachable from the user dropdown.
Route::middleware(['auth', 'verified', 'permission:releases.view'])->group(function () {
    Route::get('/releases', [ReleaseController::class, 'index'])->name('releases.index');
});

// PDPL privacy settings — the national ID collection toggle + stored-ID count.
Route::middleware(['auth', 'verified', 'permission:privacy.manage'])->group(function () {
    Route::get('/privacy', [PrivacyController::class, 'edit'])->name('privacy.edit');
    Route::put('/privacy', [PrivacyController::class, 'update'])->name('privacy.update');
});

// Server-side audit trail — admin only, records every create/update/delete on
// grades, invoices and student records plus invoice-paid events.
Route::middleware(['auth', 'verified', 'permission:audit.view'])->group(function () {
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Same filters as the screen; what you see is what you download.
    Route::get('/audit-logs/export', [AuditLogController::class, 'export'])
        ->name('audit-logs.export');
});

/*
|--------------------------------------------------------------------------
| Course materials & quizzes (Phase 6)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'permission:materials.manage'])->group(function () {
    Route::get('/materials', [CourseMaterialController::class, 'index'])->name('materials.index');
    Route::get('/materials/create', [CourseMaterialController::class, 'create'])->name('materials.create');
    Route::post('/materials', [CourseMaterialController::class, 'store'])->name('materials.store');
    Route::get('/materials/{material}/edit', [CourseMaterialController::class, 'edit'])->name('materials.edit');
    Route::put('/materials/{material}', [CourseMaterialController::class, 'update'])->name('materials.update');
    Route::delete('/materials/{material}', [CourseMaterialController::class, 'destroy'])->name('materials.destroy');
});

// Download is open to teachers/admins (manage) and enrolled students (view).
Route::middleware(['auth', 'verified', 'permission:materials.view|materials.manage'])->group(function () {
    Route::get('/materials/library', [CourseMaterialController::class, 'library'])->name('materials.library');
    Route::get('/materials/{material}/download', [CourseMaterialController::class, 'download'])->name('materials.download');
});

Route::middleware(['auth', 'verified', 'permission:quizzes.manage'])->group(function () {
    Route::get('/quizzes', [QuizController::class, 'index'])->name('quizzes.index');
    Route::get('/quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
    Route::post('/quizzes', [QuizController::class, 'store'])->name('quizzes.store');
    Route::get('/quizzes/{quiz}/edit', [QuizController::class, 'edit'])->name('quizzes.edit');
    Route::put('/quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update');
    Route::delete('/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');
});

Route::middleware(['auth', 'verified', 'permission:quizzes.take'])->group(function () {
    Route::get('/quizzes/available', [QuizController::class, 'available'])->name('quizzes.available');
    Route::get('/quizzes/{quiz}/take', [QuizAttemptController::class, 'take'])->name('quizzes.take');
    Route::post('/quizzes/{quiz}/attempts/{attempt}/submit', [QuizAttemptController::class, 'submit'])->name('quizzes.submit');
    Route::get('/attempts/{attempt}', [QuizAttemptController::class, 'show'])->name('attempts.show');
});

Route::middleware(['auth', 'verified', 'permission:quizzes.grade'])->group(function () {
    Route::get('/quizzes/{quiz}/analytics', [QuizController::class, 'analytics'])->name('quizzes.analytics');
    Route::get('/quizzes/{quiz}/attempts', [QuizReviewController::class, 'attempts'])->name('quizzes.attempts');
    Route::get('/attempts/{attempt}/review', [QuizReviewController::class, 'review'])->name('attempts.review');
    Route::post('/attempts/{attempt}/grade', [QuizReviewController::class, 'grade'])->name('attempts.grade');
});

/*
|--------------------------------------------------------------------------
| Finance & Payments (Phase 5)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'permission:fee-plans.manage'])->group(function () {
    Route::resource('fee-plans', FeePlanController::class)->except('show');
    Route::resource('student-fee-plans', StudentFeePlanController::class)->only(['index', 'store', 'destroy']);
});

Route::middleware(['auth', 'verified', 'permission:gateway.manage'])->group(function () {
    Route::get('/gateway', [GatewayController::class, 'edit'])->name('gateway.edit');
    Route::put('/gateway', [GatewayController::class, 'update'])->name('gateway.update');
    Route::delete('/gateway/keys', [GatewayController::class, 'clearKeys'])->name('gateway.clear-keys');
    Route::post('/gateway/test', [GatewayController::class, 'testConnection'])->name('gateway.test');
    Route::post('/gateway/credentials', [GatewayController::class, 'storeCredential'])->name('gateway.credentials.store');
    Route::post('/gateway/credentials/{credential}/activate', [GatewayController::class, 'activateCredential'])->name('gateway.credentials.activate');
    Route::delete('/gateway/credentials/{credential}', [GatewayController::class, 'destroyCredential'])->name('gateway.credentials.destroy');
});

// Admin invoice actions — declared BEFORE the read-only ledger routes so the
// literal /invoices/create segment is matched here, never captured by the
// /invoices/{invoice} show route. Editing never touches status: it is
// lifecycle-managed by payments / mark-paid only.
Route::middleware(['auth', 'verified', 'permission:invoices.manage'])->group(function () {
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
    Route::post('/invoices/{invoice}/mark-paid', [InvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
});

// Read-only ledger for Accountant + Admin.
Route::middleware(['auth', 'verified', 'permission:finance.view'])->group(function () {
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/export', [InvoiceController::class, 'export'])->name('invoices.export');
});

// Single-invoice document — accountants/admins open any invoice; students and
// parents open their own (ownership enforced in the controller). The PDF
// route has one more segment than {invoice}, so it can never collide.
Route::middleware(['auth', 'verified', 'permission:finance.view|payments.pay'])->group(function () {
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
});

// Student / Parent self-service payments (ownership enforced in controller).
Route::middleware(['auth', 'verified', 'permission:payments.pay'])->group(function () {
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/{invoice}/pay', [PaymentController::class, 'pay'])->name('payments.pay');
    Route::post('/payments/{invoice}/stripe-checkout', [PaymentController::class, 'stripeCheckout'])->name('payments.stripe-checkout');
});

// A signed, shareable payment link for a pending invoice (7-day expiry) —
// owners (students/parents) and finance staff (admin/accountant) can
// generate one; the controller enforces ownership vs finance access.
Route::middleware(['auth', 'verified', 'permission:payments.pay|invoices.manage|finance.view'])->group(function () {
    Route::post('/payments/{invoice}/checkout-link', [PaymentController::class, 'checkoutLink'])
        ->name('payments.checkout-link');
});

// Public payment links — the signed URL is the authorization, scoped to one
// invoice, so a guest (parent on a phone) can pay without an account.
Route::get('/payments/checkout/{invoice}', [PaymentController::class, 'checkout'])
    ->name('payments.checkout');
Route::post('/payments/checkout/{invoice}', [PaymentController::class, 'checkoutPay'])
    ->name('payments.checkout-pay');
Route::post('/payments/checkout/{invoice}/stripe', [PaymentController::class, 'checkoutStripe'])
    ->name('payments.checkout-stripe');

// Gateways return the payer here. Stripe redirects via GET; PayTabs POSTs
// the browser back (form-encoded) — both settle through the same server-side
// confirm(). Public and CSRF-exempt (bootstrap/app.php) because a signed-
// link payer has no session and PayTabs' return carries no token; security
// rests on the gateway's own server-side verification, not CSRF or auth.
Route::match(['get', 'post'], '/payments/{invoice}/success', [PaymentController::class, 'success'])
    ->name('payments.success');

// PayTabs IPN — server-to-server, deliberately outside auth: no session and
// no CSRF token. A notification is trusted only when its raw-body HMAC
// signature (server key) verifies, and it can only ever settle the invoice
// it was created for.
Route::post('/payments/paytabs/webhook', PayTabsWebhookController::class)
    ->name('payments.paytabs-webhook');

// Moyasar webhook — same story, server-to-server and outside auth. Moyasar
// echoes the webhook shared secret inside the payload (secret_token); the
// endpoint verifies it constant-time and only settles the exact invoice the
// payment names.
Route::post('/payments/moyasar/webhook', MoyasarWebhookController::class)
    ->name('payments.moyasar-webhook');

require __DIR__.'/auth.php';

// Teacher hub — every class + subject they teach, with quick links.
Route::middleware(['auth', 'verified', 'permission:attendance.manage|grades.manage|materials.manage|quizzes.manage'])->group(function () {
    Route::get('/my-teaching', [MyTeachingController::class, 'index'])->name('teaching.index');
});

/*
|--------------------------------------------------------------------------
| Attendance & grades (Phase 7)
|--------------------------------------------------------------------------
*/
// Teacher marks daily attendance for the classes they teach.
Route::middleware(['auth', 'verified', 'permission:attendance.manage'])->group(function () {
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
});

// Student / parent view of their own attendance records.
Route::middleware(['auth', 'verified', 'permission:attendance.view'])->group(function () {
    Route::get('/attendance/my', [AttendanceController::class, 'my'])->name('attendance.my');
});

// Teacher enters grades for the class+subject+semester they teach.
Route::middleware(['auth', 'verified', 'permission:grades.manage'])->group(function () {
    Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
    Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
    Route::delete('/grades/{grade}', [GradeController::class, 'destroy'])->name('grades.destroy');
});

// Report cards: students/parents see their own; teachers/admins may open any.
// The PDF routes are declared before the {student} catch-all so the literal
// /grades/report/pdf segment is never bound to a student id.
Route::middleware(['auth', 'verified', 'permission:grades.view|grades.manage'])->group(function () {
    Route::get('/grades/report', [GradeController::class, 'report'])->name('grades.report');
    Route::get('/grades/report/pdf', [GradeController::class, 'reportPdf'])->name('grades.report-pdf');
    Route::get('/grades/report/{student}', [GradeController::class, 'report'])->name('grades.report-student');
    Route::get('/grades/report/{student}/pdf', [GradeController::class, 'reportPdf'])->name('grades.report-pdf-student');
});

// Export center — Accountant + Admin.
Route::middleware(['auth', 'verified', 'permission:reports.view'])->group(function () {
    Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
    Route::get('/exports/attendance.csv', [ExportController::class, 'attendanceCsv'])->name('exports.attendance-csv');
    Route::get('/exports/attendance.pdf', [ExportController::class, 'attendancePdf'])->name('exports.attendance-pdf');
    Route::get('/exports/grades.csv', [ExportController::class, 'gradesCsv'])->name('exports.grades-csv');
    Route::get('/exports/grades.pdf', [ExportController::class, 'gradesPdf'])->name('exports.grades-pdf');
});

/*
|--------------------------------------------------------------------------
| Leads, announcements & timetable (Phase 8)
|--------------------------------------------------------------------------
*/
// Admin pipeline for enrollment leads captured on the welcome page.
Route::middleware(['auth', 'verified', 'permission:leads.manage'])->group(function () {
    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
});

// Announcements — admin writes; everyone reads the latest on the dashboard.
Route::middleware(['auth', 'verified', 'permission:announcements.manage'])->group(function () {
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
});

// Timetable — admin builds the weekly grid per class + semester.
Route::middleware(['auth', 'verified', 'permission:timetable.manage'])->group(function () {
    Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');
    Route::post('/timetable', [TimetableController::class, 'store'])->name('timetable.store');
    Route::delete('/timetable/{entry}', [TimetableController::class, 'destroy'])->name('timetable.destroy');
});

// My weekly grid — teachers see their own classes, students/parents theirs.
Route::middleware(['auth', 'verified', 'permission:timetable.view'])->group(function () {
    Route::get('/timetable/my', [TimetableController::class, 'my'])->name('timetable.my');
});

// Exams calendar — admins schedule for every class, teachers their own.
Route::middleware(['auth', 'verified', 'permission:exams.manage'])->group(function () {
    Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
    Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
    // Declared before the {exam} routes so the literal /exams/export segment
    // is never bound to an exam id.
    Route::get('/exams/export', [ExamController::class, 'export'])->name('exams.export');
    Route::post('/exams/{exam}/status', [ExamController::class, 'status'])->name('exams.status');
    Route::get('/exams/{exam}/results', [ExamController::class, 'results'])->name('exams.results');
    Route::post('/exams/{exam}/results', [ExamController::class, 'storeResults'])->name('exams.results.store');
    Route::delete('/exam-results/{result}', [ExamController::class, 'destroyResult'])->name('exam-results.destroy');
    Route::delete('/exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
});

// My exams — teachers see their classes, students/parents their enrolled class.
Route::middleware(['auth', 'verified', 'permission:exams.view'])->group(function () {
    Route::get('/exams/my', [ExamController::class, 'my'])->name('exams.my');
    // One-click opt-out for exam reminder emails (per student, ownership enforced).
    Route::post('/exams/reminders/{student}/toggle', [ExamController::class, 'toggleReminders'])->name('exams.reminders.toggle');
});

/*
|--------------------------------------------------------------------------
| Notifications & staff messaging
|--------------------------------------------------------------------------
*/
// The bell and the Notifications page are open to every authenticated user;
// the poll is what keeps the badge live without page reloads.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
});

// Staff messaging — students and parents are excluded by the permission, and
// every store/show call re-checks the participant and staff rules server-side.
Route::middleware(['auth', 'verified', 'permission:messages.manage'])->group(function () {
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::get('/messages/threads', [MessageController::class, 'threads'])->name('messages.threads');
    // Staff channels — declared before the {conversation} catch-all so the
    // literal 'channels' segment is never bound to a conversation id.
    Route::get('/messages/channels', [MessageController::class, 'channels'])->name('messages.channels');
    Route::get('/messages/channels/{channel}', [MessageController::class, 'channelShow'])->name('messages.channel-show');
    Route::post('/messages/channels/{channel}/read', [MessageController::class, 'markChannelRead'])->name('messages.channel-read');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}/read', [MessageController::class, 'markRead'])->name('messages.read');
});

// Admin-only broadcast to every staff member.
Route::middleware(['auth', 'verified', 'permission:messages.broadcast'])->group(function () {
    Route::post('/messages/broadcast', [MessageController::class, 'broadcast'])->name('messages.broadcast');
});
