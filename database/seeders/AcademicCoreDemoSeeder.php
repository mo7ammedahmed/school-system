<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassSubject;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;

class AcademicCoreDemoSeeder extends Seeder
{
    /**
     * Seed a realistic school graph so a fresh install demos properly:
     * two academic years with their semesters, a teaching staff, subjects,
     * classes, and the class ↔ subject ↔ teacher map that the timetable,
     * grades, materials and quizzes all depend on.
     */
    public function run(): void
    {
        // Safe to re-run: never duplicate on a database that already has data.
        if (AcademicYear::exists()) {
            return;
        }

        // ------------------------------------------------------------------
        // Academic years & semesters
        // ------------------------------------------------------------------

        $pastYear = AcademicYear::create([
            'name' => '2024/2025',
            'start_date' => '2024-09-01',
            'end_date' => '2025-06-30',
            'is_current' => false,
        ]);

        Semester::create([
            'academic_year_id' => $pastYear->id,
            'name' => 'First Semester',
            'starts_at' => '2024-09-01',
            'ends_at' => '2025-01-15',
            'is_active' => false,
        ]);

        Semester::create([
            'academic_year_id' => $pastYear->id,
            'name' => 'Second Semester',
            'starts_at' => '2025-01-20',
            'ends_at' => '2025-06-30',
            'is_active' => false,
        ]);

        $currentYear = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-09-01',
            'end_date' => '2026-06-30',
            'is_current' => true,
        ]);

        $activeSemester = Semester::create([
            'academic_year_id' => $currentYear->id,
            'name' => 'First Semester',
            'starts_at' => '2025-09-01',
            'ends_at' => '2026-01-15',
            'is_active' => true,
        ]);

        Semester::create([
            'academic_year_id' => $currentYear->id,
            'name' => 'Second Semester',
            'starts_at' => '2026-01-20',
            'ends_at' => '2026-06-30',
            'is_active' => false,
        ]);

        // ------------------------------------------------------------------
        // Teaching staff & subjects
        // ------------------------------------------------------------------

        $teachers = [
            'math' => Teacher::create([
                'employee_number' => 'T-1001',
                'first_name' => 'Ahmed',
                'last_name' => 'Al-Farsi',
                'specialization' => 'Mathematics',
                'email' => 'ahmed.alfarsi@school.test',
            ]),
            'science' => Teacher::create([
                'employee_number' => 'T-1002',
                'first_name' => 'Noura',
                'last_name' => 'Al-Zahrani',
                'specialization' => 'Science',
                'email' => 'noura.alzahrani@school.test',
            ]),
            'english' => Teacher::create([
                'employee_number' => 'T-1003',
                'first_name' => 'James',
                'last_name' => 'Cooper',
                'specialization' => 'English',
                'email' => 'james.cooper@school.test',
            ]),
            'arabic' => Teacher::create([
                'employee_number' => 'T-1004',
                'first_name' => 'Layla',
                'last_name' => 'Al-Qahtani',
                'specialization' => 'Arabic Language',
                'email' => 'layla.alqahtani@school.test',
            ]),
        ];

        $subjects = [
            'math' => Subject::create(['code' => 'MATH101', 'name' => 'Mathematics', 'description' => 'Arithmetic, algebra and geometry']),
            'science' => Subject::create(['code' => 'SCI101', 'name' => 'Science', 'description' => 'Biology, chemistry and physics']),
            'english' => Subject::create(['code' => 'ENG101', 'name' => 'English', 'description' => 'Reading, writing and conversation']),
            'arabic' => Subject::create(['code' => 'ARB101', 'name' => 'Arabic Language', 'description' => 'Grammar, literature and composition']),
        ];

        // ------------------------------------------------------------------
        // Classes & the class ↔ subject ↔ teacher map
        // ------------------------------------------------------------------

        $classes = [
            'grade5a' => SchoolClass::create([
                'academic_year_id' => $currentYear->id,
                'name' => 'Grade 5-A',
                'grade_level' => 'Grade 5',
                'room' => 'B-201',
                'capacity' => 30,
            ]),
            'grade5b' => SchoolClass::create([
                'academic_year_id' => $currentYear->id,
                'name' => 'Grade 5-B',
                'grade_level' => 'Grade 5',
                'room' => 'B-202',
                'capacity' => 30,
            ]),
            'grade6a' => SchoolClass::create([
                'academic_year_id' => $currentYear->id,
                'name' => 'Grade 6-A',
                'grade_level' => 'Grade 6',
                'room' => 'C-301',
                'capacity' => 28,
            ]),
        ];

        // A realistic teaching map: every class takes the core four subjects,
        // each taught by its specialist teacher.
        $assignments = [];
        foreach ($classes as $class) {
            foreach ($subjects as $subjectKey => $subject) {
                $assignments[$class->id][$subjectKey] = ClassSubject::create([
                    'school_class_id' => $class->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teachers[$subjectKey]->id,
                ]);
            }
        }

        // ------------------------------------------------------------------
        // Students, guardians, enrollments, grades & attendance
        // ------------------------------------------------------------------

        $guardian1 = Guardian::create([
            'first_name' => 'Khalid',
            'last_name' => 'Al-Otaibi',
            'phone' => '0550000001',
        ]);

        $guardian2 = Guardian::create([
            'first_name' => 'Maha',
            'last_name' => 'Al-Dossari',
            'phone' => '0550000002',
        ]);

        $student1 = Student::create([
            'student_number' => 'S-2025-001',
            'first_name' => 'Sara',
            'last_name' => 'Al-Otaibi',
            'gender' => 'female',
            'parent_id' => $guardian1->id,
            'status' => 'active',
        ]);

        $student2 = Student::create([
            'student_number' => 'S-2025-002',
            'first_name' => 'Omar',
            'last_name' => 'Al-Otaibi',
            'gender' => 'male',
            'parent_id' => $guardian1->id,
            'status' => 'active',
        ]);

        $student3 = Student::create([
            'student_number' => 'S-2025-003',
            'first_name' => 'Lina',
            'last_name' => 'Al-Dossari',
            'gender' => 'female',
            'parent_id' => $guardian2->id,
            'status' => 'active',
        ]);

        $student4 = Student::create([
            'student_number' => 'S-2025-004',
            'first_name' => 'Faisal',
            'last_name' => 'Al-Dossari',
            'gender' => 'male',
            'parent_id' => $guardian2->id,
            'status' => 'active',
        ]);

        // Sara & Omar → Grade 5-A, Lina → Grade 5-B, Faisal → Grade 6-A.
        $roster = [
            [$student1, $classes['grade5a']],
            [$student2, $classes['grade5a']],
            [$student3, $classes['grade5b']],
            [$student4, $classes['grade6a']],
        ];

        foreach ($roster as [$student, $class]) {
            Enrollment::create([
                'student_id' => $student->id,
                'school_class_id' => $class->id,
                'semester_id' => $activeSemester->id,
                'enrolled_at' => '2025-09-01',
                'status' => 'active',
            ]);

            // A couple of attendance marks and one graded quiz per student.
            foreach (['2025-09-15', '2025-09-22'] as $day) {
                Attendance::create([
                    'student_id' => $student->id,
                    'school_class_id' => $class->id,
                    'semester_id' => $activeSemester->id,
                    'attendance_date' => $day,
                    'status' => 'present',
                ]);
            }

            Grade::create([
                'student_id' => $student->id,
                'class_subject_id' => $assignments[$class->id]['math']->id,
                'semester_id' => $activeSemester->id,
                'grade_type' => 'quiz',
                'title' => 'Quiz 1',
                'score' => 18,
                'max_score' => 20,
                'graded_at' => '2025-10-01',
            ]);
        }

        // ------------------------------------------------------------------
        // Demo login accounts — one per role, linked to the records above
        // so a fresh install can be explored as every user type.
        // ------------------------------------------------------------------

        $this->demoUser('accountant@school.test', 'accountant');

        $teacherUser = $this->demoUser('teacher@school.test', 'teacher');
        $teachers['math']->update(['user_id' => $teacherUser->id]);

        $studentUser = $this->demoUser('student@school.test', 'student');
        $student1->update(['user_id' => $studentUser->id]);

        $parentUser = $this->demoUser('parent@school.test', 'parent');
        $guardian1->update(['user_id' => $parentUser->id]);
    }

    private function demoUser(string $email, string $role): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => ucfirst($role),
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );
        $user->assignRole($role);

        return $user;
    }
}
