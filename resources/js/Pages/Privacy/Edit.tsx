import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

interface StoredIds {
    students: number;
    guardians: number;
    total: number;
}

interface EditProps {
    national_id_collection: boolean;
    stored: StoredIds;
}

export default function Edit({
    national_id_collection,
    stored,
}: EditProps) {
    const { data, setData, put, processing, errors } = useForm({
        national_id_collection,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put(route('privacy.update'), { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Privacy &amp; Data Protection
                </h2>
            }
        >
            <Head title="Privacy & Data Protection" />

            <div className="py-12">
                <div className="mx-auto max-w-2xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <form onSubmit={submit} className="space-y-6">
                        {/* Collection toggle */}
                        <div className="bg-white p-6 shadow-sm sm:rounded-lg">
                            <div className="flex items-start justify-between gap-6">
                                <div>
                                    <h3 className="text-base font-semibold text-gray-800">
                                        National ID collection
                                    </h3>
                                    <p className="mt-1 text-sm leading-relaxed text-gray-500">
                                        When switched off, the National ID field
                                        is removed from the student and guardian
                                        forms and any submitted value is
                                        discarded — the school stops collecting
                                        this personal data under PDPL.
                                        Already-stored IDs are kept and counted
                                        below until you remove them.
                                    </p>
                                </div>
                                <label className="relative inline-flex shrink-0 cursor-pointer items-center">
                                    <input
                                        type="checkbox"
                                        checked={data.national_id_collection}
                                        onChange={(e) =>
                                            setData(
                                                'national_id_collection',
                                                e.target.checked,
                                            )
                                        }
                                        className="peer sr-only"
                                    />
                                    <span className="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-emerald-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5" />
                                </label>
                            </div>
                            <p className="mt-4 text-xs text-gray-400">
                                {data.national_id_collection
                                    ? 'Collection is ON — new and edited records may store a national ID.'
                                    : 'Collection is OFF — the field is hidden and submissions are ignored.'}
                            </p>
                            {errors.national_id_collection && (
                                <p className="mt-2 text-sm text-red-600">
                                    {errors.national_id_collection}
                                </p>
                            )}
                        </div>

                        {/* Stored count */}
                        <div className="bg-white p-6 shadow-sm sm:rounded-lg">
                            <div className="flex items-center gap-2">
                                <span className="h-2 w-2 rounded-full bg-amber-400" />
                                <h3 className="text-base font-semibold text-gray-800">
                                    Stored national IDs
                                </h3>
                            </div>
                            <p className="mt-1 text-sm text-gray-500">
                                How many national IDs the school currently holds
                                — tracked here so collection can be audited
                                against PDPL.
                            </p>

                            <div className="mt-4 grid grid-cols-3 gap-4">
                                <div className="rounded-lg bg-gray-50 p-4 text-center">
                                    <p className="text-2xl font-semibold text-gray-900">
                                        {stored.total}
                                    </p>
                                    <p className="mt-1 text-[11px] font-medium uppercase tracking-wider text-gray-500">
                                        Total
                                    </p>
                                </div>
                                <div className="rounded-lg bg-gray-50 p-4 text-center">
                                    <p className="text-2xl font-semibold text-gray-900">
                                        {stored.students}
                                    </p>
                                    <p className="mt-1 text-[11px] font-medium uppercase tracking-wider text-gray-500">
                                        Students
                                    </p>
                                </div>
                                <div className="rounded-lg bg-gray-50 p-4 text-center">
                                    <p className="text-2xl font-semibold text-gray-900">
                                        {stored.guardians}
                                    </p>
                                    <p className="mt-1 text-[11px] font-medium uppercase tracking-wider text-gray-500">
                                        Guardians
                                    </p>
                                </div>
                            </div>

                            <p className="mt-4 text-xs text-gray-400">
                                Stored IDs are encrypted at rest with the app
                                key and are redacted from the audit log. While
                                collection is off, edits never wipe or replace
                                a stored ID — to erase them, switch collection
                                back on, clear the field on each student and
                                guardian record, then switch it off again. The
                                count above updates immediately.
                            </p>
                        </div>

                        <div className="flex items-center justify-end gap-4">
                            <PrimaryButton disabled={processing}>
                                Save Privacy Settings
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
