<?php

namespace App\Console\Commands;

use App\Mail\ExamReminderMail;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamReminder;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class SendExamReminders extends Command
{
    protected $signature = 'exams:send-reminders';

    protected $description = 'Email students and parents about exams happening within the next 48 hours.';

    public function handle(): int
    {
        $now = now();
        $semester = Semester::active();

        $exams = Exam::query()
            ->with('schoolClass:id,name', 'classSubject.subject:id,name', 'classSubject.teacher:id,first_name,last_name')
            ->whereDate('exam_date', '>=', $now->copy()->startOfDay())
            ->whereDate('exam_date', '<=', $now->copy()->addHours(48)->endOfDay())
            // Match the My Exams calendar: only exams in the active semester
            // get reminded, so nobody hears about exams they can't see.
            ->when($semester, fn ($query) => $query->where('semester_id', $semester->id))
            ->get();

        $schoolName = (string) (Setting::get('school_name') ?? 'School');
        $sent = 0;

        foreach ($exams as $exam) {
            $alreadySent = $exam->reminders()->pluck('student_id');

            $students = $this->roster($exam->school_class_id)
                ->reject(fn (Student $student) => $alreadySent->contains($student->id));

            foreach ($students as $student) {
                $emails = $this->recipients($student);
                if ($emails === []) {
                    continue;
                }

                foreach ($emails as $email) {
                    Mail::to($email)->send(new ExamReminderMail($exam, $student, $schoolName));
                }

                ExamReminder::create([
                    'exam_id' => $exam->id,
                    'student_id' => $student->id,
                    'sent_at' => now(),
                ]);
                $sent++;
            }
        }

        $this->info("Sent {$sent} exam reminder(s).");

        return self::SUCCESS;
    }

    /**
     * Active students enrolled in the exam's class who haven't opted out.
     *
     * @return Collection<int, Student>
     */
    private function roster(int $schoolClassId): Collection
    {
        $studentIds = Enrollment::query()
            ->where('school_class_id', $schoolClassId)
            ->where('status', 'active')
            ->pluck('student_id');

        return Student::query()
            ->with('user:id,email', 'guardian.user:id,email', 'guardian:id,user_id,email')
            ->whereIn('id', $studentIds)
            ->where('status', 'active')
            ->where('exam_reminders_enabled', true)
            ->get();
    }

    /**
     * The unique emails a reminder goes to: the student's own account, then
     * the guardian's account (and the guardian's bare email as a fallback).
     *
     * @return list<string>
     */
    private function recipients(Student $student): array
    {
        $emails = [];

        if ($student->user?->email) {
            $emails[] = $student->user->email;
        }

        if ($student->guardian?->user?->email) {
            $emails[] = $student->guardian->user->email;
        }

        if ($student->guardian?->email) {
            $emails[] = $student->guardian->email;
        }

        return array_values(array_unique(array_filter($emails)));
    }
}
