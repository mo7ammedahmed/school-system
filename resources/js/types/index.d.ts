export interface Role {
    id: number;
    name: string;
}

export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    roles?: Role[];
}

export interface AcademicYear {
    id: number;
    name: string;
}

export interface Semester {
    id: number;
    name: string;
    academic_year_id: number;
    academic_year?: AcademicYear;
    is_active: boolean;
}

export interface Guardian {
    id: number;
    first_name: string;
    last_name: string;
    full_name?: string;
    phone?: string | null;
    email?: string | null;
    national_id?: string | null;
    user_id?: number | null;
    students_count?: number;
    user?: Pick<User, 'id' | 'name'> | null;
    students?: Pick<Student, 'id' | 'first_name' | 'last_name' | 'student_number'>[];
}

export interface SchoolClass {
    id: number;
    name: string;
    grade_level?: string | null;
    room?: string | null;
    capacity: number;
    academic_year_id?: number;
    academic_year?: AcademicYear;
}

export interface Subject {
    id: number;
    code: string;
    name: string;
    description?: string | null;
}

export interface Student {
    id: number;
    student_number: string;
    first_name: string;
    last_name: string;
    full_name?: string;
    gender?: 'male' | 'female' | null;
    date_of_birth?: string | null;
    national_id?: string | null;
    guardian_phone?: string | null;
    address?: string | null;
    status: 'active' | 'graduated' | 'transferred' | 'withdrawn';
    parent_id?: number | null;
    user_id?: number | null;
    guardian?: Guardian | null;
    user?: Pick<User, 'id' | 'name'> | null;
}

export interface Teacher {
    id: number;
    employee_number: string;
    first_name: string;
    last_name: string;
    full_name?: string;
    phone?: string | null;
    email?: string | null;
    specialization?: string | null;
    hire_date?: string | null;
    user_id?: number | null;
    user?: Pick<User, 'id' | 'name'> | null;
}

export interface Enrollment {
    id: number;
    student_id: number;
    school_class_id: number;
    semester_id: number;
    enrolled_at?: string | null;
    status: 'active' | 'withdrawn' | 'completed';
    student?: Pick<Student, 'id' | 'first_name' | 'last_name' | 'student_number'>;
    school_class?: Pick<SchoolClass, 'id' | 'name'>;
    semester?: Semester;
}

export interface ThemeSettings {
    school_name: string;
    school_tagline: string;
    school_phone: string;
    school_email: string;
    school_address: string;
    vat_registration_number?: string;
    vat_rate?: string;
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
    // Welcome — explore section.
    explore_eyebrow: string;
    explore_heading: string;
    explore_description: string;
    explore_card_1_eyebrow: string;
    explore_card_1_title: string;
    explore_card_1_body: string;
    explore_card_2_eyebrow: string;
    explore_card_2_title: string;
    explore_card_2_body: string;
    explore_card_3_eyebrow: string;
    explore_card_3_title: string;
    explore_card_3_body: string;
    // About page.
    about_eyebrow: string;
    about_heading: string;
    about_description: string;
    about_why_eyebrow: string;
    about_why_heading: string;
    about_why_description: string;
    about_feature_1_title: string;
    about_feature_1_body: string;
    about_feature_2_title: string;
    about_feature_2_body: string;
    about_feature_3_title: string;
    about_feature_3_body: string;
    // Programs page.
    programs_eyebrow: string;
    programs_heading: string;
    programs_description: string;
    program_detail_classes_eyebrow: string;
    program_detail_classes_heading: string;
    program_detail_subjects_eyebrow: string;
    program_detail_subjects_heading: string;
    // Contact page.
    contact_eyebrow: string;
    contact_heading: string;
    contact_description: string;
    contact_block_heading: string;
    contact_block_body: string;
    // Closing CTA band.
    cta_eyebrow: string;
    cta_heading: string;
    cta_body: string;
    // Footer.
    footer_about: string;
    footer_explore_label: string;
    footer_contact_label: string;
    // Section visibility toggles (cast to real booleans by PublicSite).
    show_hero_stats: boolean;
    show_explore_section: boolean;
    show_stats_band: boolean;
    show_cta_band: boolean;
    // Welcome-page section order below the hero (hero always renders first).
    welcome_section_order: string[];
    // Active public-site language (visitor cookie > site_language setting >
    // content auto-detection) — resolved server-side per request.
    lang: 'en' | 'ar';
    // Public nav labels (localized with the rest of the site).
    nav_home: string;
    nav_about: string;
    nav_programs: string;
    nav_contact: string;
    // Small public-site labels — buttons, cues, form fields.
    learn_more: string;
    back_to_home: string;
    all_programs: string;
    view_program: string;
    scroll_cue: string;
    curriculum_coming_soon: string;
    to_be_assigned: string;
    form_name: string;
    form_email: string;
    form_phone: string;
    form_grade: string;
    form_message: string;
    program_detail_intro: string;
    // Arabic (العربية) twins of every public copy key.
    school_name_ar: string;
    school_tagline_ar: string;
    welcome_headline_1_ar: string;
    welcome_headline_2_ar: string;
    welcome_headline_3_ar: string;
    welcome_description_ar: string;
    cta_text_ar: string;
    stat_students_label_ar: string;
    stat_years_label_ar: string;
    stat_pass_rate_label_ar: string;
    meta_description_ar: string;
    meta_keywords_ar: string;
    explore_eyebrow_ar: string;
    explore_heading_ar: string;
    explore_description_ar: string;
    explore_card_1_eyebrow_ar: string;
    explore_card_1_title_ar: string;
    explore_card_1_body_ar: string;
    explore_card_2_eyebrow_ar: string;
    explore_card_2_title_ar: string;
    explore_card_2_body_ar: string;
    explore_card_3_eyebrow_ar: string;
    explore_card_3_title_ar: string;
    explore_card_3_body_ar: string;
    about_eyebrow_ar: string;
    about_heading_ar: string;
    about_description_ar: string;
    about_why_eyebrow_ar: string;
    about_why_heading_ar: string;
    about_why_description_ar: string;
    about_feature_1_title_ar: string;
    about_feature_1_body_ar: string;
    about_feature_2_title_ar: string;
    about_feature_2_body_ar: string;
    about_feature_3_title_ar: string;
    about_feature_3_body_ar: string;
    programs_eyebrow_ar: string;
    programs_heading_ar: string;
    programs_description_ar: string;
    program_detail_classes_eyebrow_ar: string;
    program_detail_classes_heading_ar: string;
    program_detail_subjects_eyebrow_ar: string;
    program_detail_subjects_heading_ar: string;
    contact_eyebrow_ar: string;
    contact_heading_ar: string;
    contact_description_ar: string;
    contact_block_heading_ar: string;
    contact_block_body_ar: string;
    cta_eyebrow_ar: string;
    cta_heading_ar: string;
    cta_body_ar: string;
    footer_about_ar: string;
    footer_explore_label_ar: string;
    footer_contact_label_ar: string;
    nav_home_ar: string;
    nav_about_ar: string;
    nav_programs_ar: string;
    nav_contact_ar: string;
    learn_more_ar: string;
    back_to_home_ar: string;
    all_programs_ar: string;
    view_program_ar: string;
    scroll_cue_ar: string;
    curriculum_coming_soon_ar: string;
    to_be_assigned_ar: string;
    form_name_ar: string;
    form_email_ar: string;
    form_phone_ar: string;
    form_grade_ar: string;
    form_message_ar: string;
    program_detail_intro_ar: string;
}

export interface WelcomeAssets {
    logo_path: string | null;
    hero_image_path: string | null;
    hero_video_path: string | null;
}

export interface Program {
    name: string;
    classes: number;
}

export interface ProgramClass {
    id: number;
    name: string;
    room?: string | null;
    capacity: number;
    students_count: number;
    subjects: Array<{
        subject_id: number;
        subject_name?: string | null;
        subject_code?: string | null;
        teacher_name?: string | null;
    }>;
}

export interface ProgramSubject {
    subject_id: number;
    subject_name: string;
    subject_code?: string | null;
    teachers: string[];
    class_names: string[];
}

export interface FeePlan {
    id: number;
    name: string;
    description?: string | null;
    amount: string;
    is_active: boolean;
    student_fee_plans_count?: number;
}

export interface StudentFeePlan {
    id: number;
    student_id: number;
    fee_plan_id: number;
    semester_id: number;
    amount: string;
    due_date?: string | null;
    student?: Pick<Student, 'id' | 'first_name' | 'last_name' | 'student_number'>;
    fee_plan?: Pick<FeePlan, 'id' | 'name'>;
    semester?: Semester;
}

export type MaterialFileType = 'image' | 'video' | 'pdf' | 'document';

export interface CourseMaterial {
    id: number;
    title: string;
    description?: string | null;
    file_name: string;
    file_type: MaterialFileType;
    subject_id: number;
    school_class_id: number;
    semester_id?: number | null;
    teacher_id?: number | null;
    subject?: Pick<Subject, 'id' | 'name'>;
    school_class?: Pick<SchoolClass, 'id' | 'name'>;
    semester?: Pick<Semester, 'id' | 'name'> | null;
    teacher?: Pick<Teacher, 'id' | 'first_name' | 'last_name'> | null;
}

export interface ClassSubjectPair {
    school_class_id: number;
    subject_id: number;
    class_name: string;
    subject_name: string;
}

export type QuizStatus = 'draft' | 'published';
export type QuizQuestionType = 'mcq' | 'true_false' | 'short_answer';
export type QuizScorePolicy = 'best' | 'last';
export type AttemptStatus = 'in_progress' | 'submitted' | 'graded';

export interface QuizOption {
    id?: number;
    option_text: string;
    is_correct: boolean;
}

export interface QuizQuestion {
    id?: number;
    question_type: QuizQuestionType;
    question_text: string;
    points: string;
    options?: QuizOption[];
}

export interface Quiz {
    id: number;
    title: string;
    description?: string | null;
    subject_id: number;
    school_class_id: number;
    semester_id?: number | null;
    duration_minutes?: number | null;
    max_attempts?: number | null;
    score_policy?: QuizScorePolicy;
    status: QuizStatus;
    total_points?: number;
    questions_count?: number;
    attempts_count?: number;
    // Per-student stats attached by the available() controller.
    my_attempts_count?: number;
    my_best_score?: string | null;
    my_last_score?: string | null;
    policy_score?: string | null;
    result_attempt_id?: number | null;
    in_progress_attempt_id?: number | null;
    max_attempts_reached?: boolean;
    subject?: Pick<Subject, 'id' | 'name'>;
    school_class?: Pick<SchoolClass, 'id' | 'name'>;
    semester?: Pick<Semester, 'id' | 'name'> | null;
    questions?: QuizQuestion[];
    attempts?: QuizAttemptSummary[];
}

export interface QuizAttemptSummary {
    id: number;
    status: AttemptStatus;
    score?: string | null;
    started_at: string;
    submitted_at?: string | null;
}

export interface QuizAnswerDetail {
    question_id: number;
    question_text: string;
    question_type: QuizQuestionType;
    points: string;
    chosen_option?: string | null;
    correct_option?: string | null;
    answer_text?: string | null;
    is_correct?: boolean | null;
    points_earned?: string | null;
    graded?: boolean;
}

export interface QuizAttemptDetail {
    id: number;
    status: AttemptStatus;
    score?: string | null;
    total_points: number;
    started_at: string;
    submitted_at?: string | null;
    quiz: {
        id: number;
        title: string;
        subject_name?: string;
        class_name?: string;
    };
    answers: QuizAnswerDetail[];
}

export type InvoiceStatus = 'pending' | 'paid' | 'overdue' | 'void';

export interface Invoice {
    id: number;
    invoice_number: string;
    student_id: number;
    semester_id?: number | null;
    fee_plan_id?: number | null;
    amount: string;
    status: InvoiceStatus;
    due_date?: string | null;
    paid_at?: string | null;
    payment_method?: string | null;
    gateway_ref?: string | null;
    notes?: string | null;
    student?: Pick<Student, 'id' | 'first_name' | 'last_name' | 'student_number'>;
    semester?: Pick<Semester, 'id' | 'name'> | null;
    fee_plan?: Pick<FeePlan, 'id' | 'name'> | null;
}

export interface InvoiceSummary {
    total: number;
    paid: number;
    pending: number;
    overdue: number;
}

export interface ReleaseNote {
    version: string;
    title: string;
    date: string;
    summary: string;
    features: string[];
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PaginatedData<T> {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export type AttendanceStatus = 'present' | 'absent' | 'late' | 'excused';

export interface AttendanceRecord {
    id: number;
    student_id: number;
    school_class_id: number;
    semester_id: number;
    attendance_date: string;
    status: AttendanceStatus;
    remark?: string | null;
    school_class?: Pick<SchoolClass, 'id' | 'name'>;
    semester?: Pick<Semester, 'id' | 'name'>;
}

export interface AttendanceSummary {
    present: number;
    absent: number;
    late: number;
    excused: number;
    total_days: number;
    attendance_rate: number;
}

export type GradeType = 'homework' | 'quiz' | 'midterm' | 'final' | 'assessment';

export interface Grade {
    id: number;
    student_id: number;
    class_subject_id: number;
    semester_id: number;
    grade_type: GradeType;
    title?: string | null;
    score: string;
    max_score: string;
    percentage?: number;
    graded_at?: string | null;
    remark?: string | null;
    class_subject?: {
        id: number;
        school_class_id: number;
        subject_id: number;
        school_class?: Pick<SchoolClass, 'id' | 'name'>;
        subject?: Pick<Subject, 'id' | 'name'>;
    };
    semester?: Pick<Semester, 'id' | 'name'>;
    student?: Pick<Student, 'id' | 'first_name' | 'last_name' | 'student_number'>;
}

export interface ReportCardSubject {
    class_subject_id: number;
    subject_name: string;
    subject_code?: string;
    teacher_name?: string;
    grades: Grade[];
    average_percent: number;
}

export interface ReportCard {
    student: Pick<Student, 'id' | 'first_name' | 'last_name' | 'student_number' | 'full_name'>;
    semester: Pick<Semester, 'id' | 'name'> | null;
    school_class_name?: string;
    subjects: ReportCardSubject[];
    overall_average: number;
    letter_grade: string;
    attendance: AttendanceSummary;
}

export type LeadStatus = 'new' | 'contacted' | 'converted' | 'closed';

export interface Lead {
    id: number;
    name: string;
    email: string;
    phone?: string | null;
    grade_level?: string | null;
    message?: string | null;
    status: LeadStatus;
    created_at: string;
}

export type AnnouncementAudience = 'all' | 'students' | 'parents' | 'teachers';

export interface Announcement {
    id: number;
    title: string;
    body: string;
    audience: AnnouncementAudience;
    author?: Pick<User, 'id' | 'name'> | null;
    published_at?: string | null;
    created_at: string;
}

export interface TimetableEntry {
    id: number;
    school_class_id: number;
    class_subject_id: number;
    semester_id?: number | null;
    day_of_week: number;
    period: number;
    room?: string | null;
    subject_name?: string;
    subject_code?: string;
    class_name?: string;
    teacher_name?: string;
    day_label?: string;
}

export type ExamType = 'midterm' | 'final' | 'quiz';
export type ExamStatus = 'scheduled' | 'in_progress' | 'completed';

export interface Exam {
    id: number;
    school_class_id: number;
    class_subject_id: number;
    semester_id?: number | null;
    title: string;
    exam_type: ExamType;
    exam_date?: string | null;
    start_time?: string | null;
    end_time?: string | null;
    room?: string | null;
    notes?: string | null;
    status?: ExamStatus;
    max_score?: number;
    results_count?: number;
    can_delete?: boolean;
    subject_name?: string;
    subject_code?: string;
    class_name?: string;
    teacher_name?: string;
}

export interface ExamResult {
    id: number;
    exam_id: number;
    student_id: number;
    score: string;
    max_score: string;
    remark?: string | null;
    graded_at?: string | null;
}

export interface DashboardStats {
    role: string;
    announcements: Announcement[];
    [key: string]: unknown;
}

export type NotificationType = 'message' | 'broadcast' | 'alert';

export interface AppNotification {
    id: string;
    type: NotificationType;
    title: string;
    body: string;
    url: string | null;
    read: boolean;
    created_at: string | null;
}

export interface PendingCounts {
    invoices: number;
    leads: number;
    quizzes: number;
    materials: number;
    exams: number;
}

export interface LatestMessage {
    id: number;
    sender_name: string;
    body: string;
    channel_name: string | null;
    channel_id: number | null;
    conversation_id: number | null;
    at: string | null;
}

export interface NotificationSnapshot {
    unread: number;
    notifications: number;
    messages: number;
    recent: AppNotification[];
    latest_message: LatestMessage | null;
    pending: PendingCounts;
}

export interface StaffBrief {
    id: number;
    name: string;
    role: string | null;
}

export interface StaffMember extends StaffBrief {
    email: string;
}

export interface MessageItem {
    id: number;
    sender_id: number;
    sender_name: string;
    body: string;
    read_at: string | null;
    created_at: string | null;
    // Channel messages only — live "read by N of M" receipt.
    read_count?: number | null;
    member_count?: number | null;
}

export interface ConversationThread {
    id: number;
    other: StaffBrief;
    last_message: {
        id: number;
        body: string;
        sender_id: number;
        at: string | null;
    } | null;
    unread: number;
    updated_at: string | null;
}

export interface ActiveConversation {
    id: number;
    other: StaffBrief;
    messages: MessageItem[];
}

export interface ChannelThread {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    member_count: number;
    last_message: {
        id: number;
        body: string;
        sender_id: number;
        at: string | null;
    } | null;
    unread: number;
}

export interface ActiveChannel {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    member_count: number;
    messages: MessageItem[];
}

export interface PublicSchool {
    name: string;
    tagline: string;
    logo_url: string | null;
    primary_color: string;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
    can: Record<string, boolean>;
    school_name?: string | null;
    public_school?: PublicSchool | null;
    // PDPL — whether the school is currently collecting national IDs. The
    // student/guardian forms hide the field when it is switched off.
    privacy?: {
        national_id_collection: boolean;
    } | null;
    bell?: NotificationSnapshot | null;
    flash?: {
        success?: string;
        error?: string;
    };
};
