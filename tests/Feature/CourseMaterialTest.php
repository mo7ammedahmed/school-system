<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassSubject;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseMaterialTest extends TestCase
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

    private function schoolClass(string $name): SchoolClass
    {
        return SchoolClass::create([
            'academic_year_id' => $this->year()->id,
            'name' => $name,
            'grade_level' => 'Grade 5',
            'capacity' => 30,
        ]);
    }

    private function subject(string $name): Subject
    {
        return Subject::create(['code' => strtoupper(substr($name, 0, 4)), 'name' => $name]);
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
            'student_number' => 'S-MAT-'.rand(1000, 9999),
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

    private function uploadPayload(SchoolClass $class, Subject $subject, ?int $semesterId = null): array
    {
        return [
            'title' => 'Chapter 3 notes',
            'description' => 'Handout for chapter 3',
            'school_class_id' => $class->id,
            'subject_id' => $subject->id,
            'semester_id' => $semesterId,
            'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ];
    }

    public function test_teacher_uploads_material_for_their_class(): void
    {
        Storage::fake('local');
        $this->seedAll();

        $class = $this->schoolClass('Grade 5A');
        $subject = $this->subject('Science');
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);

        $this->actingAs($teacher['user'])
            ->post(route('materials.store'), $this->uploadPayload($class, $subject, $semester->id))
            ->assertRedirect(route('materials.index'));

        $material = CourseMaterial::first();

        $this->assertNotNull($material);
        $this->assertSame('pdf', $material->file_type);
        $this->assertSame($teacher['teacher']->id, $material->teacher_id);
        Storage::disk('local')->assertExists($material->file_path);
    }

    public function test_teacher_cannot_upload_for_a_class_they_do_not_teach(): void
    {
        Storage::fake('local');
        $this->seedAll();

        $class = $this->schoolClass('Grade 5A');
        $otherClass = $this->schoolClass('Grade 6A');
        $subject = $this->subject('Science');
        $teacher = $this->teacher($class, $subject);

        $this->actingAs($teacher['user'])
            ->post(route('materials.store'), $this->uploadPayload($otherClass, $subject))
            ->assertForbidden();

        $this->assertDatabaseCount('course_materials', 0);
    }

    public function test_enrolled_student_can_download_material(): void
    {
        Storage::fake('local');
        $this->seedAll();

        $class = $this->schoolClass('Grade 5A');
        $subject = $this->subject('Science');
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);

        $this->actingAs($teacher['user'])
            ->post(route('materials.store'), $this->uploadPayload($class, $subject, $semester->id));

        $material = CourseMaterial::firstOrFail();
        $student = $this->enrolledStudent($class, $semester);

        $this->actingAs($student->user)
            ->get(route('materials.download', $material->id))
            ->assertOk()
            // Symfony's download helper doesn't quote simple filenames.
            ->assertHeader('content-disposition', 'attachment; filename=notes.pdf');
    }

    public function test_unenrolled_student_cannot_download_material(): void
    {
        Storage::fake('local');
        $this->seedAll();

        $class = $this->schoolClass('Grade 5A');
        $otherClass = $this->schoolClass('Grade 6A');
        $subject = $this->subject('Science');
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);

        $this->actingAs($teacher['user'])
            ->post(route('materials.store'), $this->uploadPayload($class, $subject, $semester->id));

        $material = CourseMaterial::firstOrFail();
        $stranger = $this->enrolledStudent($otherClass, $semester);

        $this->actingAs($stranger->user)
            ->get(route('materials.download', $material->id))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_download(): void
    {
        Storage::fake('local');
        $this->seedAll();

        // Build the material directly so no actingAs leaks into the guest
        // request (actingAs is sticky for the rest of the test).
        $material = CourseMaterial::create([
            'title' => 'Chapter 3 notes',
            'file_path' => 'materials/notes.pdf',
            'file_name' => 'notes.pdf',
            'file_type' => 'pdf',
            'subject_id' => $this->subject('Science')->id,
            'school_class_id' => $this->schoolClass('Grade 5A')->id,
        ]);

        $this->get(route('materials.download', $material->id))->assertRedirect(route('login'));
    }

    public function test_student_library_only_lists_enrolled_classes(): void
    {
        Storage::fake('local');
        $this->seedAll();

        $class = $this->schoolClass('Grade 5A');
        $otherClass = $this->schoolClass('Grade 6A');
        $subject = $this->subject('Science');
        $semester = $this->semester();
        $teacher = $this->teacher($class, $subject);

        // One material for the student's class, one for another class.
        $this->actingAs($teacher['user'])
            ->post(route('materials.store'), $this->uploadPayload($class, $subject, $semester->id));
        $this->actingAs($teacher['user'])
            ->post(route('materials.store'), array_merge($this->uploadPayload($otherClass, $subject, $semester->id), ['title' => 'Other class file']));

        $student = $this->enrolledStudent($class, $semester);

        $response = $this->actingAs($student->user)->get(route('materials.library'));

        $response->assertOk();
        $response->assertSee('Chapter 3 notes');
        $response->assertDontSee('Other class file');
    }
}
