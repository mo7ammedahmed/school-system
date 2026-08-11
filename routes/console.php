<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Exam reminders: email students/parents about exams within the next 48h.
// Runs hourly; the exam_reminders table dedups so each exam+student is
// emailed exactly once per exam. withoutOverlapping keeps two runs from
// double-emailing if one ever runs long.
Schedule::command('exams:send-reminders')->hourly()->withoutOverlapping();
