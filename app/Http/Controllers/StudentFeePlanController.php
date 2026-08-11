<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentFeePlanRequest;
use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentFeePlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class StudentFeePlanController extends Controller
{
    /**
     * Display all plan assignments.
     */
    public function index(Request $request): Response
    {
        $assignments = StudentFeePlan::query()
            ->with([
                'student:id,first_name,last_name,student_number',
                'feePlan:id,name',
                'semester:id,name,academic_year_id',
                'semester.academicYear:id,name',
            ])
            ->when($request->filled('student_id'), function ($query) use ($request) {
                $query->where('student_id', $request->integer('student_id'));
            })
            ->when($request->filled('semester_id'), function ($query) use ($request) {
                $query->where('semester_id', $request->integer('semester_id'));
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('StudentFeePlans/Index', [
            'assignments' => $assignments,
            'filters' => [
                'student_id' => $request->string('student_id'),
                'semester_id' => $request->string('semester_id'),
            ],
            'students' => Student::orderBy('first_name')->get(['id', 'first_name', 'last_name', 'student_number']),
            'feePlans' => FeePlan::where('is_active', true)->orderBy('name')->get(['id', 'name', 'amount']),
            'semesters' => Semester::with('academicYear:id,name')->orderByDesc('id')->get(['id', 'name', 'academic_year_id']),
        ]);
    }

    /**
     * Assign a fee plan to a student for a semester and open an invoice.
     */
    public function store(StudentFeePlanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Snapshot the plan price at assignment time.
        $plan = FeePlan::findOrFail($data['fee_plan_id']);
        $data['amount'] = $plan->amount;

        $assignment = StudentFeePlan::updateOrCreate(
            [
                'student_id' => $data['student_id'],
                'fee_plan_id' => $data['fee_plan_id'],
                'semester_id' => $data['semester_id'],
            ],
            $data,
        );

        // Open an invoice unless one is already pending/paid for this
        // student + plan + semester.
        $open = Invoice::where('student_id', $assignment->student_id)
            ->where('fee_plan_id', $assignment->fee_plan_id)
            ->where('semester_id', $assignment->semester_id)
            ->whereIn('status', [Invoice::STATUS_PENDING, Invoice::STATUS_PAID])
            ->exists();

        if (! $open) {
            Invoice::createWithNumber([
                'student_id' => $assignment->student_id,
                'semester_id' => $assignment->semester_id,
                'fee_plan_id' => $assignment->fee_plan_id,
                'amount' => $assignment->amount,
                'status' => Invoice::STATUS_PENDING,
                'due_date' => $assignment->due_date,
            ]);
        }

        return Redirect::route('student-fee-plans.index')->with('success', 'Fee plan assigned.');
    }

    /**
     * Remove an assignment and void its unpaid invoices.
     */
    public function destroy(StudentFeePlan $studentFeePlan): RedirectResponse
    {
        // Void any pending invoices left behind by this assignment.
        Invoice::where('student_id', $studentFeePlan->student_id)
            ->where('fee_plan_id', $studentFeePlan->fee_plan_id)
            ->where('semester_id', $studentFeePlan->semester_id)
            ->pending()
            ->get()
            ->each->void('Assignment removed.');

        $studentFeePlan->delete();

        return Redirect::route('student-fee-plans.index')->with('success', 'Assignment removed.');
    }
}
