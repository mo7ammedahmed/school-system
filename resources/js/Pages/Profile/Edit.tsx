import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head } from '@inertiajs/react';
import DeleteUserForm from './Partials/DeleteUserForm';
import TwoFactorForm from './Partials/TwoFactorForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

interface TwoFactorSetup {
    secret: string;
    otpauth_url: string;
    qr_svg: string;
}

export default function Edit({
    mustVerifyEmail,
    status,
    twoFactorEligible = false,
    twoFactorEnabled = false,
    twoFactorSetup = null,
    twoFactorRecoveryCodes = null,
}: PageProps<{
    mustVerifyEmail: boolean;
    status?: string;
    twoFactorEligible?: boolean;
    twoFactorEnabled?: boolean;
    twoFactorSetup?: TwoFactorSetup | null;
    twoFactorRecoveryCodes?: string[] | null;
}>) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Profile
                </h2>
            }
        >
            <Head title="Profile" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <UpdateProfileInformationForm
                            mustVerifyEmail={mustVerifyEmail}
                            status={status}
                            className="max-w-xl"
                        />
                    </div>

                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <UpdatePasswordForm className="max-w-xl" />
                    </div>

                    {twoFactorEligible && (
                        <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                            <TwoFactorForm
                                enabled={twoFactorEnabled}
                                setup={twoFactorSetup}
                                recoveryCodes={twoFactorRecoveryCodes}
                                className="max-w-xl"
                            />
                        </div>
                    )}

                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <DeleteUserForm className="max-w-xl" />
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
