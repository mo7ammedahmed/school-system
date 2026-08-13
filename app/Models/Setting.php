<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'site_settings';

    protected $fillable = ['key', 'value'];

    public const CACHE_KEY = 'site_settings';

    /**
     * Default values for the public theme, used before any settings exist.
     */
    public const DEFAULTS = [
        'school_name' => 'Al Noor School',
        'school_tagline' => 'Shaping tomorrow, today',
        // Contact details — surfaced on the invoice document header.
        'school_phone' => '',
        'school_email' => '',
        'school_address' => '',
        // ZATCA e-invoicing — drive the simplified tax invoice QR code on the
        // invoice document. Empty registration number hides the QR block;
        // vat_rate is the percentage applied to (VAT-inclusive) tuition.
        'vat_registration_number' => '',
        'vat_rate' => '15',
        // SEO — meta description/keywords surfaced on every public page.
        'meta_description' => 'A nurturing environment where every student discovers their potential.',
        'meta_keywords' => 'school, education, enrollment, learning',
        'primary_color' => '#3b82f6',
        'secondary_color' => '#10b981',
        'accent_color' => '#d9b463',
        'welcome_headline_1' => 'Light the',
        'welcome_headline_2' => 'Path to',
        'welcome_headline_3' => 'Learning',
        'welcome_description' => 'A nurturing environment where every student discovers their potential.',
        'stat_students_value' => '+1,200',
        'stat_students_label' => 'Students',
        'stat_years_value' => '+25',
        'stat_years_label' => 'Years of Excellence',
        'stat_pass_rate_value' => '98%',
        'stat_pass_rate_label' => 'Pass Rate',
        'cta_text' => 'Enroll Now',
        // Welcome — explore section.
        'explore_eyebrow' => 'Explore',
        'explore_heading' => 'Everything you need to know',
        'explore_description' => 'Take a closer look at our story, the programs we offer and how to get in touch.',
        'explore_card_1_eyebrow' => 'About',
        'explore_card_1_title' => 'Our story',
        'explore_card_1_body' => 'The story behind our school — who we are and what we stand for.',
        'explore_card_2_eyebrow' => 'Programs',
        'explore_card_2_title' => 'Grade levels',
        'explore_card_2_body' => 'Every level taught by subject specialists in small, supported groups.',
        'explore_card_3_eyebrow' => 'Contact',
        'explore_card_3_title' => 'Start your journey',
        'explore_card_3_body' => 'Talk to admissions or send an enrollment request — we reply fast.',
        // About page.
        'about_eyebrow' => 'About',
        'about_heading' => 'Shaping tomorrow, today',
        'about_description' => 'A nurturing environment where every student discovers their potential.',
        'about_why_eyebrow' => 'Why choose us',
        'about_why_heading' => 'A place to thrive',
        'about_why_description' => 'Everything we do is built around one idea — that every child can flourish when they are known, challenged and cared for.',
        'about_feature_1_title' => 'Strong Academics',
        'about_feature_1_body' => 'A rigorous, well-rounded curriculum taught by qualified teachers who know every student by name.',
        'about_feature_2_title' => 'Caring Community',
        'about_feature_2_body' => 'A safe, welcoming environment where students are known, supported and encouraged to grow at their own pace.',
        'about_feature_3_title' => 'Proven Excellence',
        'about_feature_3_body' => 'Consistent results year after year — strong pass rates and confident, capable graduates ready for what is next.',
        // Programs page.
        'programs_eyebrow' => 'Programs',
        'programs_heading' => 'Grade Levels',
        'programs_description' => 'Every grade is taught by subject specialists in small, supported groups.',
        'program_detail_classes_eyebrow' => 'Classes',
        'program_detail_classes_heading' => 'The {grade} classrooms',
        'program_detail_subjects_eyebrow' => 'Subjects',
        'program_detail_subjects_heading' => 'What is taught',
        // Contact page.
        'contact_eyebrow' => 'Contact',
        'contact_heading' => 'Start your journey',
        'contact_description' => 'Send an enrollment request or a question and our team will get back to you shortly.',
        'contact_block_heading' => 'We would love to hear from you',
        'contact_block_body' => 'Send an enrollment request or a question and our team will get back to you shortly.',
        // Closing call-to-action band.
        'cta_eyebrow' => 'Begin the journey',
        'cta_heading' => 'Ready to join {school_name}?',
        'cta_body' => 'Reach out and our admissions team will walk you through the next steps.',
        // Footer.
        'footer_about' => 'A nurturing environment where every student discovers their potential.',
        'footer_explore_label' => 'Explore',
        'footer_contact_label' => 'Get in touch',
        // Section visibility toggles.
        'show_hero_stats' => true,
        'show_explore_section' => true,
        'show_stats_band' => true,
        'show_cta_band' => true,
        // Welcome-page section order — CSV of the content sections below the
        // hero. The hero is always first; these decide what follows it.
        'welcome_section_order' => 'hero,explore,stats,cta',
        // Public nav labels (localized with the rest of the public site).
        'nav_home' => 'Home',
        'nav_about' => 'About',
        'nav_programs' => 'Programs',
        'nav_contact' => 'Contact',
        // Small public-site labels — buttons, cues, form fields.
        'learn_more' => 'Learn more',
        'back_to_home' => 'Back to home',
        'all_programs' => 'All programs',
        'view_program' => 'View program',
        'scroll_cue' => 'Scroll',
        'curriculum_coming_soon' => 'Curriculum details coming soon.',
        'to_be_assigned' => 'To be assigned',
        'form_name' => 'Full name',
        'form_email' => 'Email',
        'form_phone' => 'Phone',
        'form_grade' => 'Grade level',
        'form_message' => 'Message',
        'program_detail_intro' => 'The {count} classes running this year, and everything taught in them.',
        // --- Arabic (العربية) twins of every public-facing copy key ---
        // The active language resolves these over the English values; the
        // visitor's choice (nav switcher → cookie) wins, then the school's
        // default site_language setting, then content auto-detection.
        'school_name_ar' => 'مدرسة النور',
        'school_tagline_ar' => 'نصنع الغد اليوم',
        'welcome_headline_1_ar' => 'النور',
        'welcome_headline_2_ar' => 'يضيء',
        'welcome_headline_3_ar' => 'طريق التعلّم',
        'welcome_description_ar' => 'بيئة محفزة يكتشف فيها كل طالب إمكاناته.',
        'cta_text_ar' => 'سجّل الآن',
        'stat_students_label_ar' => 'طالب',
        'stat_years_label_ar' => 'عاماً من التميز',
        'stat_pass_rate_label_ar' => 'نسبة النجاح',
        'meta_description_ar' => 'بيئة محفزة يكتشف فيها كل طالب إمكاناته.',
        'meta_keywords_ar' => 'مدرسة، تعليم، تسجيل، تعلّم',
        'explore_eyebrow_ar' => 'استكشف',
        'explore_heading_ar' => 'كل ما تحتاج معرفته',
        'explore_description_ar' => 'تعرّف على قصتنا، والبرامج التي نقدمها، وطرق التواصل معنا.',
        'explore_card_1_eyebrow_ar' => 'من نحن',
        'explore_card_1_title_ar' => 'قصتنا',
        'explore_card_1_body_ar' => 'قصة مدرستنا — من نحن وما نؤمن به.',
        'explore_card_2_eyebrow_ar' => 'البرامج',
        'explore_card_2_title_ar' => 'المراحل الدراسية',
        'explore_card_2_body_ar' => 'كل مرحلة تُدرَّس على يد متخصصين في مجموعات صغيرة مدعومة.',
        'explore_card_3_eyebrow_ar' => 'تواصل',
        'explore_card_3_title_ar' => 'ابدأ رحلتك',
        'explore_card_3_body_ar' => 'تحدّث مع القبول أو أرسل طلب تسجيل — نرد بسرعة.',
        'about_eyebrow_ar' => 'من نحن',
        'about_heading_ar' => 'نصنع الغد اليوم',
        'about_description_ar' => 'بيئة محفزة يكتشف فيها كل طالب إمكاناته.',
        'about_why_eyebrow_ar' => 'لماذا تختارنا',
        'about_why_heading_ar' => 'مكان للنجاح',
        'about_why_description_ar' => 'كل ما نقوم به يقوم على فكرة واحدة — أن كل طفل يمكنه أن يزدهر عندما يُعرف ويُتحدى ويُعتنى به.',
        'about_feature_1_title_ar' => 'تعليم قوي',
        'about_feature_1_body_ar' => 'منهج صارم ومتكامل يدرّسه معلمون مؤهلون يعرفون كل طالب باسمه.',
        'about_feature_2_title_ar' => 'مجتمع راعٍ',
        'about_feature_2_body_ar' => 'بيئة آمنة ومرحّبة حيث يُعرف الطلاب ويُدعمون ويُشجعون على النمو بوتيرتهم الخاصة.',
        'about_feature_3_title_ar' => 'تميّز مثبت',
        'about_feature_3_body_ar' => 'نتائج ثابتة عاماً بعد عام — نسب نجاح عالية وخريجون واثقون جاهزون للمستقبل.',
        'programs_eyebrow_ar' => 'البرامج',
        'programs_heading_ar' => 'المراحل الدراسية',
        'programs_description_ar' => 'كل مرحلة تُدرَّس على يد متخصصين في مجموعات صغيرة مدعومة.',
        'program_detail_classes_eyebrow_ar' => 'الفصول',
        'program_detail_classes_heading_ar' => 'فصول {grade}',
        'program_detail_subjects_eyebrow_ar' => 'المواد',
        'program_detail_subjects_heading_ar' => 'ما الذي يُدرَّس',
        'contact_eyebrow_ar' => 'تواصل معنا',
        'contact_heading_ar' => 'ابدأ رحلتك',
        'contact_description_ar' => 'أرسل طلب تسجيل أو سؤالاً وسيعاود فريقنا التواصل معك قريباً.',
        'contact_block_heading_ar' => 'يسعدنا أن نسمع منك',
        'contact_block_body_ar' => 'أرسل طلب تسجيل أو سؤالاً وسيعاود فريقنا التواصل معك قريباً.',
        'cta_eyebrow_ar' => 'ابدأ الرحلة',
        'cta_heading_ar' => 'جاهز للانضمام إلى {school_name}؟',
        'cta_body_ar' => 'تواصل معنا وسيرشدك فريق القبول خلال الخطوات التالية.',
        'footer_about_ar' => 'بيئة محفزة يكتشف فيها كل طالب إمكاناته.',
        'footer_explore_label_ar' => 'استكشف',
        'footer_contact_label_ar' => 'تواصل معنا',
        'nav_home_ar' => 'الرئيسية',
        'nav_about_ar' => 'من نحن',
        'nav_programs_ar' => 'البرامج',
        'nav_contact_ar' => 'تواصل',
        'learn_more_ar' => 'اعرف المزيد',
        'back_to_home_ar' => 'العودة إلى الرئيسية',
        'all_programs_ar' => 'كل البرامج',
        'view_program_ar' => 'عرض البرنامج',
        'scroll_cue_ar' => 'مرّر',
        'curriculum_coming_soon_ar' => 'التفاصيل المنهجية قريباً.',
        'to_be_assigned_ar' => 'سيتم التعيين',
        'form_name_ar' => 'الاسم الكامل',
        'form_email_ar' => 'البريد الإلكتروني',
        'form_phone_ar' => 'الهاتف',
        'form_grade_ar' => 'المرحلة الدراسية',
        'form_message_ar' => 'الرسالة',
        'program_detail_intro_ar' => '{count} فصول تُعقد هذا العام، وكل ما يُدرَّس فيها.',
    ];

    /**
     * Public-facing copy keys that have an Arabic ({key}_ar) twin. When the
     * active language is Arabic, the resolved value of each key is its Arabic
     * variant (falling back to the English value when the Arabic field is
     * empty).
     */
    public const L10N_KEYS = [
        'school_name', 'school_tagline',
        'welcome_headline_1', 'welcome_headline_2', 'welcome_headline_3',
        'welcome_description', 'cta_text',
        'stat_students_label', 'stat_years_label', 'stat_pass_rate_label',
        'meta_description', 'meta_keywords',
        'explore_eyebrow', 'explore_heading', 'explore_description',
        'explore_card_1_eyebrow', 'explore_card_1_title', 'explore_card_1_body',
        'explore_card_2_eyebrow', 'explore_card_2_title', 'explore_card_2_body',
        'explore_card_3_eyebrow', 'explore_card_3_title', 'explore_card_3_body',
        'about_eyebrow', 'about_heading', 'about_description',
        'about_why_eyebrow', 'about_why_heading', 'about_why_description',
        'about_feature_1_title', 'about_feature_1_body',
        'about_feature_2_title', 'about_feature_2_body',
        'about_feature_3_title', 'about_feature_3_body',
        'programs_eyebrow', 'programs_heading', 'programs_description',
        'program_detail_classes_eyebrow', 'program_detail_classes_heading',
        'program_detail_subjects_eyebrow', 'program_detail_subjects_heading',
        'contact_eyebrow', 'contact_heading', 'contact_description',
        'contact_block_heading', 'contact_block_body',
        'cta_eyebrow', 'cta_heading', 'cta_body',
        'footer_about', 'footer_explore_label', 'footer_contact_label',
        'nav_home', 'nav_about', 'nav_programs', 'nav_contact',
        'learn_more', 'back_to_home', 'all_programs', 'view_program', 'scroll_cue',
        'curriculum_coming_soon', 'to_be_assigned',
        'form_name', 'form_email', 'form_phone', 'form_grade', 'form_message',
        'program_detail_intro',
    ];

    /**
     * Detect Arabic script in a string (the same Unicode ranges the frontend
     * uses) — the legacy auto-detection fallback for the active language.
     */
    public static function isArabicText(string $text): bool
    {
        return (bool) preg_match('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $text);
    }

    /**
     * Get a single setting value by key (cached).
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return self::allSettings()->get($key) ?? $default;
    }

    /**
     * Get all settings as a key => value collection (cached).
     *
     * Named allSettings (not all) to avoid colliding with the Eloquent
     * Model::all() method.
     *
     * NOTE: the cache stores a plain array, not a Collection. Laravel 13's
     * database cache store defaults to 'serializable_classes' => false, so
     * any object class unserializes as __PHP_Incomplete_Class. Arrays are
     * immune to that restriction.
     */
    public static function allSettings(): Collection
    {
        $values = Cache::rememberForever(self::CACHE_KEY, function () {
            return self::query()->pluck('value', 'key')->toArray();
        });

        return collect($values);
    }

    /**
     * Set a single setting value and refresh the cache.
     */
    public static function set(string $key, mixed $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => self::stringify($value)]);

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Set multiple settings at once and refresh the cache once.
     */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => self::stringify($value)]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Serialize a value for storage. Booleans become '1' / '0' (a bare
     * (string) cast turns false into '' — invisible in the UI and impossible
     * to distinguish from "not set").
     */
    private static function stringify(mixed $value): string
    {
        if ($value === true) {
            return '1';
        }

        if ($value === false) {
            return '0';
        }

        return (string) $value;
    }

    /**
     * Merge the stored settings over the defaults for the public theme.
     */
    public static function theme(): array
    {
        return array_merge(self::DEFAULTS, self::allSettings()->toArray());
    }

    /**
     * Resolve public URLs for stored theme assets (logo, hero image/video).
     *
     * @return array<string, string|null>
     */
    public static function assetUrls(): array
    {
        $urls = [];

        foreach (['logo_path', 'hero_image_path', 'hero_video_path'] as $pathKey) {
            $path = self::get($pathKey);

            $urls[$pathKey] = $path && Storage::disk('public')->exists($path)
                ? Storage::disk('public')->url($path)
                : null;
        }

        return $urls;
    }
}
