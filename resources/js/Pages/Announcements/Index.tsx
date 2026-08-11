import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, router, useForm } from '@inertiajs/react';
import { Announcement, AnnouncementAudience } from '@/types';

interface IndexProps {
    announcements: Announcement[];
    audiences: AnnouncementAudience[];
}

const audienceBadge: Record<AnnouncementAudience, string> = {
    all: 'bg-indigo-100 text-indigo-700',
    students: 'bg-emerald-100 text-emerald-700',
    parents: 'bg-amber-100 text-amber-700',
    teachers: 'bg-sky-100 text-sky-700',
};

export default function Index({ announcements, audiences }: IndexProps) {
    const { data, setData, post, processing, errors, reset } = useForm<{
        title: string;
        body: string;
        audience: AnnouncementAudience;
        publish: boolean;
    }>({
        title: '',
        body: '',
        audience: 'all',
        publish: true,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post(route('announcements.store'), {
            preserveScroll: true,
            onSuccess: () => reset('title', 'body'),
        });
    };

    const remove = (announcement: Announcement) => {
        if (window.confirm(`Delete "${announcement.title}"?`)) {
            router.delete(route('announcements.destroy', announcement.id), {
                preserveScroll: true,
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Announcements
                </h2>
            }
        >
            <Head title="Announcements" />

            <div className="py-12">
                <div className="mx-auto max-w-5xl space-y-6 sm:px-6 lg:px-8">
                    <FlashMessage />

                    <form
                        onSubmit={submit}
                        className="overflow-hidden bg-white shadow-sm sm:rounded-lg"
                    >
                        <div className="border-b border-gray-200 px-6 py-4">
                            <h3 className="text-base font-semibold text-gray-900">
                                New announcement
                            </h3>
                        </div>
                        <div className="space-y-4 px-6 py-5">
                            <div>
                                <label htmlFor="title" className="block text-sm font-medium text-gray-700">
                                    Title
                                </label>
                                <input
                                    id="title"
                                    type="text"
                                    value={data.title}
                                    onChange={(e) => setData('title', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    placeholder="e.g. First day of the spring term"
                                />
                                {errors.title && (
                                    <p className="mt-1 text-xs text-red-600">{errors.title}</p>
                                )}
                            </div>
                            <div>
                                <label htmlFor="body" className="block text-sm font-medium text-gray-700">
                                    Message
                                </label>
                                <textarea
                                    id="body"
                                    rows={3}
                                    value={data.body}
                                    onChange={(e) => setData('body', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    placeholder="What should the school know?"
                                />
                                {errors.body && (
                                    <p className="mt-1 text-xs text-red-600">{errors.body}</p>
                                )}
                            </div>
                            <div className="flex flex-wrap items-center gap-6">
                                <div>
                                    <label htmlFor="audience" className="block text-sm font-medium text-gray-700">
                                        Audience
                                    </label>
                                    <select
                                        id="audience"
                                        value={data.audience}
                                        onChange={(e) =>
                                            setData('audience', e.target.value as AnnouncementAudience)
                                        }
                                        className="mt-1 block rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        {audiences.map((a) => (
                                            <option key={a} value={a}>
                                                {a.charAt(0).toUpperCase() + a.slice(1)}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <label className="mt-5 flex items-center gap-2 text-sm text-gray-700">
                                    <input
                                        type="checkbox"
                                        checked={data.publish}
                                        onChange={(e) => setData('publish', e.target.checked)}
                                        className="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    Publish immediately
                                </label>
                                <div className="ml-auto mt-5">
                                    <PrimaryButton disabled={processing}>
                                        {data.publish ? 'Publish' : 'Save draft'}
                                    </PrimaryButton>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div className="space-y-3">
                        {announcements.length === 0 && (
                            <p className="rounded-lg bg-white p-10 text-center text-sm text-gray-500 shadow-sm">
                                No announcements yet.
                            </p>
                        )}
                        {announcements.map((announcement) => (
                            <div
                                key={announcement.id}
                                className="rounded-lg bg-white p-6 shadow-sm"
                            >
                                <div className="flex flex-wrap items-center gap-2">
                                    <h4 className="text-sm font-semibold text-gray-900">
                                        {announcement.title}
                                    </h4>
                                    <span className={`rounded-full px-2.5 py-0.5 text-xs font-medium ${audienceBadge[announcement.audience]}`}>
                                        {announcement.audience}
                                    </span>
                                    {!announcement.published_at && (
                                        <span className="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-500">
                                            Draft
                                        </span>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => remove(announcement)}
                                        className="ml-auto rounded-md px-2 py-1 text-xs font-medium text-red-600 transition hover:bg-red-50"
                                    >
                                        Delete
                                    </button>
                                </div>
                                <p className="mt-2 whitespace-pre-wrap text-sm text-gray-700">
                                    {announcement.body}
                                </p>
                                <p className="mt-2 text-xs text-gray-400">
                                    {announcement.author?.name ?? '—'} ·{' '}
                                    {announcement.published_at
                                        ? new Date(announcement.published_at).toLocaleString()
                                        : 'not published yet'}
                                </p>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
