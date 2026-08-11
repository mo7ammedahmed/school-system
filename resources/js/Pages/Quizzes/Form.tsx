import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import { Link, router, useForm } from '@inertiajs/react';
import { useMemo } from 'react';
import { ClassSubjectPair, Quiz, QuizQuestionType, QuizScorePolicy, QuizStatus } from '@/types';

// Type aliases (not interfaces): Inertia's RequestPayload requires an implicit
// index signature, which only type aliases get.
type DraftOption = {
    option_text: string;
    is_correct: boolean;
};

type DraftQuestion = {
    question_type: QuizQuestionType;
    question_text: string;
    points: string;
    options: DraftOption[];
};

interface FormProps {
    mode: 'create' | 'edit';
    quiz?: Quiz;
    pairs: ClassSubjectPair[];
    semesters: { id: number; name: string }[];
}

const typeLabel: Record<QuizQuestionType, string> = {
    mcq: 'Multiple choice',
    true_false: 'True / False',
    short_answer: 'Short answer',
};

const typeBadge: Record<QuizQuestionType, string> = {
    mcq: 'bg-blue-100 text-blue-700',
    true_false: 'bg-purple-100 text-purple-700',
    short_answer: 'bg-orange-100 text-orange-700',
};

function blankQuestion(type: QuizQuestionType): DraftQuestion {
    if (type === 'true_false') {
        return {
            question_type: type,
            question_text: '',
            points: '1',
            options: [
                { option_text: 'True', is_correct: false },
                { option_text: 'False', is_correct: false },
            ],
        };
    }

    return {
        question_type: type,
        question_text: '',
        points: '1',
        options: type === 'mcq' ? [
            { option_text: '', is_correct: false },
            { option_text: '', is_correct: false },
        ] : [],
    };
}

export default function Form({ mode, quiz, pairs, semesters }: FormProps) {
    const isEdit = mode === 'edit';

    const { data, setData, post, put, processing, errors } = useForm<{
        title: string;
        description: string;
        school_class_id: number | string;
        subject_id: number | string;
        semester_id: number | string;
        duration_minutes: number | string;
        max_attempts: number | string;
        score_policy: QuizScorePolicy;
        status: QuizStatus;
        questions: DraftQuestion[];
    }>({
        title: quiz?.title ?? '',
        description: quiz?.description ?? '',
        school_class_id: quiz?.school_class_id ?? pairs[0]?.school_class_id ?? '',
        subject_id: quiz?.subject_id ?? '',
        semester_id: quiz?.semester_id ?? '',
        duration_minutes: quiz?.duration_minutes ?? '',
        max_attempts: quiz?.max_attempts ?? '',
        score_policy: quiz?.score_policy ?? 'last',
        status: quiz?.status ?? 'draft',
        questions: (quiz?.questions ?? []).map<DraftQuestion>((q) => ({
            question_type: q.question_type,
            question_text: q.question_text,
            points: String(q.points ?? 1),
            options: (q.options ?? []).map((o) => ({ option_text: o.option_text, is_correct: o.is_correct })),
        })),
    });

    const classOptions = useMemo(
        () =>
            pairs
                .filter((p, i, arr) => arr.findIndex((x) => x.school_class_id === p.school_class_id) === i)
                .map((p) => ({ id: p.school_class_id, name: p.class_name })),
        [pairs],
    );

    const subjectOptions = useMemo(
        () =>
            pairs
                .filter((p) => Number(p.school_class_id) === Number(data.school_class_id))
                .filter((p, i, arr) => arr.findIndex((x) => x.subject_id === p.subject_id) === i)
                .map((p) => ({ id: p.subject_id, name: p.subject_name })),
        [pairs, data.school_class_id],
    );

    const addQuestion = (type: QuizQuestionType) => {
        setData('questions', [...data.questions, blankQuestion(type)]);
    };

    const updateQuestion = (index: number, patch: Partial<DraftQuestion>) => {
        setData(
            'questions',
            data.questions.map((q, i) => (i === index ? { ...q, ...patch } : q)),
        );
    };

    const removeQuestion = (index: number) => {
        setData(
            'questions',
            data.questions.filter((_, i) => i !== index),
        );
    };

    const updateOption = (qIndex: number, oIndex: number, patch: Partial<DraftOption>) => {
        setData(
            'questions',
            data.questions.map((q, i) =>
                i === qIndex
                    ? { ...q, options: q.options.map((o, j) => (j === oIndex ? { ...o, ...patch } : o)) }
                    : q,
            ),
        );
    };

    const addOption = (qIndex: number) => {
        setData(
            'questions',
            data.questions.map((q, i) =>
                i === qIndex ? { ...q, options: [...q.options, { option_text: '', is_correct: false }] } : q,
            ),
        );
    };

    const removeOption = (qIndex: number, oIndex: number) => {
        setData(
            'questions',
            data.questions.map((q, i) =>
                i === qIndex ? { ...q, options: q.options.filter((_, j) => j !== oIndex) } : q,
            ),
        );
    };

    const markCorrect = (qIndex: number, oIndex: number) => {
        setData(
            'questions',
            data.questions.map((q, i) =>
                i === qIndex
                    ? {
                          ...q,
                          options: q.options.map((o, j) => ({ ...o, is_correct: j === oIndex })),
                      }
                    : q,
            ),
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        const payload = {
            ...data,
            semester_id: data.semester_id || undefined,
            duration_minutes: data.duration_minutes ? Number(data.duration_minutes) : undefined,
            max_attempts: data.max_attempts ? Number(data.max_attempts) : undefined,
        };

        if (isEdit && quiz) {
            router.put(route('quizzes.update', quiz.id), payload);
        } else {
            router.post(route('quizzes.store'), payload);
        }
    };

    return (
        <form onSubmit={submit} className="space-y-6">
            {/* Meta */}
            <div className="rounded-lg bg-white p-6 shadow-sm sm:p-8">
                <h3 className="text-base font-semibold text-gray-900">Quiz details</h3>
                <div className="mt-4 grid grid-cols-1 gap-6">
                    <div>
                        <InputLabel htmlFor="title" value="Title" />
                        <input
                            id="title"
                            type="text"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            placeholder="e.g. Chapter 3 — Photosynthesis quiz"
                        />
                        <InputError message={errors.title} className="mt-2" />
                    </div>

                    <div>
                        <InputLabel htmlFor="description" value="Description (optional)" />
                        <textarea
                            id="description"
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            rows={2}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <InputError message={errors.description} className="mt-2" />
                    </div>

                    <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <InputLabel htmlFor="school_class_id" value="Class" />
                            <select
                                id="school_class_id"
                                value={data.school_class_id}
                                onChange={(e) => {
                                    setData('school_class_id', e.target.value);
                                    setData('subject_id', '');
                                }}
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {classOptions.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </select>
                            <InputError message={errors.school_class_id} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="subject_id" value="Subject" />
                            <select
                                id="subject_id"
                                value={data.subject_id}
                                onChange={(e) => setData('subject_id', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Select subject</option>
                                {subjectOptions.map((s) => (
                                    <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                            </select>
                            <InputError message={errors.subject_id} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="semester_id" value="Semester (optional)" />
                            <select
                                id="semester_id"
                                value={data.semester_id}
                                onChange={(e) => setData('semester_id', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">No semester</option>
                                {semesters.map((s) => (
                                    <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <InputLabel htmlFor="duration_minutes" value="Time limit (minutes, optional)" />
                            <input
                                id="duration_minutes"
                                type="number"
                                min={1}
                                max={600}
                                value={data.duration_minutes}
                                onChange={(e) => setData('duration_minutes', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="e.g. 30"
                            />
                            <InputError message={errors.duration_minutes} className="mt-2" />
                        </div>
                    </div>

                    <div>
                        <InputLabel htmlFor="status" value="Status" />
                        <select
                            id="status"
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value as QuizStatus)}
                            className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:w-64"
                        >
                            <option value="draft">Draft — students cannot see it yet</option>
                            <option value="published">Published — students can take it</option>
                        </select>
                    </div>

                    <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <InputLabel htmlFor="max_attempts" value="Max attempts (optional)" />
                            <input
                                id="max_attempts"
                                type="number"
                                min={1}
                                max={100}
                                value={data.max_attempts}
                                onChange={(e) => setData('max_attempts', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                placeholder="Unlimited"
                            />
                            <p className="mt-1 text-xs text-gray-400">Leave empty for unlimited attempts.</p>
                            <InputError message={errors.max_attempts} className="mt-2" />
                        </div>

                        <div>
                            <InputLabel htmlFor="score_policy" value="Score policy" />
                            <select
                                id="score_policy"
                                value={data.score_policy}
                                onChange={(e) => setData('score_policy', e.target.value as QuizScorePolicy)}
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="last">Last attempt — the latest one counts (exam-style)</option>
                                <option value="best">Best attempt — the highest score counts (practice-style)</option>
                            </select>
                            <InputError message={errors.score_policy} className="mt-2" />
                        </div>
                    </div>
                </div>
            </div>

            {/* Questions */}
            <div className="rounded-lg bg-white p-6 shadow-sm sm:p-8">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h3 className="text-base font-semibold text-gray-900">
                        Questions <span className="text-sm font-normal text-gray-400">({data.questions.length})</span>
                    </h3>
                    <div className="flex gap-2">
                        <button
                            type="button"
                            onClick={() => addQuestion('mcq')}
                            className="rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100"
                        >
                            + Multiple choice
                        </button>
                        <button
                            type="button"
                            onClick={() => addQuestion('true_false')}
                            className="rounded-md border border-purple-200 bg-purple-50 px-3 py-1.5 text-xs font-semibold text-purple-700 transition hover:bg-purple-100"
                        >
                            + True / False
                        </button>
                        <button
                            type="button"
                            onClick={() => addQuestion('short_answer')}
                            className="rounded-md border border-orange-200 bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-700 transition hover:bg-orange-100"
                        >
                            + Short answer
                        </button>
                    </div>
                </div>

                <InputError message={errors.questions} className="mt-2" />

                <div className="mt-4 space-y-4">
                    {data.questions.map((question, qIndex) => (
                        <div key={qIndex} className="rounded-lg border border-gray-200 p-4">
                            <div className="flex flex-wrap items-center gap-3">
                                <span className="inline-flex items-center gap-2">
                                    <span className="text-sm font-semibold text-gray-400">Q{qIndex + 1}</span>
                                    <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${typeBadge[question.question_type]}`}>
                                        {typeLabel[question.question_type]}
                                    </span>
                                </span>
                                <div className="ms-auto flex items-center gap-4">
                                    <label className="flex items-center gap-1.5 text-xs text-gray-500">
                                        Points
                                        <input
                                            type="number"
                                            min={0.5}
                                            step={0.5}
                                            value={question.points}
                                            onChange={(e) => updateQuestion(qIndex, { points: e.target.value })}
                                            className="w-20 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        />
                                    </label>
                                    <button
                                        type="button"
                                        onClick={() => removeQuestion(qIndex)}
                                        className="text-sm font-medium text-red-600 hover:text-red-500"
                                    >
                                        Remove
                                    </button>
                                </div>
                            </div>

                            <textarea
                                value={question.question_text}
                                onChange={(e) => updateQuestion(qIndex, { question_text: e.target.value })}
                                rows={2}
                                placeholder="Type the question…"
                                className="mt-3 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />

                            {question.options.length > 0 && (
                                <div className="mt-3 space-y-2">
                                    {question.options.map((option, oIndex) => (
                                        <div key={oIndex} className="flex items-center gap-2">
                                            <input
                                                type="radio"
                                                name={`correct-${qIndex}`}
                                                checked={option.is_correct}
                                                onChange={() => markCorrect(qIndex, oIndex)}
                                                title="Mark as correct answer"
                                                className="h-4 w-4 rounded-full border-gray-300 text-green-600 focus:ring-green-500"
                                            />
                                            <input
                                                type="text"
                                                value={option.option_text}
                                                onChange={(e) => updateOption(qIndex, oIndex, { option_text: e.target.value })}
                                                placeholder={`Option ${oIndex + 1}`}
                                                className="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            />
                                            {question.question_type === 'mcq' && question.options.length > 2 && (
                                                <button
                                                    type="button"
                                                    onClick={() => removeOption(qIndex, oIndex)}
                                                    className="text-xs font-medium text-gray-400 hover:text-red-500"
                                                >
                                                    ✕
                                                </button>
                                            )}
                                        </div>
                                    ))}
                                    {question.question_type === 'mcq' && (
                                        <button
                                            type="button"
                                            onClick={() => addOption(qIndex)}
                                            className="text-xs font-semibold text-indigo-600 hover:text-indigo-500"
                                        >
                                            + Add option
                                        </button>
                                    )}
                                    <p className="text-xs text-gray-400">
                                        Select the radio next to the correct answer.
                                    </p>
                                </div>
                            )}
                        </div>
                    ))}

                    {data.questions.length === 0 && (
                        <div className="rounded-lg border-2 border-dashed border-gray-200 p-10 text-center">
                            <p className="text-sm text-gray-500">No questions yet — add one above.</p>
                        </div>
                    )}
                </div>
            </div>

            <div className="flex items-center gap-4">
                <PrimaryButton disabled={processing}>
                    {isEdit ? 'Save changes' : 'Create quiz'}
                </PrimaryButton>
                <Link
                    href={route('quizzes.index')}
                    className="text-sm font-medium text-gray-600 hover:text-gray-500"
                >
                    Cancel
                </Link>
            </div>
        </form>
    );
}
