import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Select from '@/Components/Select';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Guardian, PageProps, User } from '@/types';

interface FormProps {
    guardian?: Guardian;
    userAccounts: Pick<User, 'id' | 'name' | 'email'>[];
    mode: 'create' | 'edit';
}

export default function Form({ guardian, userAccounts, mode }: FormProps) {
    const isEdit = mode === 'edit';
    const collecting = usePage<PageProps>().props.privacy?.national_id_collection ?? true;

    const { data, setData, post, patch, processing, errors } = useForm({
        first_name: guardian?.first_name ?? '',
        last_name: guardian?.last_name ?? '',
        phone: guardian?.phone ?? '',
        email: guardian?.email ?? '',
        national_id: guardian?.national_id ?? '',
        user_id: guardian?.user_id ? String(guardian.user_id) : '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (isEdit && guardian) {
            patch(route('guardians.update', guardian.id));
        } else {
            post(route('guardians.store'));
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    {isEdit ? 'Edit Guardian' : 'Add Guardian'}
                </h2>
            }
        >
            <Head title={isEdit ? 'Edit Guardian' : 'Add Guardian'} />

            <div className="py-12">
                <div className="mx-auto max-w-3xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        <form onSubmit={submit} className="space-y-6">
                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel htmlFor="first_name" value="First Name" />
                                    <TextInput
                                        id="first_name"
                                        type="text"
                                        value={data.first_name}
                                        onChange={(e) => setData('first_name', e.target.value)}
                                        className="mt-1 block w-full"
                                        autoFocus
                                    />
                                    <InputError message={errors.first_name} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="last_name" value="Last Name" />
                                    <TextInput
                                        id="last_name"
                                        type="text"
                                        value={data.last_name}
                                        onChange={(e) => setData('last_name', e.target.value)}
                                        className="mt-1 block w-full"
                                    />
                                    <InputError message={errors.last_name} className="mt-2" />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <InputLabel htmlFor="phone" value="Phone" />
                                    <TextInput
                                        id="phone"
                                        type="text"
                                        value={data.phone}
                                        onChange={(e) => setData('phone', e.target.value)}
                                        className="mt-1 block w-full"
                                        placeholder="05XXXXXXXX"
                                    />
                                    <InputError message={errors.phone} className="mt-2" />
                                </div>
                                <div>
                                    <InputLabel htmlFor="email" value="Email" />
                                    <TextInput
                                        id="email"
                                        type="email"
                                        value={data.email}
                                        onChange={(e) => setData('email', e.target.value)}
                                        className="mt-1 block w-full"
                                    />
                                    <InputError message={errors.email} className="mt-2" />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    {collecting ? (
                                        <>
                                            <InputLabel htmlFor="national_id" value="National ID" />
                                            <TextInput
                                                id="national_id"
                                                type="text"
                                                value={data.national_id}
                                                onChange={(e) => setData('national_id', e.target.value)}
                                                className="mt-1 block w-full"
                                            />
                                            <InputError message={errors.national_id} className="mt-2" />
                                        </>
                                    ) : (
                                        <p className="mt-6 rounded-md bg-gray-50 px-3 py-2 text-xs text-gray-500">
                                            National ID collection is disabled
                                            (PDPL).
                                        </p>
                                    )}
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="user_id"
                                        value="Linked Login Account (optional)"
                                    />
                                    <Select
                                        id="user_id"
                                        value={data.user_id}
                                        onChange={(e) => setData('user_id', e.target.value)}
                                        className="mt-1 block w-full"
                                    >
                                        <option value="">None</option>
                                        {userAccounts.map((account) => (
                                            <option key={account.id} value={account.id}>
                                                {account.name} ({account.email})
                                            </option>
                                        ))}
                                    </Select>
                                    <InputError message={errors.user_id} className="mt-2" />
                                </div>
                            </div>

                            <div className="flex items-center justify-end gap-4">
                                <Link
                                    href={route('guardians.index')}
                                    className="text-sm text-gray-600 hover:text-gray-900"
                                >
                                    Cancel
                                </Link>
                                <PrimaryButton disabled={processing}>
                                    {isEdit ? 'Update Guardian' : 'Create Guardian'}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
