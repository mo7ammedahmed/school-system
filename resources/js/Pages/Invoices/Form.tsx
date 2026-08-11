import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';
import { FeePlan, Semester, Student } from '@/types';

interface FormInvoice {
    id: number;
    invoice_number: string;
    student_id: number;
    fee_plan_id?: number | null;
    semester_id?: number | null;
    amount: string;
    due_date?: string | null;
    notes?: string | null;
}

interface FormProps {
    invoice?: FormInvoice;
    students: Student[];
    feePlans: FeePlan[];
    semesters: Semester[];
    mode: 'create' | 'edit';
}

export default function Form({
    invoice,
    students,
    feePlans,
    semesters,
    mode,
}: FormProps) {
    const isEdit = mode === 'edit';

    const { data, setData, post, put, processing, errors } = useForm({
        student_id: invoice?.student_id ?? ('' as number | string),
        fee_plan_id: invoice?.fee_plan_id ?? ('' as number | string),
        semester_id: invoice?.semester_id ?? ('' as number | string),
        amount: invoice?.amount ?? '',
        due_date: invoice?.due_date ?? '',
        notes: invoice?.notes ?? '',
    });

    const selectClass =
        'mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';

    const onPlanChange = (value: string) => {
        setData('fee_plan_id', value);
        const plan = feePlans.find((p) => p.id === Number(value));
        // Picking a plan fills the amount with its current price — admins can
        // still override it (snapshot semantics like plan assignments).
        if (plan) {
            setData('amount', String(plan.amount));
        }
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (isEdit && invoice) {
            put(route('invoices.update', invoice.id));
        } else {
            post(route('invoices.store'));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {isEdit ? `Edit ${invoice?.invoice_number ?? 'Invoice'}` : 'New Invoice'}
                </h2>
            }
        >
            <Head title={isEdit ? 'Edit Invoice' : 'New Invoice'} />

            <div className="py-12">
                <div className="mx-auto max-w-2xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        {isEdit && invoice && (
                            <p className="mb-6 text-xs text-gray-500">
                                Invoice № {invoice.invoice_number} · status is
                                managed by payments, not this form.
                            </p>
                        )}
                        <form onSubmit={submit} className="space-y-6">
                            <div>
                                <InputLabel htmlFor="student_id" value="Student" />
                                <select
                                    id="student_id"
                                    value={data.student_id}
                                    onChange={(e) =>
                                        setData('student_id', e.target.value)
                                    }
                                    className={selectClass}
                                >
                                    <option value="">Select a student…</option>
                                    {students.map((student) => (
                                        <option key={student.id} value={student.id}>
                                            {student.first_name} {student.last_name}
                                            {' · '}
                                            {student.student_number}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.student_id} className="mt-2" />
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel htmlFor="fee_plan_id" value="Fee Plan (optional)" />
                                    <select
                                        id="fee_plan_id"
                                        value={data.fee_plan_id}
                                        onChange={(e) =>
                                            onPlanChange(e.target.value)
                                        }
                                        className={selectClass}
                                    >
                                        <option value="">No plan</option>
                                        {feePlans.map((plan) => (
                                            <option key={plan.id} value={plan.id}>
                                                {plan.name} · {Number(plan.amount).toLocaleString('en-US')} SAR
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.fee_plan_id} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="semester_id" value="Semester (optional)" />
                                    <select
                                        id="semester_id"
                                        value={data.semester_id}
                                        onChange={(e) =>
                                            setData('semester_id', e.target.value)
                                        }
                                        className={selectClass}
                                    >
                                        <option value="">No semester</option>
                                        {semesters.map((semester) => (
                                            <option key={semester.id} value={semester.id}>
                                                {semester.name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.semester_id} className="mt-2" />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel htmlFor="amount" value="Amount (SAR)" />
                                    <TextInput
                                        id="amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        value={data.amount}
                                        onChange={(e) =>
                                            setData('amount', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                        placeholder="4500.00"
                                    />
                                    <InputError message={errors.amount} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="due_date" value="Due Date" />
                                    <TextInput
                                        id="due_date"
                                        type="date"
                                        value={data.due_date}
                                        onChange={(e) =>
                                            setData('due_date', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                    />
                                    <InputError message={errors.due_date} className="mt-2" />
                                </div>
                            </div>

                            <div>
                                <InputLabel htmlFor="notes" value="Notes (optional)" />
                                <textarea
                                    id="notes"
                                    value={data.notes}
                                    onChange={(e) =>
                                        setData('notes', e.target.value)
                                    }
                                    rows={3}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    placeholder="Shown on the invoice document"
                                />
                                <InputError message={errors.notes} className="mt-2" />
                            </div>

                            <div className="flex items-center justify-end gap-4">
                                <Link
                                    href={
                                        isEdit && invoice
                                            ? route('invoices.show', invoice.id)
                                            : route('invoices.index')
                                    }
                                    className="text-sm text-gray-600 hover:text-gray-900"
                                >
                                    Cancel
                                </Link>
                                <PrimaryButton disabled={processing}>
                                    {isEdit ? 'Update Invoice' : 'Create Invoice'}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
