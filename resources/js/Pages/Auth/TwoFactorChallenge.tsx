import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function TwoFactorChallenge() {
    const { data, setData, post, processing, errors } = useForm({
        code: '',
        recovery: false as boolean,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('two-factor.challenge'));
    };

    return (
        <GuestLayout>
            <Head title="Two-factor authentication" />

            <h2 className="text-xl font-semibold tracking-tight">
                Two-factor authentication
            </h2>
            <p className="mt-1 text-sm text-[var(--app-fg-muted)]">
                {data.recovery
                    ? 'Enter one of your single-use recovery codes.'
                    : 'Enter the 6-digit code from your authenticator app.'}
            </p>

            <form onSubmit={submit} className="mt-6">
                <div>
                    <InputLabel htmlFor="code" value="Code" />

                    <TextInput
                        id="code"
                        type="text"
                        inputMode={data.recovery ? undefined : 'numeric'}
                        autoComplete={data.recovery ? undefined : 'one-time-code'}
                        name="code"
                        value={data.code}
                        className="mt-1 block w-full"
                        isFocused
                        placeholder={data.recovery ? 'XXXXX-XXXXX' : '123456'}
                        onChange={(e) => setData('code', e.target.value)}
                    />

                    <InputError message={errors.code} className="mt-2" />
                </div>

                <label className="mt-4 flex cursor-pointer items-center">
                    <Checkbox
                        name="recovery"
                        checked={data.recovery}
                        onChange={(e) =>
                            setData(
                                'recovery',
                                (e.target.checked || false) as false,
                            )
                        }
                    />
                    <span className="ms-2 text-sm text-[var(--app-fg-soft)]">
                        Use a recovery code instead
                    </span>
                </label>

                <button
                    type="submit"
                    disabled={processing}
                    className="mt-6 w-full rounded-full bg-indigo-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 focus:ring-offset-transparent disabled:opacity-50"
                >
                    {processing ? 'Verifying…' : 'Verify'}
                </button>

                <p className="mt-4 text-center text-sm text-[var(--app-fg-muted)]">
                    <Link
                        href={route('login')}
                        className="text-[var(--app-accent)] underline-offset-4 transition hover:underline"
                    >
                        Back to login
                    </Link>
                </p>
            </form>
        </GuestLayout>
    );
}
