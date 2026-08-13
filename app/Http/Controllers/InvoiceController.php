<?php

namespace App\Http\Controllers;

use App\Http\Requests\InvoiceRequest;
use App\Models\FeePlan;
use App\Models\Invoice;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Notifications\SystemAlertNotification;
use App\Services\Pdf\InvoicePdf;
use App\Services\Pdf\LedgerPdf;
use App\Services\Zatca\ZatcaQrCode;
use App\Support\Hijri;
use App\Support\ResolvesVisibleStudents;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    use ResolvesVisibleStudents;

    /**
     * Read-only invoice ledger for Accountant + Admin.
     */
    public function index(Request $request): Response
    {
        $invoices = $this->scopedInvoices($request)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
            'filters' => [
                'status' => $request->string('status'),
                'student_id' => $request->string('student_id'),
            ],
            'summary' => [
                'total' => (float) Invoice::query()->sum('amount'),
                'paid' => (float) Invoice::query()->where('status', Invoice::STATUS_PAID)->sum('amount'),
                'pending' => (float) Invoice::query()->where('status', Invoice::STATUS_PENDING)->sum('amount'),
                'overdue' => (float) Invoice::query()
                    ->where('status', Invoice::STATUS_PENDING)
                    ->where('due_date', '<', today())
                    ->sum('amount'),
            ],
            'students' => Student::orderBy('first_name')->get(['id', 'first_name', 'last_name', 'student_number']),
        ]);
    }

    /**
     * Open a single invoice as a branded, printable document.
     *
     * Accountants and admins may open any invoice; students and parents are
     * restricted to their own (ownership enforced below). The document is
     * driven by the school's theme settings — same idea as the Decore-app
     * invoice pages — and prints cleanly via window.print().
     */
    public function show(Request $request, Invoice $invoice): Response
    {
        $user = $request->user();

        $this->ensureInvoiceAccess($invoice);

        $invoice->load([
            'student:id,first_name,last_name,student_number,guardian_phone,address,parent_id',
            'student.guardian:id,first_name,last_name,phone,email',
            'semester:id,name',
            'feePlan:id,name,description',
        ]);

        $assets = Setting::assetUrls();

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice,
            'school' => [
                'name' => (string) (Setting::get('school_name') ?? 'School'),
                'tagline' => (string) (Setting::get('school_tagline') ?? ''),
                'phone' => (string) (Setting::get('school_phone') ?? ''),
                'email' => (string) (Setting::get('school_email') ?? ''),
                'address' => (string) (Setting::get('school_address') ?? ''),
                'logo_url' => $assets['logo_path'],
                'accent' => (string) (Setting::get('accent_color') ?? '#f59e0b'),
            ],
            'canManage' => $user->can('invoices.manage'),
            'canShareLink' => $user->can('payments.pay')
                || $user->can('invoices.manage')
                || $user->can('finance.view'),
            // ZATCA Phase-1 e-invoice QR (null until the school configures a
            // VAT registration number).
            'zatca' => ZatcaQrCode::viewData($invoice),
            // Umm al-Qura dates next to the Gregorian issued/due dates.
            'hijri' => [
                'issued' => $invoice->created_at ? Hijri::format($invoice->created_at) : null,
                'due' => $invoice->due_date ? Hijri::format($invoice->due_date) : null,
            ],
        ]);
    }

    /**
     * Server-side PDF of a single invoice.
     *
     * Built from the same document data as the in-app invoice page (school
     * identity + contact details, student/guardian block, plan, line item,
     * totals and payment trace). Same ownership rules as show().
     */
    public function pdf(Request $request, Invoice $invoice): HttpResponse
    {
        $this->ensureInvoiceAccess($invoice);

        $invoice->load([
            'student:id,first_name,last_name,student_number,guardian_phone,address,parent_id',
            'student.guardian:id,first_name,last_name,phone,email',
            'semester:id,name',
            'feePlan:id,name,description',
        ]);

        $pdf = new InvoicePdf($invoice, [
            'name' => (string) (Setting::get('school_name') ?? 'School'),
            'tagline' => (string) (Setting::get('school_tagline') ?? ''),
            'phone' => (string) (Setting::get('school_phone') ?? ''),
            'email' => (string) (Setting::get('school_email') ?? ''),
            'address' => (string) (Setting::get('school_address') ?? ''),
        ], ZatcaQrCode::pdfData($invoice) ?? []);

        $binary = $pdf->output();

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            // Inline so the viewer opens the invoice in a new tab (like every
            // other PDF export); the browser's save still works from there.
            'Content-Disposition' => 'inline; filename="invoice-'.preg_replace('/[^A-Za-z0-9_-]/', '', $invoice->invoice_number).'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ])->header('Content-Length', (string) strlen($binary));
    }

    /**
     * Show the form for creating a manual invoice.
     */
    public function create(): Response
    {
        return Inertia::render('Invoices/Create', $this->formOptions());
    }

    /**
     * Store a manually created invoice with a generated number.
     */
    public function store(InvoiceRequest $request): RedirectResponse
    {
        $invoice = Invoice::createWithNumber([
            'student_id' => $request->integer('student_id'),
            'semester_id' => $this->nullableId($request, 'semester_id'),
            'fee_plan_id' => $this->nullableId($request, 'fee_plan_id'),
            'amount' => $request->input('amount'),
            'status' => Invoice::STATUS_PENDING,
            'due_date' => $request->input('due_date'),
            'notes' => $request->input('notes'),
        ]);

        return Redirect::route('invoices.show', $invoice)->with(
            'success',
            "Invoice {$invoice->invoice_number} created.",
        );
    }

    /**
     * Show the form for editing an invoice.
     */
    public function edit(Invoice $invoice): Response
    {
        return Inertia::render('Invoices/Edit', array_merge(
            ['invoice' => $invoice->load('student:id,first_name,last_name,student_number')],
            $this->formOptions(),
        ));
    }

    /**
     * Update an invoice's financial details.
     *
     * Status is lifecycle-managed elsewhere (payments, mark-paid) and is never
     * editable here, so the ledger can't be tampered with via the edit form.
     */
    public function update(InvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $invoice->update([
            'student_id' => $request->integer('student_id'),
            'semester_id' => $this->nullableId($request, 'semester_id'),
            'fee_plan_id' => $this->nullableId($request, 'fee_plan_id'),
            'amount' => $request->input('amount'),
            'due_date' => $request->input('due_date'),
            'notes' => $request->input('notes'),
        ]);

        return Redirect::route('invoices.show', $invoice)->with(
            'success',
            "Invoice {$invoice->invoice_number} updated.",
        );
    }

    /**
     * Dropdown options shared by the create and edit forms.
     *
     * @return array{students: mixed, feePlans: mixed, semesters: mixed}
     */
    private function formOptions(): array
    {
        return [
            'students' => Student::orderBy('first_name')
                ->get(['id', 'first_name', 'last_name', 'student_number']),
            // All plans, not just active ones: an invoice may reference a plan
            // that was deactivated after it was raised, and the edit form must
            // still be able to display (and keep) it.
            'feePlans' => FeePlan::orderBy('name')->get(['id', 'name', 'amount']),
            'semesters' => Semester::orderByDesc('id')->get(['id', 'name']),
        ];
    }

    private function nullableId(Request $request, string $key): ?int
    {
        return $request->filled($key) ? $request->integer($key) : null;
    }

    /**
     * Export the invoice ledger as a PDF, honoring the same filters as the screen.
     *
     * Totals are computed over the filtered set (not the whole ledger) so the
     * document always describes what it actually contains.
     */
    public function export(Request $request): HttpResponse
    {
        $base = $this->scopedInvoices($request);

        $invoices = (clone $base)->orderByDesc('id')->get();

        $total = (float) (clone $base)->sum('amount');
        $paid = (float) (clone $base)->where('status', Invoice::STATUS_PAID)->sum('amount');
        $pending = (float) (clone $base)
            ->where('status', Invoice::STATUS_PENDING)
            ->where('due_date', '>=', today())
            ->sum('amount');
        $overdue = (float) (clone $base)
            ->where('status', Invoice::STATUS_PENDING)
            ->where('due_date', '<', today())
            ->sum('amount');

        $statusLabel = $request->filled('status') ? ucfirst($request->string('status')) : 'All';
        $studentLabel = 'All students';
        if ($request->filled('student_id')) {
            $student = Student::find($request->integer('student_id'));
            $studentLabel = $student ? trim($student->first_name.' '.$student->last_name) : 'Unknown';
        }

        $schoolName = (string) (Setting::get('school_name') ?? 'School');
        $money = fn (float $value): string => number_format($value, 2).' SAR';

        $pdf = new LedgerPdf(
            'Invoice Ledger',
            $schoolName.' — Generated '.now()->format('Y-m-d H:i'),
            'Status: '.$statusLabel.' · Student: '.$studentLabel,
            'Total: '.$money($total).' · Paid: '.$money($paid)
                .' · Pending: '.$money($pending).' · Overdue: '.$money($overdue)
                .' · Records: '.$invoices->count(),
        );

        foreach ($invoices as $invoice) {
            $studentName = trim(($invoice->student->first_name ?? '').' '.($invoice->student->last_name ?? ''));
            $planName = ($invoice->fee_plan->name ?? '—').($invoice->semester ? ' · '.$invoice->semester->name : '');

            $pdf->addRow([
                $invoice->invoice_number,
                $studentName !== '' ? $studentName : '—',
                $planName,
                $money((float) $invoice->amount),
                strtoupper($invoice->status),
                $invoice->due_date ?? '—',
                $invoice->status === Invoice::STATUS_PAID
                    ? trim(($invoice->paid_at?->format('Y-m-d') ?? '').($invoice->payment_method ? ' · '.$invoice->payment_method : '')) ?: '—'
                    : '—',
            ]);
        }

        if ($invoices->isEmpty()) {
            $pdf->addNote('No invoices match the selected filters.');
        }

        $binary = $pdf->output();

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            // Inline so the browser viewer opens the ledger in a new tab.
            'Content-Disposition' => 'inline; filename="invoice-ledger-'.now()->format('Y-m-d').'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
            // Lets clients (and tests) know how many rows landed in the export.
            'X-Export-Records' => (string) $invoices->count(),
        ])->header('Content-Length', (string) strlen($binary));
    }

    /**
     * Accountants/admins may open any invoice; students and parents are
     * restricted to their own. Shared by show() and pdf() so the ownership
     * rule lives in exactly one place.
     */
    private function ensureInvoiceAccess(Invoice $invoice): void
    {
        if (! auth()->user()->can('finance.view') && ! in_array($invoice->student_id, $this->visibleStudentIds(), true)) {
            abort(403, 'You do not own this invoice.');
        }
    }

    /**
     * Base ledger query with the screen's filters applied. Shared by index()
     * and export() so the two views can never drift apart.
     */
    private function scopedInvoices(Request $request): Builder
    {
        return Invoice::query()
            ->with([
                'student:id,first_name,last_name,student_number',
                'semester:id,name',
                'feePlan:id,name',
            ])
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->when($request->filled('student_id'), function ($query) use ($request) {
                $query->where('student_id', $request->integer('student_id'));
            });
    }

    /**
     * Admin marks an offline payment (cash / bank transfer) on an invoice.
     */
    public function markPaid(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:cash,bank_transfer,manual'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($invoice->status === Invoice::STATUS_PAID) {
            return Redirect::back()->with('error', 'Invoice is already paid.');
        }

        $invoice->markPaid(
            $validated['payment_method'],
            null,
            $validated['notes'] ?? null,
        );

        // The finance team's bells ring when money lands.
        User::permission('finance.view')->get()->each->notify(new SystemAlertNotification(
            'Invoice paid',
            $invoice->invoice_number.' marked as paid ('.$validated['payment_method'].')'.
                ($invoice->student ? ' — '.$invoice->student->full_name : ''),
            route('invoices.show', $invoice),
        ));

        return Redirect::back()->with('success', "Invoice {$invoice->invoice_number} marked as paid.");
    }
}
