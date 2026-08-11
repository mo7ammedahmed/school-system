import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { router, useForm } from '@inertiajs/react';
import { FormEventHandler, useState } from 'react';

interface TwoFactorSetup {
    secret: string;
    otpauth_url: string;
    qr_svg: string;
}

interface Props {
    enabled: boolean;
    setup: TwoFactorSetup | null;
    recoveryCodes: string[] | null;
    className?: string;
}

export default function TwoFactorForm({
    enabled,
    setup,
    recoveryCodes,
    className = '',
}: Props) {
    const [showRecovery, setShowRecovery] = useState(false);
    const [confirmingDisable, setConfirmingDisable] = useState(false);
    const [codesDismissed, setCodesDismissed] = useState(false);

    const confirm = useForm({ code: '' });
    const disable = useForm({ password: '' });

    const enable = () => {
        router.post(route('profile.two-factor.enable'), {}, { preserveScroll: true });
    };

    const confirmSetup: FormEventHandler = (e) => {
        e.preventDefault();
        confirm.post(route('profile.two-factor.confirm'), {
            preserveScroll: true,
            onFinish: () => confirm.reset(),
        });
    };

    const submitDisable: FormEventHandler = (e) => {
        e.preventDefault();
        disable.delete(route('profile.two-factor.disable'), {
            preserveScroll: true,
            onFinish: () => disable.reset(),
        });
    };

    const regenerate = () => {
        router.post(route('profile.two-factor.recovery-codes'), {}, { preserveScroll: true });
    };

    return (
        <section className={`space-y-6 ${className}`}>
            <header>
                <h2 className="text-lg font-medium text-gray-900">
                    Two-Factor Authentication
                </h2>

                <p className="mt-1 text-sm text-gray-600">
                    Protect this account with a time-based one-time code from an
                    authenticator app. Once enabled, sign-in requires your
                    password <em>and</em> a code.
                </p>
            </header>

            {!enabled && !setup && (
                <div className="flex items-center gap-4">
                    <PrimaryButton onClick={enable}>Enable</PrimaryButton>
                    <span className="text-sm text-gray-500">Not enabled</span>
                </div>
            )}

            {!enabled && setup && (
                <div className="space-y-6 rounded-lg bg-gray-50 p-4">
                    <p className="text-sm text-gray-600">
                        Scan the QR code with your authenticator app (Google
                        Authenticator, 1Password, Authy, …) or enter the secret
                        manually, then confirm with the 6-digit code.
                    </p>

                    <div className="flex flex-col items-start gap-6 sm:flex-row">
                        <img
                            src={setup.qr_svg}
                            alt="Setup QR code"
                            className="h-56 w-56 rounded bg-white p-2 shadow-sm"
                        />
                        <div className="min-w-0 flex-1">
                            <InputLabel value="Manual entry secret" />
                            <code className="mt-2 block break-all rounded bg-white px-3 py-2 font-mono text-sm text-gray-800 shadow-sm">
                                {setup.secret}
                            </code>
                        </div>
                    </div>

                    <form onSubmit={confirmSetup} className="max-w-xs">
                        <InputLabel htmlFor="two_factor_code" value="Verification code" />
                        <TextInput
                            id="two_factor_code"
                            type="text"
                            inputMode="numeric"
                            autoComplete="one-time-code"
                            value={confirm.data.code}
                            onChange={(e) =>
                                confirm.setData('code', e.target.value)
                            }
                            className="mt-1 block w-full"
                            placeholder="123456"
                            isFocused
                        />
                        <InputError message={confirm.errors.code} className="mt-2" />

                        <div className="mt-4 flex gap-3">
                            <PrimaryButton disabled={confirm.processing}>
                                Confirm &amp; enable
                            </PrimaryButton>
                            <SecondaryButton
                                type="button"
                                onClick={() => router.reload()}
                            >
                                Cancel
                            </SecondaryButton>
                        </div>
                    </form>
                </div>
            )}

            {enabled && (
                <div className="space-y-4">
                    <div className="flex items-center gap-3">
                        <span className="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                            Enabled
                        </span>
                        {recoveryCodes && !codesDismissed && (
                            <span className="text-sm text-gray-500">
                                New recovery codes generated.
                            </span>
                        )}
                    </div>

                    {recoveryCodes && !codesDismissed && (
                        <div className="rounded-lg bg-gray-50 p-4">
                            <p className="text-sm font-medium text-gray-800">
                                Save these recovery codes somewhere safe — each
                                works once and they are not shown again.
                            </p>
                            <ul className="mt-3 grid grid-cols-1 gap-2 font-mono text-sm text-gray-700 sm:grid-cols-2">
                                {recoveryCodes.map((code) => (
                                    <li key={code} className="rounded bg-white px-3 py-1.5 shadow-sm">
                                        {code}
                                    </li>
                                ))}
                            </ul>
                            <button
                                type="button"
                                onClick={() => setCodesDismissed(true)}
                                className="mt-3 text-sm font-medium text-indigo-600 hover:text-indigo-500"
                            >
                                I&apos;ve saved my codes
                            </button>
                        </div>
                    )}

                    <div className="flex flex-wrap gap-3">
                        <SecondaryButton
                            type="button"
                            onClick={() => setShowRecovery((v) => !v)}
                        >
                            {showRecovery ? 'Hide recovery codes' : 'Regenerate recovery codes'}
                        </SecondaryButton>

                        <DangerButton
                            type="button"
                            onClick={() => setConfirmingDisable(true)}
                        >
                            Disable
                        </DangerButton>
                    </div>

                    {showRecovery && (
                        <div className="max-w-md rounded-lg bg-gray-50 p-4">
                            <p className="text-sm text-gray-600">
                                Regenerating invalidates all previous recovery
                                codes. Continue?
                            </p>
                            <PrimaryButton
                                type="button"
                                onClick={regenerate}
                                className="mt-3"
                            >
                                Generate new codes
                            </PrimaryButton>
                        </div>
                    )}

                    {confirmingDisable && (
                        <form
                            onSubmit={submitDisable}
                            className="max-w-md rounded-lg bg-gray-50 p-4"
                        >
                            <p className="text-sm text-gray-600">
                                Enter your password to disable two-factor
                                authentication.
                            </p>
                            <InputLabel htmlFor="two_factor_disable_password" value="Password" className="mt-3" />
                            <TextInput
                                id="two_factor_disable_password"
                                type="password"
                                autoComplete="current-password"
                                value={disable.data.password}
                                onChange={(e) =>
                                    disable.setData('password', e.target.value)
                                }
                                className="mt-1 block w-full"
                                isFocused
                            />
                            <InputError message={disable.errors.password} className="mt-2" />

                            <div className="mt-3 flex gap-3">
                                <DangerButton disabled={disable.processing}>
                                    Disable two-factor
                                </DangerButton>
                                <SecondaryButton
                                    type="button"
                                    onClick={() => setConfirmingDisable(false)}
                                >
                                    Cancel
                                </SecondaryButton>
                            </div>
                        </form>
                    )}
                </div>
            )}
        </section>
    );
}
