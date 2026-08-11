import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import { ReleaseNote } from '@/types';

interface ReleasesProps {
    releases: ReleaseNote[];
}

function CheckIcon() {
    return (
        <svg
            className="mt-0.5 h-4 w-4 shrink-0 text-green-600"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            strokeWidth={2.5}
        >
            <path
                strokeLinecap="round"
                strokeLinejoin="round"
                d="M5 13l4 4L19 7"
            />
        </svg>
    );
}

export default function Index({ releases }: ReleasesProps) {
    const latest = releases[0];

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Releases
                </h2>
            }
        >
            <Head title="Releases" />

            <div className="py-12">
                <div className="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                    <div className="rounded-lg bg-white p-6 shadow-sm sm:p-8">
                        <h3 className="text-lg font-semibold text-gray-900">
                            Release History
                        </h3>
                        <p className="mt-1 text-sm text-gray-500">
                            What has shipped in this system, newest first.
                            This page is visible to admins only.
                        </p>

                        <ol className="relative mt-8 space-y-10 border-l-2 border-gray-200 ps-6">
                            {releases.map((release, index) => (
                                <li key={release.version} className="relative">
                                    <span
                                        className="absolute -start-[35px] top-1.5 flex h-3 w-3 items-center justify-center rounded-full bg-indigo-600 ring-4 ring-indigo-100"
                                        aria-hidden="true"
                                    />
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="inline-flex rounded-md bg-indigo-600 px-2 py-0.5 text-xs font-semibold uppercase tracking-wider text-white">
                                            {release.version}
                                        </span>
                                        {index === 0 && (
                                            <span className="inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">
                                                Latest
                                            </span>
                                        )}
                                        <time className="text-xs text-gray-400">
                                            {release.date}
                                        </time>
                                    </div>
                                    <h4 className="mt-2 text-base font-semibold text-gray-900">
                                        {release.title}
                                    </h4>
                                    <p className="mt-1 text-sm leading-relaxed text-gray-600">
                                        {release.summary}
                                    </p>
                                    {release.features.length > 0 && (
                                        <ul className="mt-3 space-y-1.5">
                                            {release.features.map(
                                                (feature) => (
                                                    <li
                                                        key={feature}
                                                        className="flex items-start gap-2 text-sm text-gray-700"
                                                    >
                                                        <CheckIcon />
                                                        <span>{feature}</span>
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    )}
                                </li>
                            ))}
                        </ol>

                        {latest && releases.length > 1 && (
                            <p className="mt-8 text-xs text-gray-400">
                                v{latest.version.replace('v', '')} is the
                                current build.
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
