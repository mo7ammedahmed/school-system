import Checkbox from '@/Components/Checkbox';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import Pill from '@/Components/ui/Pill';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import { PageProps } from '@/types';

export default function Login({
    status,
    canResetPassword,
}: {
    status?: string;
    canResetPassword: boolean;
}) {
    const { props } = usePage<PageProps>();
    const flashError = props.flash?.error;

    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false as boolean,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Log in" />

            <h2 className="text-2xl font-semibold tracking-tight">
                Welcome back
            </h2>
            <p className="mt-1 text-sm text-[var(--app-fg-muted)]">
                Sign in to your account to continue.
            </p>

            {status && (
                <div className="mt-4 rounded-lg border border-emerald-400/25 bg-emerald-400/8 px-4 py-3 text-sm text-emerald-200">
                    {status}
                </div>
            )}

            {flashError && (
                <div className="mt-4 rounded-lg border border-rose-400/25 bg-rose-400/8 px-4 py-3 text-sm text-rose-200">
                    {flashError}
                </div>
            )}

            <form onSubmit={submit} className="mt-6">
                <div>
                    <InputLabel htmlFor="email" value="Email" />

                    <TextInput
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        className="mt-1 block w-full"
                        autoComplete="username"
                        isFocused={true}
                        onChange={(e) => setData('email', e.target.value)}
                    />

                    <InputError message={errors.email} className="mt-2" />
                </div>

                <div className="mt-4">
                    <InputLabel htmlFor="password" value="Password" />

                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="mt-1 block w-full"
                        autoComplete="current-password"
                        onChange={(e) => setData('password', e.target.value)}
                    />

                    <InputError message={errors.password} className="mt-2" />
                </div>

                <div className="mt-4 flex items-center justify-between gap-3">
                    <label className="flex cursor-pointer items-center">
                        <Checkbox
                            name="remember"
                            checked={data.remember}
                            onChange={(e) =>
                                setData(
                                    'remember',
                                    (e.target.checked || false) as false,
                                )
                            }
                        />
                        <span className="ms-2 text-sm text-[var(--app-fg-soft)]">
                            Remember me
                        </span>
                    </label>

                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            className="rounded-md text-sm text-[var(--app-accent)] underline-offset-4 transition hover:underline"
                        >
                            Forgot your password?
                        </Link>
                    )}
                </div>

                <Pill type="submit" disabled={processing} className="mt-6 w-full">
                    {processing ? 'Signing in…' : 'Sign in'}
                </Pill>
            </form>
        </GuestLayout>
    );
}
