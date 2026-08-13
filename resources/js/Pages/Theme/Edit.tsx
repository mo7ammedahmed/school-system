import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, useForm } from '@inertiajs/react';
import { ChangeEvent } from 'react';

interface Settings {
    school_name: string;
    school_tagline: string;
    school_phone: string;
    school_email: string;
    school_address: string;
    vat_registration_number: string;
    vat_rate: string;
    meta_description: string;
    meta_keywords: string;
    primary_color: string;
    secondary_color: string;
    accent_color: string;
    welcome_headline_1: string;
    welcome_headline_2: string;
    welcome_headline_3: string;
    welcome_description: string;
    stat_students_value: string;
    stat_students_label: string;
    stat_years_value: string;
    stat_years_label: string;
    stat_pass_rate_value: string;
    stat_pass_rate_label: string;
    cta_text: string;
    // Language + Arabic twins.
    site_language: string;
    school_name_ar: string;
    school_tagline_ar: string;
    welcome_headline_1_ar: string;
    welcome_headline_2_ar: string;
    welcome_headline_3_ar: string;
    welcome_description_ar: string;
    stat_students_label_ar: string;
    stat_years_label_ar: string;
    stat_pass_rate_label_ar: string;
    cta_text_ar: string;
    meta_description_ar: string;
    meta_keywords_ar: string;
}

interface EditProps {
    settings: Settings;
    assetUrls: {
        logo_path: string | null;
        hero_image_path: string | null;
        hero_video_path: string | null;
    };
}

export default function Edit({ settings, assetUrls }: EditProps) {
    const { data, setData, put, processing, errors } = useForm<Settings & Record<string, string | File>>({
        school_name: settings.school_name ?? '',
        school_tagline: settings.school_tagline ?? '',
        school_phone: settings.school_phone ?? '',
        school_email: settings.school_email ?? '',
        school_address: settings.school_address ?? '',
        vat_registration_number: settings.vat_registration_number ?? '',
        vat_rate: settings.vat_rate ?? '15',
        meta_description: settings.meta_description ?? '',
        meta_keywords: settings.meta_keywords ?? '',
        primary_color: settings.primary_color ?? '#3b82f6',
        secondary_color: settings.secondary_color ?? '#10b981',
        accent_color: settings.accent_color ?? '#f59e0b',
        welcome_headline_1: settings.welcome_headline_1 ?? '',
        welcome_headline_2: settings.welcome_headline_2 ?? '',
        welcome_headline_3: settings.welcome_headline_3 ?? '',
        welcome_description: settings.welcome_description ?? '',
        stat_students_value: settings.stat_students_value ?? '',
        stat_students_label: settings.stat_students_label ?? '',
        stat_years_value: settings.stat_years_value ?? '',
        stat_years_label: settings.stat_years_label ?? '',
        stat_pass_rate_value: settings.stat_pass_rate_value ?? '',
        stat_pass_rate_label: settings.stat_pass_rate_label ?? '',
        cta_text: settings.cta_text ?? '',
        site_language: settings.site_language ?? '',
        school_name_ar: settings.school_name_ar ?? '',
        school_tagline_ar: settings.school_tagline_ar ?? '',
        welcome_headline_1_ar: settings.welcome_headline_1_ar ?? '',
        welcome_headline_2_ar: settings.welcome_headline_2_ar ?? '',
        welcome_headline_3_ar: settings.welcome_headline_3_ar ?? '',
        welcome_description_ar: settings.welcome_description_ar ?? '',
        stat_students_label_ar: settings.stat_students_label_ar ?? '',
        stat_years_label_ar: settings.stat_years_label_ar ?? '',
        stat_pass_rate_label_ar: settings.stat_pass_rate_label_ar ?? '',
        cta_text_ar: settings.cta_text_ar ?? '',
        meta_description_ar: settings.meta_description_ar ?? '',
        meta_keywords_ar: settings.meta_keywords_ar ?? '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(route('theme.update'));
    };

    const handleFile = (
        e: ChangeEvent<HTMLInputElement>,
        key: 'logo' | 'hero_image' | 'hero_video',
    ) => {
        const file = e.target.files?.[0];
        if (file) {
            setData(key, file);
        }
    };

    const colorField = (key: 'primary_color' | 'secondary_color' | 'accent_color', label: string) => (
        <div>
            <InputLabel value={label} />
            <div className="mt-1 flex items-center gap-3">
                <input
                    type="color"
                    value={data[key]}
                    onChange={(e) => setData(key, e.target.value)}
                    className="h-10 w-16 cursor-pointer rounded-md border border-gray-300 bg-white p-1"
                />
                <TextInput
                    type="text"
                    value={data[key]}
                    onChange={(e) => setData(key, e.target.value)}
                    className="w-32"
                />
            </div>
            <InputError message={errors[key]} className="mt-2" />
        </div>
    );

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Theme Manager
                </h2>
            }
        >
            <Head title="Theme Manager" />

            <div className="py-12">
                <div className="mx-auto max-w-4xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <form onSubmit={submit} className="space-y-6">
                        {/* Colors */}
                        <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                            <h3 className="mb-4 text-lg font-semibold text-gray-900">
                                Colors
                            </h3>
                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                                {colorField('primary_color', 'Primary Color')}
                                {colorField('secondary_color', 'Secondary Color')}
                                {colorField('accent_color', 'Accent Color')}
                            </div>
                        </div>

                        {/* School identity */}
                        <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                            <h3 className="mb-4 text-lg font-semibold text-gray-900">
                                School Identity
                            </h3>

                            <div className="mb-6">
                                <InputLabel htmlFor="site_language" value="Default Language" />
                                <select
                                    id="site_language"
                                    value={data.site_language}
                                    onChange={(e) => setData('site_language', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Auto (detect from content)</option>
                                    <option value="en">English</option>
                                    <option value="ar">العربية (Arabic)</option>
                                </select>
                                <p className="mt-1 text-xs text-gray-500">
                                    The language new visitors see first — everyone can still
                                    switch from the website nav. Auto detects Arabic from the
                                    headline content (the original behavior).
                                </p>
                                <InputError message={errors.site_language} className="mt-2" />
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel htmlFor="school_name" value="School Name" />
                                    <TextInput
                                        id="school_name"
                                        type="text"
                                        value={data.school_name}
                                        onChange={(e) => setData('school_name', e.target.value)}
                                        className="mt-1 block w-full"
                                    />
                                    <InputError message={errors.school_name} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="school_tagline" value="Tagline" />
                                    <TextInput
                                        id="school_tagline"
                                        type="text"
                                        value={data.school_tagline}
                                        onChange={(e) => setData('school_tagline', e.target.value)}
                                        className="mt-1 block w-full"
                                    />
                                </div>
                            </div>

                            <div className="mt-6 border-t border-gray-100 pt-6">
                                <h4 className="mb-3 text-sm font-semibold text-gray-700">
                                    Arabic (العربية)
                                </h4>
                                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                    <div>
                                        <InputLabel htmlFor="school_name_ar" value="School Name — عربي" />
                                        <TextInput
                                            id="school_name_ar"
                                            type="text"
                                            value={data.school_name_ar}
                                            onChange={(e) => setData('school_name_ar', e.target.value)}
                                            className="mt-1 block w-full"
                                            placeholder="مدرسة النور"
                                        />
                                    </div>
                                    <div>
                                        <InputLabel htmlFor="school_tagline_ar" value="Tagline — عربي" />
                                        <TextInput
                                            id="school_tagline_ar"
                                            type="text"
                                            value={data.school_tagline_ar}
                                            onChange={(e) => setData('school_tagline_ar', e.target.value)}
                                            className="mt-1 block w-full"
                                            placeholder="نصنع الغد اليوم"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div className="mt-6">
                                <h4 className="mb-3 text-sm font-semibold text-gray-700">
                                    Contact Details (shown on invoices)
                                </h4>
                                <div className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                                    <div>
                                        <InputLabel htmlFor="school_phone" value="Phone" />
                                        <TextInput
                                            id="school_phone"
                                            type="tel"
                                            value={data.school_phone}
                                            onChange={(e) =>
                                                setData('school_phone', e.target.value)
                                            }
                                            className="mt-1 block w-full"
                                            placeholder="+966 55 000 0000"
                                        />
                                    </div>
                                    <div>
                                        <InputLabel htmlFor="school_email" value="Email" />
                                        <TextInput
                                            id="school_email"
                                            type="email"
                                            value={data.school_email}
                                            onChange={(e) =>
                                                setData('school_email', e.target.value)
                                            }
                                            className="mt-1 block w-full"
                                            placeholder="office@school.com"
                                        />
                                        <InputError message={errors.school_email} className="mt-2" />
                                    </div>
                                    <div>
                                        <InputLabel htmlFor="school_address" value="Address" />
                                        <TextInput
                                            id="school_address"
                                            type="text"
                                            value={data.school_address}
                                            onChange={(e) =>
                                                setData('school_address', e.target.value)
                                            }
                                            className="mt-1 block w-full"
                                            placeholder="123 Education St, Riyadh"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div className="mt-6">
                                <h4 className="mb-3 text-sm font-semibold text-gray-700">
                                    ZATCA E-Invoicing (QR on invoices)
                                </h4>
                                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                    <div>
                                        <InputLabel htmlFor="vat_registration_number" value="VAT Registration Number" />
                                        <TextInput
                                            id="vat_registration_number"
                                            type="text"
                                            value={data.vat_registration_number}
                                            onChange={(e) =>
                                                setData('vat_registration_number', e.target.value)
                                            }
                                            className="mt-1 block w-full"
                                            placeholder="300000000000003"
                                        />
                                        <p className="mt-1 text-xs text-gray-500">
                                            Leave empty to hide the QR code on invoices.
                                        </p>
                                    </div>
                                    <div>
                                        <InputLabel htmlFor="vat_rate" value="VAT Rate (%) — amount is VAT-inclusive" />
                                        <TextInput
                                            id="vat_rate"
                                            type="number"
                                            min={0}
                                            max={100}
                                            step="0.01"
                                            value={data.vat_rate}
                                            onChange={(e) =>
                                                setData('vat_rate', e.target.value)
                                            }
                                            className="mt-1 block w-full"
                                            placeholder="15"
                                        />
                                        <p className="mt-1 text-xs text-gray-500">
                                            Type 0 for VAT-exempt (e.g. education services).
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div className="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel htmlFor="cta_text" value="Nav / Submit Button Label" />
                                    <TextInput
                                        id="cta_text"
                                        type="text"
                                        value={data.cta_text}
                                        onChange={(e) => setData('cta_text', e.target.value)}
                                        className="mt-1 block w-full"
                                        placeholder="Enroll Now"
                                    />
                                </div>
                                <div>
                                    <InputLabel htmlFor="cta_text_ar" value="Nav / Submit Button Label — عربي" />
                                    <TextInput
                                        id="cta_text_ar"
                                        type="text"
                                        value={data.cta_text_ar}
                                        onChange={(e) => setData('cta_text_ar', e.target.value)}
                                        className="mt-1 block w-full"
                                        placeholder="سجّل الآن"
                                    />
                                </div>
                            </div>

                            <div className="mt-6">
                                <InputLabel value="Logo" />
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/svg+xml,image/webp"
                                    onChange={(e) => handleFile(e, 'logo')}
                                    className="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                                />
                                {assetUrls.logo_path && (
                                    <img
                                        src={assetUrls.logo_path}
                                        alt="Current logo"
                                        className="mt-3 h-12 w-auto"
                                    />
                                )}
                                <InputError message={errors.logo} className="mt-2" />
                            </div>
                        </div>

                        {/* Search engine (SEO) */}
                        <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                            <h3 className="mb-4 text-lg font-semibold text-gray-900">
                                Search Engine (SEO)
                            </h3>
                            <div>
                                <InputLabel
                                    htmlFor="meta_description"
                                    value="Meta Description"
                                />
                                <textarea
                                    id="meta_description"
                                    value={data.meta_description}
                                    onChange={(e) =>
                                        setData('meta_description', e.target.value)
                                    }
                                    rows={3}
                                    placeholder="Shown under the link in search results and when the site is shared."
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <InputError message={errors.meta_description} className="mt-2" />
                            </div>

                            <div className="mt-6">
                                <InputLabel htmlFor="meta_keywords" value="Meta Keywords" />
                                <TextInput
                                    id="meta_keywords"
                                    type="text"
                                    value={data.meta_keywords}
                                    onChange={(e) =>
                                        setData('meta_keywords', e.target.value)
                                    }
                                    className="mt-1 block w-full"
                                    placeholder="school, education, enrollment, learning"
                                />
                                <InputError message={errors.meta_keywords} className="mt-2" />
                            </div>

                            <div className="mt-6 border-t border-gray-100 pt-6">
                                <h4 className="mb-3 text-sm font-semibold text-gray-700">
                                    Arabic (العربية)
                                </h4>
                                <div>
                                    <InputLabel htmlFor="meta_description_ar" value="Meta Description — عربي" />
                                    <textarea
                                        id="meta_description_ar"
                                        value={data.meta_description_ar}
                                        onChange={(e) =>
                                            setData('meta_description_ar', e.target.value)
                                        }
                                        rows={3}
                                        placeholder="بيئة محفزة يكتشف فيها كل طالب إمكاناته."
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div className="mt-6">
                                    <InputLabel htmlFor="meta_keywords_ar" value="Meta Keywords — عربي" />
                                    <TextInput
                                        id="meta_keywords_ar"
                                        type="text"
                                        value={data.meta_keywords_ar}
                                        onChange={(e) =>
                                            setData('meta_keywords_ar', e.target.value)
                                        }
                                        className="mt-1 block w-full"
                                        placeholder="مدرسة، تعليم، تسجيل، تعلّم"
                                    />
                                </div>
                            </div>
                        </div>

                        {/* Welcome hero copy */}
                        <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                            <h3 className="mb-4 text-lg font-semibold text-gray-900">
                                Welcome Page
                            </h3>
                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                                {(['welcome_headline_1', 'welcome_headline_2', 'welcome_headline_3'] as const).map(
                                    (key, i) => (
                                        <div key={key}>
                                            <InputLabel htmlFor={key} value={`Headline Word ${i + 1}`} />
                                            <TextInput
                                                id={key}
                                                type="text"
                                                value={data[key]}
                                                onChange={(e) => setData(key, e.target.value)}
                                                className="mt-1 block w-full"
                                            />
                                        </div>
                                    ),
                                )}
                            </div>

                            <div className="mt-6">
                                <InputLabel htmlFor="welcome_description" value="Description" />
                                <textarea
                                    id="welcome_description"
                                    value={data.welcome_description}
                                    onChange={(e) => setData('welcome_description', e.target.value)}
                                    rows={3}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>

                            <div className="mt-6 border-t border-gray-100 pt-6">
                                <h4 className="mb-3 text-sm font-semibold text-gray-700">
                                    Arabic (العربية)
                                </h4>
                                <div className="grid grid-cols-1 gap-6 sm:grid-cols-3">
                                    {(['welcome_headline_1_ar', 'welcome_headline_2_ar', 'welcome_headline_3_ar'] as const).map(
                                        (key, i) => (
                                            <div key={key}>
                                                <InputLabel htmlFor={key} value={`Headline Word ${i + 1} — عربي`} />
                                                <TextInput
                                                    id={key}
                                                    type="text"
                                                    value={data[key]}
                                                    onChange={(e) => setData(key, e.target.value)}
                                                    className="mt-1 block w-full"
                                                    placeholder={['التعلم', 'بلا', 'حدود'][i]}
                                                />
                                            </div>
                                        ),
                                    )}
                                </div>
                                <div className="mt-6">
                                    <InputLabel htmlFor="welcome_description_ar" value="Description — عربي" />
                                    <textarea
                                        id="welcome_description_ar"
                                        value={data.welcome_description_ar}
                                        onChange={(e) => setData('welcome_description_ar', e.target.value)}
                                        rows={3}
                                        placeholder="بيئة محفزة يكتشف فيها كل طالب إمكاناته."
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                            </div>

                            <div className="mt-6">
                                <InputLabel value="Hero Background Image" />
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    onChange={(e) => handleFile(e, 'hero_image')}
                                    className="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                                />
                                {assetUrls.hero_image_path && (
                                    <img
                                        src={assetUrls.hero_image_path}
                                        alt="Current hero"
                                        className="mt-3 max-h-40 w-full rounded-md object-cover"
                                    />
                                )}
                                <InputError message={errors.hero_image} className="mt-2" />
                            </div>

                            <div className="mt-6">
                                <InputLabel value="Hero Background Video (mp4/webm, optional)" />
                                <input
                                    type="file"
                                    accept="video/mp4,video/webm,video/ogg"
                                    onChange={(e) => handleFile(e, 'hero_video')}
                                    className="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                                />
                                {assetUrls.hero_video_path && (
                                    <p className="mt-2 text-xs text-gray-500">
                                        Video uploaded — will autoplay on the welcome page.
                                    </p>
                                )}
                                <InputError message={errors.hero_video} className="mt-2" />
                            </div>
                        </div>

                        {/* Stats */}
                        <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                            <h3 className="mb-4 text-lg font-semibold text-gray-900">
                                Statistics Blocks
                            </h3>
                            {(
                                [
                                    ['stat_students_value', 'stat_students_label', 'Students'],
                                    ['stat_years_value', 'stat_years_label', 'Years'],
                                    ['stat_pass_rate_value', 'stat_pass_rate_label', 'Pass Rate'],
                                ] as const
                            ).map(([valueKey, labelKey, title]) => (
                                <div key={valueKey} className="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div className="sm:col-span-1">
                                        <InputLabel value={`${title} — Value`} />
                                        <TextInput
                                            type="text"
                                            value={data[valueKey]}
                                            onChange={(e) => setData(valueKey, e.target.value)}
                                            className="mt-1 block w-full"
                                        />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <InputLabel value={`${title} — Label`} />
                                        <TextInput
                                            type="text"
                                            value={data[labelKey]}
                                            onChange={(e) => setData(labelKey, e.target.value)}
                                            className="mt-1 block w-full"
                                        />
                                    </div>
                                </div>
                            ))}

                            <div className="mt-6 border-t border-gray-100 pt-6">
                                <h4 className="mb-3 text-sm font-semibold text-gray-700">
                                    Arabic (العربية)
                                </h4>
                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    {(
                                        [
                                            ['stat_students_label_ar', 'Students — عربي'],
                                            ['stat_years_label_ar', 'Years — عربي'],
                                            ['stat_pass_rate_label_ar', 'Pass Rate — عربي'],
                                        ] as const
                                    ).map(([key, title]) => (
                                        <div key={key}>
                                            <InputLabel value={title} />
                                            <TextInput
                                                type="text"
                                                value={data[key]}
                                                onChange={(e) => setData(key, e.target.value)}
                                                className="mt-1 block w-full"
                                            />
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>

                        <div className="flex items-center justify-end gap-4">
                            <PrimaryButton disabled={processing}>
                                Save Theme
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
