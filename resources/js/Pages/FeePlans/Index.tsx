import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import Pagination from '@/Components/Pagination';
import { Head, Link, router } from '@inertiajs/react';
import { FeePlan, PaginatedData } from '@/types';

interface IndexProps {
    feePlans: PaginatedData<FeePlan>;
    filters: { active: string };
}

export default function Index({ feePlans, filters }: IndexProps) {
    const destroy = (feePlan: FeePlan) => {
        if (confirm(`Delete fee plan "${feePlan.name}"?`)) {
            router.delete(route('fee-plans.destroy', feePlan.id));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Fee Plans
                </h2>
            }
        >
            <Head title="Fee Plans" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-4 flex items-center justify-between gap-4">
                        <div className="flex items-end gap-4">
                            <div>
                                <label
                                    htmlFor="active"
                                    className="block text-sm font-medium text-gray-700"
                                >
                                    Status
                                </label>
                                <select
                                    id="active"
                                    value={filters.active ?? ''}
                                    onChange={(e) =>
                                        router.get(
                                            route('fee-plans.index'),
                                            { active: e.target.value },
                                            {
                                                preserveState: true,
                                                replace: true,
                                            },
                                        )
                                    }
                                    className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">All</option>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <Link
                            href={route('fee-plans.create')}
                            className="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-500"
                        >
                            New Fee Plan
                        </Link>
                    </div>

                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Name
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Amount
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Assignments
                                    </th>
                                    <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Status
                                    </th>
                                    <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200 bg-white">
                                {feePlans.data.map((feePlan) => (
                                    <tr key={feePlan.id}>
                                        <td className="px-6 py-4 text-sm text-gray-900">
                                            {feePlan.name}
                                            {feePlan.description && (
                                                <span className="block max-w-xs truncate text-xs text-gray-400">
                                                    {feePlan.description}
                                                </span>
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                            {Number(feePlan.amount).toLocaleString(
                                                'en-US',
                                                {
                                                    style: 'currency',
                                                    currency: 'SAR',
                                                },
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                            {feePlan.student_fee_plans_count ?? 0}
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4">
                                            <span
                                                className={`inline-flex rounded-full px-2 py-1 text-xs font-medium ${
                                                    feePlan.is_active
                                                        ? 'bg-green-100 text-green-800'
                                                        : 'bg-gray-100 text-gray-700'
                                                }`}
                                            >
                                                {feePlan.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <Link
                                                href={route(
                                                    'fee-plans.edit',
                                                    feePlan.id,
                                                )}
                                                className="font-medium text-indigo-600 hover:text-indigo-500"
                                            >
                                                Edit
                                            </Link>
                                            <span className="mx-2 text-gray-300">
                                                |
                                            </span>
                                            <button
                                                onClick={() =>
                                                    destroy(feePlan)
                                                }
                                                className="font-medium text-red-600 hover:text-red-500"
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                                {feePlans.data.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="px-6 py-10 text-center text-sm text-gray-500"
                                        >
                                            No fee plans found.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                        <div className="border-t border-gray-200 px-6 py-4">
                            <Pagination links={feePlans.links} />
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
