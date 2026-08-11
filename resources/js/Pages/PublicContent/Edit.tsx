import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';
import { ReactNode, useState } from 'react';

type FormData = Record<string, string | boolean | string[]>;

interface EditProps {
    settings: FormData;
}

const asString = (v: unknown): string => (typeof v === 'string' ? v : v ? '' : '');
const asBool = (v: unknown): boolean => v === true || v === '1' || v === 1;

const ORDER_SECTIONS = ['hero', 'explore', 'stats', 'cta'] as const;

const SECTION_LABELS: Record<string, string> = {
    hero: 'Hero',
    explore: 'Explore section',
    stats: 'Statistics band',
    cta: 'Closing call-to-action',
};

/**
 * Normalize a stored order (CSV string or array) into a sanitized array of
 * the known sections, deduplicated, hero pinned first.
 */
const asOrder = (v: unknown): string[] => {
    const parts = Array.isArray(v) ? v : String(v ?? '').split(',');
    const seen = new Set<string>();
    const out: string[] = [];
    for (const part of parts) {
        const s = String(part).trim();
        if ((ORDER_SECTIONS as readonly string[]).includes(s) && !seen.has(s)) {
            seen.add(s);
            out.push(s);
        }
    }
    if (out.length === 0) {
        return [...ORDER_SECTIONS];
    }
    // The hero always leads the homepage — same rule as the server.
    return ['hero', ...out.filter((s) => s !== 'hero')];
};

/**
 * Drag-and-drop reorderer for the welcome page sections. The hero is pinned
 * first (it carries the floating nav and full-screen media); the remaining
 * sections can be dragged or nudged with the arrow buttons.
 */
function SectionOrderList({
    value,
    onChange,
}: {
    value: string[];
    onChange: (next: string[]) => void;
}) {
    const [dragIndex, setDragIndex] = useState<number | null>(null);
    const [overIndex, setOverIndex] = useState<number | null>(null);

    const hero = value.filter((s) => s === 'hero');
    const rest = value.filter((s) => s !== 'hero');

    const move = (from: number, to: number) => {
        if (from < 0 || from >= rest.length || to < 0 || to >= rest.length) return;
        const next = [...rest];
        const [item] = next.splice(from, 1);
        next.splice(to, 0, item);
        onChange([...hero, ...next]);
    };

    return (
        <div className="space-y-2">
            {hero.length > 0 && (
                <div className="flex cursor-default items-center gap-3 rounded-xl border border-gray-200 bg-gray-100/60 px-4 py-3">
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.5"
                        strokeLinecap="round"
                        className="h-5 w-5 shrink-0 text-gray-400"
                        aria-hidden="true"
                    >
                        <circle cx="9" cy="6" r="1" fill="currentColor" />
                        <circle cx="15" cy="6" r="1" fill="currentColor" />
                        <circle cx="9" cy="12" r="1" fill="currentColor" />
                        <circle cx="15" cy="12" r="1" fill="currentColor" />
                        <circle cx="9" cy="18" r="1" fill="currentColor" />
                        <circle cx="15" cy="18" r="1" fill="currentColor" />
                    </svg>
                    <span className="flex-1 text-sm font-medium text-gray-800">
                        {SECTION_LABELS.hero}
                    </span>
                    <span className="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-gray-500 shadow-sm">
                        Always first
                    </span>
                </div>
            )}

            {rest.map((key, index) => (
                <div
                    key={key}
                    draggable
                    onDragStart={(e) => {
                        setDragIndex(index);
                        e.dataTransfer.effectAllowed = 'move';
                    }}
                    onDragOver={(e) => {
                        e.preventDefault();
                        if (dragIndex !== null && dragIndex !== index) setOverIndex(index);
                    }}
                    onDragLeave={(e) => {
                        if (!e.currentTarget.contains(e.relatedTarget as Node)) {
                            setOverIndex(null);
                        }
                    }}
                    onDrop={(e) => {
                        e.preventDefault();
                        if (dragIndex !== null && dragIndex !== index) move(dragIndex, index);
                        setDragIndex(null);
                        setOverIndex(null);
                    }}
                    onDragEnd={() => {
                        setDragIndex(null);
                        setOverIndex(null);
                    }}
                    className={`flex cursor-grab items-center gap-3 rounded-xl border px-4 py-3 transition active:cursor-grabbing ${
                        dragIndex === index
                            ? 'border-indigo-400 bg-indigo-50'
                            : overIndex === index
                              ? 'border-indigo-400 ring-2 ring-indigo-200'
                              : 'border-gray-200 bg-gray-50 hover:bg-gray-100'
                    }`}
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.5"
                        strokeLinecap="round"
                        className="h-5 w-5 shrink-0 text-gray-400"
                        aria-hidden="true"
                    >
                        <circle cx="9" cy="6" r="1" fill="currentColor" />
                        <circle cx="15" cy="6" r="1" fill="currentColor" />
                        <circle cx="9" cy="12" r="1" fill="currentColor" />
                        <circle cx="15" cy="12" r="1" fill="currentColor" />
                        <circle cx="9" cy="18" r="1" fill="currentColor" />
                        <circle cx="15" cy="18" r="1" fill="currentColor" />
                    </svg>
                    <span className="flex-1 text-sm font-medium text-gray-800">
                        {SECTION_LABELS[key]}
                    </span>
                    <button
                        type="button"
                        onClick={() => move(index, index - 1)}
                        disabled={index === 0}
                        aria-label={`Move ${SECTION_LABELS[key]} up`}
                        className="rounded-md p-1.5 text-gray-500 transition hover:bg-white hover:text-gray-800 disabled:cursor-not-allowed disabled:opacity-30"
                    >
                        <svg viewBox="0 0 20 20" fill="currentColor" className="h-4 w-4" aria-hidden="true">
                            <path d="M10 4l6 6H4l6-6z" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        onClick={() => move(index, index + 1)}
                        disabled={index === rest.length - 1}
                        aria-label={`Move ${SECTION_LABELS[key]} down`}
                        className="rounded-md p-1.5 text-gray-500 transition hover:bg-white hover:text-gray-800 disabled:cursor-not-allowed disabled:opacity-30"
                    >
                        <svg viewBox="0 0 20 20" fill="currentColor" className="h-4 w-4" aria-hidden="true">
                            <path d="M10 16l-6-6h12l-6 6z" />
                        </svg>
                    </button>
                </div>
            ))}

            <p className="pt-1 text-xs text-gray-500">
                Drag the rows or use the arrows to reorder what follows the hero on the
                homepage. Hidden sections (see toggles above) keep their position but are
                skipped on the live site.
            </p>
        </div>
    );
}

export default function Edit({ settings }: EditProps) {
    const { data, setData, put, processing, errors } = useForm<FormData>({
        ...settings,
        // Normalize stored '1'/'0' strings to real booleans for the toggles.
        show_hero_stats: asBool(settings.show_hero_stats),
        show_explore_section: asBool(settings.show_explore_section),
        show_stats_band: asBool(settings.show_stats_band),
        show_cta_band: asBool(settings.show_cta_band),
        // The stored CSV becomes a real array for the drag-and-drop reorderer.
        welcome_section_order: asOrder(settings.welcome_section_order),
    });

    // Which language's copy is being edited right now.
    const [tab, setTab] = useState<'en' | 'ar'>('en');

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(route('public-content.update'));
    };

    // Resolve a base copy key to the active tab's stored key.
    const k = (key: string): string => (tab === 'ar' ? `${key}_ar` : key);

    const field = (
        key: string,
        label: string,
        opts: { textarea?: boolean; placeholder?: string; hint?: string; half?: boolean } = {},
    ) => {
        const resolved = k(key);
        const fullLabel = tab === 'ar' ? `${label} — عربي` : label;
        return (
            <div className={opts.half ? '' : 'sm:col-span-2'}>
                <InputLabel htmlFor={resolved} value={fullLabel} />
                {opts.textarea ? (
                    <textarea
                        id={resolved}
                        value={asString(data[resolved])}
                        onChange={(e) => setData(resolved, e.target.value)}
                        rows={3}
                        placeholder={opts.placeholder}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                ) : (
                    <TextInput
                        id={resolved}
                        type="text"
                        value={asString(data[resolved])}
                        onChange={(e) => setData(resolved, e.target.value)}
                        className="mt-1 block w-full"
                        placeholder={opts.placeholder}
                    />
                )}
                {opts.hint && <p className="mt-1 text-xs text-gray-500">{opts.hint}</p>}
                <InputError message={errors[resolved]} className="mt-2" />
            </div>
        );
    };

    const toggle = (key: string, label: string, description: string) => {
        const on = asBool(data[key]);
        return (
            <button
                type="button"
                onClick={() => setData(key, !on)}
                aria-pressed={on}
                className="flex w-full items-center justify-between gap-4 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-start transition hover:bg-gray-100"
            >
                <span>
                    <span className="block text-sm font-medium text-gray-800">{label}</span>
                    <span className="mt-0.5 block text-xs text-gray-500">{description}</span>
                </span>
                <span
                    aria-hidden="true"
                    className={`relative h-6 w-11 shrink-0 rounded-full transition ${
                        on ? 'bg-indigo-600' : 'bg-gray-300'
                    }`}
                >
                    <span
                        className={`absolute start-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform ${
                            on ? 'translate-x-5 rtl:-translate-x-5' : ''
                        }`}
                    />
                </span>
            </button>
        );
    };

    const card = (title: string, description: string, children: ReactNode) => (
        <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
            <h3 className="text-lg font-semibold text-gray-900">{title}</h3>
            <p className="mt-1 text-sm text-gray-500">{description}</p>
            <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">{children}</div>
        </div>
    );

    const langTabs = (
        <div className="flex items-center gap-3">
            <div className="flex rounded-full border border-gray-200 bg-gray-100 p-1">
                {(['en', 'ar'] as const).map((lang) => (
                    <button
                        key={lang}
                        type="button"
                        onClick={() => setTab(lang)}
                        aria-pressed={tab === lang}
                        className={`rounded-full px-5 py-1.5 text-sm font-semibold transition ${
                            tab === lang
                                ? 'bg-white text-gray-900 shadow-sm'
                                : 'text-gray-500 hover:text-gray-800'
                        }`}
                    >
                        {lang === 'en' ? 'English' : 'العربية'}
                    </button>
                ))}
            </div>
            <p className="text-xs text-gray-500">
                Edit the {tab === 'en' ? 'English' : 'Arabic'} copy. Visitors switch
                languages from the website nav — both are saved with one click.
            </p>
        </div>
    );

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between gap-4">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Public Content
                    </h2>
                    <Link
                        href={route('welcome')}
                        target="_blank"
                        className="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50"
                    >
                        View live site ↗
                    </Link>
                </div>
            }
        >
            <Head title="Public Content" />

            <div className="py-12">
                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="mb-6 rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                        Every word on the public website is editable here in both{' '}
                        <strong>English</strong> and <strong>العربية</strong> — changes apply
                        instantly, no rebuild needed. Colors, logo, hero media, the school
                        identity and the default language live in the{' '}
                        <Link href={route('theme.edit')} className="font-semibold underline">
                            Theme Manager
                        </Link>
                        .
                    </div>

                    <form onSubmit={submit} className="space-y-6">
                        {/* Section visibility */}
                        <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                            <h3 className="text-lg font-semibold text-gray-900">Section Visibility</h3>
                            <p className="mt-1 text-sm text-gray-500">
                                Show or hide whole sections of the public site.
                            </p>
                            <div className="mt-6 grid grid-cols-1 gap-3 lg:grid-cols-2">
                                {toggle(
                                    'show_hero_stats',
                                    'Hero floating statistics',
                                    'The three numbers floating over the welcome hero.',
                                )}
                                {toggle(
                                    'show_explore_section',
                                    'Explore section (welcome)',
                                    'The About / Programs / Contact cards on the homepage.',
                                )}
                                {toggle(
                                    'show_stats_band',
                                    'Statistics band',
                                    'The numbers strip on the About and Programs pages.',
                                )}
                                {toggle(
                                    'show_cta_band',
                                    'Closing call-to-action',
                                    'The “Ready to join…” band above the footer.',
                                )}
                            </div>
                        </div>

                        {/* Welcome page order */}
                        <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                            <h3 className="text-lg font-semibold text-gray-900">
                                Welcome Page Order
                            </h3>
                            <p className="mt-1 text-sm text-gray-500">
                                Drag to reorder the homepage sections below the hero — the
                                stats band and call-to-action can now appear on the welcome
                                page in any position.
                            </p>
                            <div className="mt-6">
                                <SectionOrderList
                                    value={asOrder(data.welcome_section_order)}
                                    onChange={(next) => setData('welcome_section_order', next)}
                                />
                            </div>
                        </div>

                        {langTabs}

                        {card(
                            'Welcome — Explore Section',
                            'The homepage block under the hero. The giant headline words and hero description are edited in the Theme Manager.',
                            <>
                                {field('explore_eyebrow', 'Section eyebrow', { half: true, placeholder: 'Explore' })}
                                {field('explore_heading', 'Section heading', { half: true, placeholder: 'Everything you need to know' })}
                                {field('explore_description', 'Section description', { textarea: true })}

                                {field('explore_card_1_eyebrow', 'Card 1 — eyebrow', { half: true, placeholder: 'About' })}
                                {field('explore_card_1_title', 'Card 1 — title', { half: true, placeholder: 'Our story' })}
                                {field('explore_card_1_body', 'Card 1 — body', { textarea: true })}

                                {field('explore_card_2_eyebrow', 'Card 2 — eyebrow', { half: true, placeholder: 'Programs' })}
                                {field('explore_card_2_title', 'Card 2 — title', { half: true, placeholder: 'Grade levels' })}
                                {field('explore_card_2_body', 'Card 2 — body', { textarea: true })}

                                {field('explore_card_3_eyebrow', 'Card 3 — eyebrow', { half: true, placeholder: 'Contact' })}
                                {field('explore_card_3_title', 'Card 3 — title', { half: true, placeholder: 'Start your journey' })}
                                {field('explore_card_3_body', 'Card 3 — body', { textarea: true })}
                            </>,
                        )}

                        {card(
                            'About Page',
                            'The page hero, the “Why choose us” intro and the three feature cards.',
                            <>
                                {field('about_eyebrow', 'Hero eyebrow', { half: true, placeholder: 'About' })}
                                {field('about_heading', 'Hero heading', { half: true, placeholder: 'Shaping tomorrow, today' })}
                                {field('about_description', 'Hero description', { textarea: true })}

                                {field('about_why_eyebrow', 'Why-choose-us eyebrow', { half: true, placeholder: 'Why choose us' })}
                                {field('about_why_heading', 'Why-choose-us heading', { half: true, placeholder: 'A place to thrive' })}
                                {field('about_why_description', 'Why-choose-us description', { textarea: true })}

                                {field('about_feature_1_title', 'Feature 1 — title', { half: true, placeholder: 'Strong Academics' })}
                                {field('about_feature_1_body', 'Feature 1 — body', { textarea: true })}
                                {field('about_feature_2_title', 'Feature 2 — title', { half: true, placeholder: 'Caring Community' })}
                                {field('about_feature_2_body', 'Feature 2 — body', { textarea: true })}
                                {field('about_feature_3_title', 'Feature 3 — title', { half: true, placeholder: 'Proven Excellence' })}
                                {field('about_feature_3_body', 'Feature 3 — body', { textarea: true })}
                            </>,
                        )}

                        {card(
                            'Programs Page',
                            'The page hero, the intro above the grade-level cards and the section headings on each grade\'s detail page. The {grade} token is replaced with the grade name automatically. The cards themselves list live class data.',
                            <>
                                {field('programs_eyebrow', 'Page eyebrow', { half: true, placeholder: 'Programs' })}
                                {field('programs_heading', 'Page heading', { half: true, placeholder: 'Grade Levels' })}
                                {field('programs_description', 'Page description', { textarea: true })}
                                {field('program_detail_classes_eyebrow', 'Grade page — classes eyebrow', { half: true, placeholder: 'Classes' })}
                                {field('program_detail_classes_heading', 'Grade page — classes heading', { half: true, placeholder: 'The {grade} classrooms', hint: 'Use {grade} to insert the grade name.' })}
                                {field('program_detail_subjects_eyebrow', 'Grade page — subjects eyebrow', { half: true, placeholder: 'Subjects' })}
                                {field('program_detail_subjects_heading', 'Grade page — subjects heading', { half: true, placeholder: 'What is taught', hint: 'Use {grade} to insert the grade name.' })}
                            </>,
                        )}

                        {card(
                            'Contact Page',
                            'The page hero and the intro beside the enrollment form. The form fields are fixed.',
                            <>
                                {field('contact_eyebrow', 'Page eyebrow', { half: true, placeholder: 'Contact' })}
                                {field('contact_heading', 'Page heading', { half: true, placeholder: 'Start your journey' })}
                                {field('contact_description', 'Page description', { textarea: true })}
                                {field('contact_block_heading', 'Intro heading', { half: true, placeholder: 'We would love to hear from you' })}
                                {field('contact_block_body', 'Intro body', { textarea: true })}
                            </>,
                        )}

                        {card(
                            'Closing Call-To-Action',
                            'The band above the footer on About, Programs and program pages. The {school_name} token is replaced with the school name automatically.',
                            <>
                                {field('cta_eyebrow', 'Eyebrow', { half: true, placeholder: 'Begin the journey' })}
                                {field('cta_heading', 'Heading', { half: true, placeholder: 'Ready to join {school_name}?', hint: 'Use {school_name} to insert the school name.' })}
                                {field('cta_body', 'Body', { textarea: true })}
                            </>,
                        )}

                        {card(
                            'Footer',
                            'The school intro paragraph and the column headings at the bottom of every page.',
                            <>
                                {field('footer_about', 'About the school', { textarea: true })}
                                {field('footer_explore_label', 'Links column heading', { half: true, placeholder: 'Explore' })}
                                {field('footer_contact_label', 'Contact column heading', { half: true, placeholder: 'Get in touch' })}
                            </>,
                        )}

                        {card(
                            'Navigation & Form Labels',
                            'The small buttons, cues and the contact-form field labels across the public site.',
                            <>
                                {field('learn_more', 'Learn-more button', { half: true, placeholder: 'Learn more' })}
                                {field('back_to_home', 'Back-to-home link', { half: true, placeholder: 'Back to home' })}
                                {field('all_programs', 'All-programs link', { half: true, placeholder: 'All programs' })}
                                {field('view_program', 'View-program button', { half: true, placeholder: 'View program' })}
                                {field('scroll_cue', 'Hero scroll cue', { half: true, placeholder: 'Scroll' })}
                                {field('curriculum_coming_soon', 'No-curriculum note', { half: true, placeholder: 'Curriculum details coming soon.' })}
                                {field('to_be_assigned', 'Unassigned teacher note', { half: true, placeholder: 'To be assigned' })}
                                {field('program_detail_intro', 'Grade page intro', { half: true, placeholder: 'The {count} classes running this year…', hint: 'Use {count} and {grade} tokens.' })}
                                {field('form_name', 'Form — name label', { half: true, placeholder: 'Full name' })}
                                {field('form_email', 'Form — email label', { half: true, placeholder: 'Email' })}
                                {field('form_phone', 'Form — phone label', { half: true, placeholder: 'Phone' })}
                                {field('form_grade', 'Form — grade label', { half: true, placeholder: 'Grade level' })}
                                {field('form_message', 'Form — message label', { half: true, placeholder: 'Message' })}
                            </>,
                        )}

                        <div className="flex items-center justify-end gap-4">
                            <PrimaryButton disabled={processing}>Save Content</PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
