<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizTest extends TestCase
{
    use RefreshDatabase;

    private function seedAll(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private ?AcademicYear $cachedYear = null;

    private function year(): AcademicYear
    {
        return $this->cachedYear ??= AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);
    }

    private ?Semester $cachedSemester = null;

    private function semester(): Semester
    {
        return $this->cachedSemester ??= Semester::create([
            'academic_year_id' => $this->year()->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);
    }

    private function schoolClass(string $name = 'Grade 5A'): SchoolClass
    {
        return SchoolClass::create(['academic_year_id' => $this->year()->id, 'name' => $name, 'grade_level' => 'Grade 5', 'capacity' => 30]);
    }

    private function subject(): Subject
    {
        return Subject::create(['code' => 'SCI', 'name' => 'Science']);
    }

    /**
     * @return array{user: User, teacher: Teacher}
     */
    private function teacher(SchoolClass $class, Subject $subject): array
    {
        $user = User::factory()->create();
        $user->assignRole('teacher');

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'employee_number' => 'T-'.rand(1000, 9999),
            'first_name' => 'Teach',
            'last_name' => 'Er',
        ]);

        ClassSubject::create([
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
        ]);

        return ['user' => $user, 'teacher' => $teacher];
    }

    private function enrolledStudent(SchoolClass $class, Semester $semester): Student
    {
        $user = User::factory()->create();
        $user->assignRole('student');

        $student = Student::create([
            'user_id' => $user->id,
            'student_number' => 'S-QUIZ-'.rand(1000, 9999),
            'first_name' => 'Stu',
            'last_name' => 'Dent',
            'status' => 'active',
        ]);

        Enrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'semester_id' => $semester->id,
            'status' => 'active',
        ]);

        return $student;
    }

    /**
     * Build a quiz directly with questions/options for the given types.
     *
     * @param  array<int, string>  $types
     */
    private function makeQuiz(SchoolClass $class, Subject $subject, array $types = ['mcq', 'true_false'], string $status = 'published', ?int $teacherId = null): Quiz
    {
        $quiz = Quiz::create([
            'title' => 'Photosynthesis quiz',
            'description' => 'Chapter 3',
            'subject_id' => $subject->id,
            'school_class_id' => $class->id,
            'semester_id' => $this->semester()->id,
            'duration_minutes' => 10,
            'status' => $status,
            'teacher_id' => $teacherId,
        ]);

        foreach ($types as $index => $type) {
            $question = QuizQuestion::create([
                'quiz_id' => $quiz->id,
                'question_type' => $type,
                'question_text' => "Question {$index}",
                'points' => 2,
                'sort_order' => $index,
            ]);

            if ($type === QuizQuestion::TYPE_SHORT_ANSWER) {
                continue;
            }

            if ($type === QuizQuestion::TYPE_TRUE_FALSE) {
                QuizOption::create(['quiz_question_id' => $question->id, 'option_text' => 'True', 'is_correct' => true, 'sort_order' => 0]);
                QuizOption::create(['quiz_question_id' => $question->id, 'option_text' => 'False', 'is_correct' => false, 'sort_order' => 1]);
            } else {
                QuizOption::create(['quiz_question_id' => $question->id, 'option_text' => 'Correct A', 'is_correct' => true, 'sort_order' => 0]);
                QuizOption::create(['quiz_question_id' => $question->id, 'option_text' => 'Wrong B', 'is_correct' => false, 'sort_order' => 1]);
            }
        }

        return $quiz;
    }

    private function correctOptionIds(Quiz $quiz): array
    {
        return $quiz->questions()
            ->where('question_type', '!=', QuizQuestion::TYPE_SHORT_ANSWER)
            ->with('options')
            ->get()
            ->mapWithKeys(fn ($q) => [$q->id => $q->options->firstWhere('is_correct', true)->id])
            ->all();
    }

    // ---------- teacher builds a quiz ----------

    public function test_teacher_creates_quiz_with_questions(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $teacher = $this->teacher($class, $subject);
        $semester = $this->semester();

        $this->actingAs($teacher['user'])
            ->post(route('quizzes.store'), [
                'title' => 'Cells quiz',
                'school_class_id' => $class->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'duration_minutes' => 15,
                'status' => 'draft',
                'questions' => [
                    ['question_type' => 'mcq', 'question_text' => 'What is a cell?', 'points' => 2, 'options' => [
                        ['option_text' => 'A unit of life', 'is_correct' => true],
                        ['option_text' => 'A planet', 'is_correct' => false],
                    ]],
                    ['question_type' => 'true_false', 'question_text' => 'Cells are living.', 'points' => 1, 'options' => [
                        ['option_text' => 'True', 'is_correct' => true],
                        ['option_text' => 'False', 'is_correct' => false],
                    ]],
                    ['question_type' => 'short_answer', 'question_text' => 'Name one organelle.', 'points' => 3],
                ],
            ])
            ->assertRedirect(route('quizzes.index'));

        $quiz = Quiz::where('title', 'Cells quiz')->firstOrFail();
        $this->assertSame('draft', $quiz->status);
        $this->assertSame(3, $quiz->questions()->count());
        $this->assertSame(4, QuizOption::count());
    }

    public function test_teacher_cannot_create_quiz_for_another_teachers_class(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $teacher = $this->teacher($class, $subject);
        $otherClass = $this->schoolClass('Grade 6A');

        $this->actingAs($teacher['user'])
            ->post(route('quizzes.store'), [
                'title' => 'Sneaky quiz',
                'school_class_id' => $otherClass->id,
                'subject_id' => $subject->id,
                'status' => 'draft',
                'questions' => [
                    ['question_type' => 'short_answer', 'question_text' => 'X?', 'points' => 1],
                ],
            ])
            ->assertForbidden();
    }

    // ---------- student takes a quiz ----------

    public function test_student_cannot_take_a_draft_quiz(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq'], 'draft', $teacher['teacher']->id);
        $student = $this->enrolledStudent($class, $semester);

        $this->actingAs($student->user)
            ->get(route('quizzes.take', $quiz->id))
            ->assertForbidden();
    }

    public function test_auto_graded_quiz_scores_immediately_on_submit(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq', 'true_false'], 'published', $teacher['teacher']->id);
        $student = $this->enrolledStudent($class, $semester);

        $correct = $this->correctOptionIds($quiz);
        $questions = $quiz->questions()->get();

        $this->actingAs($student->user)
            ->post(route('quizzes.submit', ['quiz' => $quiz->id, 'attempt' => $this->startAttempt($quiz, $student)]), [
                'answers' => [
                    ['question_id' => $questions[0]->id, 'option_id' => $correct[$questions[0]->id]],
                    ['question_id' => $questions[1]->id, 'option_id' => $correct[$questions[1]->id]],
                ],
            ])
            ->assertRedirect();

        $attempt = QuizAttempt::where('user_id', $student->user_id)->firstOrFail();

        $this->assertSame(QuizAttempt::STATUS_GRADED, $attempt->status);
        $this->assertSame('4.00', $attempt->score);
        $this->assertSame(2, $attempt->answers()->count());
    }

    public function test_short_answer_waits_for_teacher_grade(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq', 'short_answer'], 'published', $teacher['teacher']->id);
        $student = $this->enrolledStudent($class, $semester);

        $questions = $quiz->questions()->get();
        $correct = $this->correctOptionIds($quiz);
        $attempt = $this->startAttempt($quiz, $student);

        $this->actingAs($student->user)
            ->post(route('quizzes.submit', ['quiz' => $quiz->id, 'attempt' => $attempt]), [
                'answers' => [
                    ['question_id' => $questions[0]->id, 'option_id' => $correct[$questions[0]->id]],
                    ['question_id' => $questions[1]->id, 'answer_text' => 'The nucleus'],
                ],
            ])
            ->assertRedirect();

        $attempt = $attempt->fresh();

        $this->assertSame(QuizAttempt::STATUS_SUBMITTED, $attempt->status);
        $this->assertNull($attempt->score);

        // Teacher grades the short answer (capped at the question's 2 points).
        $this->actingAs($teacher['user'])
            ->post(route('attempts.grade', $attempt->id), [
                'grades' => [$questions[1]->id => ['points' => 3]],
            ])
            ->assertRedirect();

        $attempt = $attempt->fresh();

        $this->assertSame(QuizAttempt::STATUS_GRADED, $attempt->status);
        $this->assertSame('4.00', $attempt->score);
    }

    public function test_student_cannot_submit_another_students_attempt(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq'], 'published', $teacher['teacher']->id);

        $owner = $this->enrolledStudent($class, $semester);
        $attacker = $this->enrolledStudent($class, $semester);
        $attempt = $this->startAttempt($quiz, $owner);

        $this->actingAs($attacker->user)
            ->post(route('quizzes.submit', ['quiz' => $quiz->id, 'attempt' => $attempt]), ['answers' => []])
            ->assertForbidden();
    }

    public function test_student_cannot_take_quiz_for_unenrolled_class(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $otherClass = $this->schoolClass('Grade 6A');
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq'], 'published', $teacher['teacher']->id);
        $stranger = $this->enrolledStudent($otherClass, $semester);

        $this->actingAs($stranger->user)
            ->get(route('quizzes.take', $quiz->id))
            ->assertForbidden();
    }

    public function test_teacher_cannot_grade_another_teachers_quiz(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $otherClass = $this->schoolClass('Grade 6A');
        $subject = $this->subject();
        $semester = $this->semester();
        $owner = $this->teacher($class, $subject);
        $intruder = $this->teacher($otherClass, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['short_answer'], 'published', $owner['teacher']->id);
        $student = $this->enrolledStudent($class, $semester);
        $attempt = $this->startAttempt($quiz, $student);

        $this->actingAs($student->user)
            ->post(route('quizzes.submit', ['quiz' => $quiz->id, 'attempt' => $attempt]), [
                'answers' => [['question_id' => $quiz->questions()->first()->id, 'answer_text' => 'Mitochondria']],
            ]);

        $this->actingAs($intruder['user'])
            ->post(route('attempts.grade', $attempt->fresh()->id), [
                'grades' => [$quiz->questions()->first()->id => ['points' => 2]],
            ])
            ->assertForbidden();
    }

    public function test_student_cannot_submit_after_the_time_limit(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq'], 'published', $teacher['teacher']->id);
        $student = $this->enrolledStudent($class, $semester);

        // Started 20 minutes ago — the quiz allows 10.
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->user_id,
            'student_id' => $student->id,
            'started_at' => now()->subMinutes(20),
            'status' => QuizAttempt::STATUS_IN_PROGRESS,
        ]);

        $this->actingAs($student->user)
            ->post(route('quizzes.submit', ['quiz' => $quiz->id, 'attempt' => $attempt->id]), ['answers' => []])
            ->assertStatus(422);

        $this->assertSame(QuizAttempt::STATUS_IN_PROGRESS, $attempt->fresh()->status);
    }

    public function test_quiz_with_submitted_attempts_blocks_question_changes_but_allows_meta_edits(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq', 'short_answer'], 'published', $teacher['teacher']->id);
        $student = $this->enrolledStudent($class, $semester);

        $questions = $quiz->questions()->get();
        $correct = $this->correctOptionIds($quiz);
        $attempt = $this->startAttempt($quiz, $student);

        $this->actingAs($student->user)
            ->post(route('quizzes.submit', ['quiz' => $quiz->id, 'attempt' => $attempt->id]), [
                'answers' => [
                    ['question_id' => $questions[0]->id, 'option_id' => $correct[$questions[0]->id]],
                    ['question_id' => $questions[1]->id, 'answer_text' => 'The nucleus'],
                ],
            ]);

        $payload = [
            'title' => 'Renamed quiz',
            'description' => 'Chapter 3',
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'semester_id' => $this->semester()->id,
            'duration_minutes' => 10,
            'status' => 'published',
            'questions' => [
                ['question_type' => 'mcq', 'question_text' => 'Question 0', 'points' => 2, 'options' => [
                    ['option_text' => 'Correct A', 'is_correct' => true],
                    ['option_text' => 'Wrong B', 'is_correct' => false],
                ]],
                ['question_type' => 'short_answer', 'question_text' => 'Question 1', 'points' => 2],
            ],
        ];

        // Same questions, different title → allowed, answers survive.
        $this->actingAs($teacher['user'])
            ->put(route('quizzes.update', $quiz->id), $payload)
            ->assertRedirect(route('quizzes.index'));

        $this->assertSame('Renamed quiz', $quiz->fresh()->title);
        $this->assertSame(2, $attempt->fresh()->answers()->count(), 'answers must survive a meta-only edit');

        // Changing a question → rejected while submitted attempts exist.
        $payload['questions'][1]['question_text'] = 'Changed text';

        $this->actingAs($teacher['user'])
            ->put(route('quizzes.update', $quiz->id), $payload)
            ->assertStatus(422);

        $this->assertSame(2, $attempt->fresh()->answers()->count());
    }

    public function test_teacher_cannot_edit_another_teachers_quiz(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $otherClass = $this->schoolClass('Grade 6A');
        $subject = $this->subject();
        $owner = $this->teacher($class, $subject);
        $intruder = $this->teacher($otherClass, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq'], 'published', $owner['teacher']->id);

        $this->actingAs($intruder['user'])
            ->get(route('quizzes.edit', $quiz->id))
            ->assertForbidden();
    }

    public function test_draft_quiz_is_hidden_from_students(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $this->makeQuiz($class, $subject, ['mcq'], 'published', $teacher['teacher']->id);
        $draft = $this->makeQuiz($class, $subject, ['mcq'], 'draft', $teacher['teacher']->id);
        $student = $this->enrolledStudent($class, $semester);

        $response = $this->actingAs($student->user)->get(route('quizzes.available'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Quizzes/StudentIndex')
            ->where('quizzes.total', 1));

        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame(1, Quiz::count() - Quiz::where('status', 'draft')->count(), 'draft quiz must exist but stay hidden');
    }

    // ---------- attempt limits, score policy & analytics ----------

    public function test_store_accepts_attempt_limits_and_score_policy(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $teacher = $this->teacher($class, $subject);
        $semester = $this->semester();

        $this->actingAs($teacher['user'])
            ->post(route('quizzes.store'), [
                'title' => 'Limited quiz',
                'school_class_id' => $class->id,
                'subject_id' => $subject->id,
                'semester_id' => $semester->id,
                'max_attempts' => 2,
                'score_policy' => 'best',
                'status' => 'draft',
                'questions' => [
                    ['question_type' => 'short_answer', 'question_text' => 'X?', 'points' => 1],
                ],
            ])
            ->assertRedirect(route('quizzes.index'));

        $quiz = Quiz::where('title', 'Limited quiz')->firstOrFail();
        $this->assertSame(2, $quiz->max_attempts);
        $this->assertSame('best', $quiz->score_policy);
    }

    public function test_max_attempts_blocks_new_attempts_when_exhausted(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq'], 'published', $teacher['teacher']->id);
        $quiz->update(['max_attempts' => 1]);
        $student = $this->enrolledStudent($class, $semester);

        $question = $quiz->questions()->first();
        $correct = $this->correctOptionIds($quiz);

        // First attempt: submitted normally.
        $attempt = $this->startAttempt($quiz, $student);
        $this->actingAs($student->user)
            ->post(route('quizzes.submit', ['quiz' => $quiz->id, 'attempt' => $attempt->id]), [
                'answers' => [['question_id' => $question->id, 'option_id' => $correct[$question->id]]],
            ])
            ->assertRedirect();

        // Second take() is blocked — no new attempt is created.
        $this->actingAs($student->user)
            ->get(route('quizzes.take', $quiz->id))
            ->assertRedirect(route('quizzes.available'));

        $this->assertSame(1, $quiz->attempts()->count());
        $this->assertTrue($quiz->attemptsExhausted($student->id));

        // The student's list reflects the exhausted state.
        $this->actingAs($student->user)
            ->get(route('quizzes.available'))
            ->assertInertia(fn ($page) => $page
                ->component('Quizzes/StudentIndex')
                ->where('quizzes.data.0.max_attempts_reached', true)
                ->where('quizzes.data.0.my_attempts_count', 1));
    }

    public function test_unlimited_attempts_are_allowed_when_max_attempts_null(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq'], 'published', $teacher['teacher']->id); // max_attempts null
        $student = $this->enrolledStudent($class, $semester);
        $question = $quiz->questions()->first();
        $correct = $this->correctOptionIds($quiz);

        // First attempt: submit it, then start a fresh one — both allowed.
        $attempt = $this->startAttempt($quiz, $student);
        $this->actingAs($student->user)
            ->post(route('quizzes.submit', ['quiz' => $quiz->id, 'attempt' => $attempt->id]), [
                'answers' => [['question_id' => $question->id, 'option_id' => $correct[$question->id]]],
            ])
            ->assertRedirect();

        $this->actingAs($student->user)->get(route('quizzes.take', $quiz->id))->assertOk();

        $this->assertSame(2, $quiz->attempts()->count());
        $this->assertFalse($quiz->attemptsExhausted($student->id));
    }

    public function test_available_applies_best_and_last_score_policies(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq'], 'published', $teacher['teacher']->id);
        $quiz->update(['max_attempts' => 3]);
        $student = $this->enrolledStudent($class, $semester);

        // Older attempt scores higher (4.0); the newer one scores 2.0 — so the
        // policy decides which one is reported.
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->user_id,
            'student_id' => $student->id,
            'started_at' => now()->subDays(2),
            'submitted_at' => now()->subDays(2)->addHour(),
            'score' => 4.0,
            'status' => QuizAttempt::STATUS_GRADED,
        ]);
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->user_id,
            'student_id' => $student->id,
            'started_at' => now(),
            'submitted_at' => now()->addHour(),
            'score' => 2.0,
            'status' => QuizAttempt::STATUS_GRADED,
        ]);

        $quiz->update(['score_policy' => 'best']);
        $this->actingAs($student->user)
            ->get(route('quizzes.available'))
            ->assertInertia(fn ($page) => $page
                ->component('Quizzes/StudentIndex')
                ->where('quizzes.data.0.policy_score', '4.00')
                ->where('quizzes.data.0.my_attempts_count', 2)
                ->where('quizzes.data.0.max_attempts_reached', false));

        $quiz->update(['score_policy' => 'last']);
        $this->actingAs($student->user)
            ->get(route('quizzes.available'))
            ->assertInertia(fn ($page) => $page
                ->component('Quizzes/StudentIndex')
                ->where('quizzes.data.0.policy_score', '2.00'));
    }

    public function test_analytics_reports_average_difficulty_and_at_risk_students(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq', 'short_answer'], 'published', $teacher['teacher']->id);

        $students = collect([$this->enrolledStudent($class, $semester), $this->enrolledStudent($class, $semester), $this->enrolledStudent($class, $semester)]);

        $questions = $quiz->questions()->get(); // [0] mcq (2pts), [1] short_answer (2pts) → total 4

        $this->gradedAttempt($quiz, $students[0], 2.0, [$questions[0]->id => true, $questions[1]->id => true]);
        $this->gradedAttempt($quiz, $students[1], 1.0, [$questions[0]->id => true, $questions[1]->id => false]);
        $this->gradedAttempt($quiz, $students[2], 0.5, [$questions[0]->id => false, $questions[1]->id => false]);

        $response = $this->actingAs($teacher['user'])->get(route('quizzes.analytics', $quiz->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Quizzes/Analytics')
            ->where('summary.enrolled', 3)
            ->where('summary.took', 3)
            ->where('summary.average_percent', 29.2)
            ->where('summary.total_attempts', 3)
            ->where('summary.at_risk_count', 2)
            ->where('difficulty.0.correct_count', 2)
            ->where('difficulty.0.correct_percent', 66.7)
            ->where('difficulty.1.correct_count', 1)
            ->where('difficulty.1.correct_percent', 33.3)
            ->where('students.0.student_id', $students[2]->id) // weakest first
            ->where('students.0.percent', 12.5)
            ->where('students.1.student_id', $students[1]->id)
            ->where('students.2.student_id', $students[0]->id)
            ->where('students.2.at_risk', false));
    }

    public function test_analytics_handles_zero_attempts_and_ungraded_answers(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $subject = $this->subject();
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq', 'short_answer'], 'published', $teacher['teacher']->id);

        // No attempts at all → average null, difficulty null, no students.
        $this->actingAs($teacher['user'])
            ->get(route('quizzes.analytics', $quiz->id))
            ->assertInertia(fn ($page) => $page
                ->component('Quizzes/Analytics')
                ->where('summary.enrolled', 0)
                ->where('summary.average_percent', null)
                ->where('summary.took', 0)
                ->where('difficulty.0.correct_percent', null)
                ->where('students', []));

        // A submitted-but-ungraded attempt is excluded from scoring, so the
        // short-answer difficulty stays null (nothing graded yet).
        $student = $this->enrolledStudent($class, $semester);
        QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->user_id,
            'student_id' => $student->id,
            'started_at' => now()->subHour(),
            'submitted_at' => now(),
            'status' => QuizAttempt::STATUS_SUBMITTED,
        ]);

        $this->actingAs($teacher['user'])
            ->get(route('quizzes.analytics', $quiz->id))
            ->assertInertia(fn ($page) => $page
                ->component('Quizzes/Analytics')
                ->where('summary.took', 0)
                ->where('summary.average_percent', null)
                ->where('difficulty.0.correct_percent', null)
                ->where('difficulty.1.correct_percent', null)
                ->where('summary.total_attempts', 1));
    }

    public function test_analytics_is_forbidden_for_other_teachers(): void
    {
        $this->seedAll();

        $class = $this->schoolClass();
        $otherClass = $this->schoolClass('Grade 6A');
        $subject = $this->subject();
        $owner = $this->teacher($class, $subject);
        $intruder = $this->teacher($otherClass, $subject);
        $quiz = $this->makeQuiz($class, $subject, ['mcq'], 'published', $owner['teacher']->id);

        $this->actingAs($intruder['user'])
            ->get(route('quizzes.analytics', $quiz->id))
            ->assertForbidden();
    }

    /**
     * @param  array<int, bool>  $correctByQuestion  question_id => answered correctly
     */
    private function gradedAttempt(Quiz $quiz, Student $student, float $score, array $correctByQuestion): QuizAttempt
    {
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->user_id,
            'student_id' => $student->id,
            'started_at' => now()->subHour(),
            'submitted_at' => now(),
            'score' => $score,
            'status' => QuizAttempt::STATUS_GRADED,
        ]);

        foreach ($correctByQuestion as $questionId => $correct) {
            $question = QuizQuestion::find($questionId);
            QuizAnswer::create([
                'quiz_attempt_id' => $attempt->id,
                'quiz_question_id' => $questionId,
                'is_correct' => $correct,
                'points_earned' => $correct ? (float) $question->points : 0.0,
            ]);
        }

        return $attempt;
    }

    private function startAttempt(Quiz $quiz, Student $student): QuizAttempt
    {
        return QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->user_id,
            'student_id' => $student->id,
            'started_at' => now(),
            'status' => QuizAttempt::STATUS_IN_PROGRESS,
        ]);
    }
}
