import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { api } from '@/lib/api';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

interface WebhookDelivery {
    id: number;
    provider: string;
    tran_ref: string | null;
    cart_id: string | null;
    invoice_number: string | null;
    status: string;
    ip_address: string | null;
    created_at: string;
}

interface GatewayCredentialSet {
    id: number;
    provider: string;
    label: string;
    is_active: boolean;
    readable: boolean;
    fields: string[];
}

interface EditProps {
    provider: string;
    stripeConfigured: boolean;
    paytabsConfigured: boolean;
    moyasarConfigured: boolean;
    moyasarWebhookConfigured: boolean;
    paytabsRegion: string;
    credentials: GatewayCredentialSet[];
    webhookDeliveries: WebhookDelivery[];
}

const deliveryBadge: Record<string, string> = {
    ok: 'bg-emerald-100 text-emerald-800',
    not_authorised: 'bg-amber-100 text-amber-800',
    not_paid: 'bg-amber-100 text-amber-800',
    missing_signature: 'bg-rose-100 text-rose-800',
    invalid_signature: 'bg-rose-100 text-rose-800',
    invalid_secret: 'bg-rose-100 text-rose-800',
    invalid_body: 'bg-rose-100 text-rose-800',
    unknown_transaction: 'bg-gray-100 text-gray-600',
    cart_id_mismatch: 'bg-gray-100 text-gray-600',
    amount_mismatch: 'bg-gray-100 text-gray-600',
};

const deliveryLabel: Record<string, string> = {
    ok: 'Processed',
    not_authorised: 'Not authorised',
    not_paid: 'Not paid',
    missing_signature: 'Missing signature',
    invalid_signature: 'Invalid signature',
    invalid_secret: 'Invalid secret',
    invalid_body: 'Invalid body',
    unknown_transaction: 'Unknown transaction',
    cart_id_mismatch: 'Cart ID mismatch',
    amount_mismatch: 'Amount mismatch',
};

const paytabsRegions: { value: string; label: string }[] = [
    { value: 'sa', label: 'Saudi Arabia' },
    { value: 'uae', label: 'United Arab Emirates' },
    { value: 'egypt', label: 'Egypt' },
    { value: 'oman', label: 'Oman' },
    { value: 'jordan', label: 'Jordan' },
    { value: 'kuwait', label: 'Kuwait' },
    { value: 'iraq', label: 'Iraq' },
    { value: 'morocco', label: 'Morocco' },
    { value: 'qatar', label: 'Qatar' },
    { value: 'global', label: 'Global' },
];

// Machine field names → labels for the saved-set summary (values are never
// exposed — the whole payload is encrypted at rest).
const fieldLabel: Record<string, string> = {
    secret_key: 'Secret key',
    public_key: 'Publishable key',
    profile_id: 'Profile ID',
    server_key: 'Server key',
    region: 'Region',
    webhook_secret: 'Webhook secret',
};

// Which credential fields each provider's set can hold.
const setFields: Record<
    string,
    { name: string; label: string; type: string; placeholder?: string }[]
> = {
    stripe: [
        { name: 'secret_key', label: 'Secret key', type: 'password', placeholder: 'sk_test_…' },
        { name: 'public_key', label: 'Publishable key', type: 'password', placeholder: 'pk_test_…' },
    ],
    paytabs: [
        { name: 'profile_id', label: 'Profile ID', type: 'text', placeholder: '123456' },
        { name: 'server_key', label: 'Server key', type: 'password', placeholder: 'Server key' },
    ],
    moyasar: [
        { name: 'secret_key', label: 'Secret key', type: 'password', placeholder: 'sk_live_…' },
        { name: 'webhook_secret', label: 'Webhook secret', type: 'password', placeholder: 'Webhook shared secret' },
    ],
};

interface TestResult {
    provider: string;
    ok: boolean;
    message: string;
}

export default function Edit({
    provider,
    stripeConfigured,
    paytabsConfigured,
    moyasarConfigured,
    moyasarWebhookConfigured,
    paytabsRegion,
    credentials,
    webhookDeliveries,
}: EditProps) {
    const [testingProvider, setTestingProvider] = useState<string | null>(null);
    const [testResult, setTestResult] = useState<TestResult | null>(null);
    const [savingProvider, setSavingProvider] = useState<string | null>(null);
    const [setError, setSetError] = useState<Record<string, string>>({});
    const [setForms, setSetForms] = useState<Record<string, Record<string, string>>>({});

    const runTest = async (provider: string) => {
        setTestingProvider(provider);
        setTestResult(null);
        try {
            const result = await api<{ ok: boolean; message: string }>(
                route('gateway.test'),
                { method: 'POST', body: JSON.stringify({ provider }) },
            );
            setTestResult({ provider, ok: result.ok, message: result.message });
        } catch {
            setTestResult({
                provider,
                ok: false,
                message: 'The connection check could not run. Please try again.',
            });
        } finally {
            setTestingProvider(null);
        }
    };

    // The test hits the ACTIVE saved set — warn when the add-set form holds
    // typed values that have not been saved yet, so a "not configured" result
    // isn't a mystery (the masked bullets look configured).
    const unsavedKeyTyped = (provider: string) => {
        const form = setForms[provider] ?? {};
        const keyField =
            provider === 'stripe' || provider === 'moyasar' ? 'secret_key' : 'server_key';

        return Boolean(form[keyField]);
    };

    const testButton = (provider: string) => (
        <div className="mt-4">
            <button
                type="button"
                onClick={() => runTest(provider)}
                disabled={testingProvider !== null}
                className="inline-flex items-center gap-2 rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 disabled:opacity-50"
            >
                {testingProvider === provider
                    ? 'Testing…'
                    : 'Test connection'}
            </button>
            {unsavedKeyTyped(provider) && (
                <p className="mt-1.5 text-xs text-amber-600">
                    Testing uses the active saved set — save the credential set
                    first if you changed the keys.
                </p>
            )}
            {testResult?.provider === provider && (
                <p
                    className={`mt-2 text-sm ${
                        testResult.ok ? 'text-green-600' : 'text-red-600'
                    }`}
                >
                    {testResult.ok ? '✓ ' : '✕ '}
                    {testResult.message}
                </p>
            )}
        </div>
    );

    const credentialSets = (provider: string) =>
        credentials.filter((set) => set.provider === provider);

    const activateSet = (id: number) => {
        router.post(route('gateway.credentials.activate', id), {}, { preserveScroll: true });
    };

    const removeSet = (id: number) => {
        if (confirm('Remove this credential set? Checkout will use the remaining sets.')) {
            router.delete(route('gateway.credentials.destroy', id), { preserveScroll: true });
        }
    };

    const saveSet = (provider: string) => {
        setSavingProvider(provider);
        setSetError((prev) => ({ ...prev, [provider]: '' }));

        router.post(
            route('gateway.credentials.store'),
            { provider, ...(setForms[provider] ?? {}) },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSetForms((prev) => ({ ...prev, [provider]: {} }));
                    setSavingProvider(null);
                },
                onError: (errors) => {
                    setSetError((prev) => ({
                        ...prev,
                        [provider]:
                            Object.values(errors)[0] ??
                            'Could not save the credential set.',
                    }));
                    setSavingProvider(null);
                },
            },
        );
    };

    const credentialList = (provider: string) => {
        const sets = credentialSets(provider);

        if (sets.length === 0) {
            return null;
        }

        return (
            <div className="space-y-2">
                <h4 className="text-sm font-semibold text-gray-700">
                    Saved credential sets
                </h4>
                {sets.map((set) => (
                    <div
                        key={set.id}
                        className="flex items-center justify-between gap-3 rounded-md border border-gray-200 bg-white px-3 py-2"
                    >
                        <div className="min-w-0">
                            <div className="flex items-center gap-2">
                                <span className="truncate text-sm font-medium text-gray-900">
                                    {set.label}
                                </span>
                                {set.is_active && (
                                    <span className="inline-flex shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">
                                        Active
                                    </span>
                                )}
                                {!set.readable && (
                                    <span className="inline-flex shrink-0 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-800">
                                        Cannot be read
                                    </span>
                                )}
                            </div>
                            <p className="mt-0.5 text-xs text-gray-500">
                                {set.readable && set.fields.length > 0
                                    ? `Stores ${set.fields
                                          .map((f) => fieldLabel[f] ?? f)
                                          .join(', ')}`
                                    : 'The stored payload could not be decrypted — re-save it with the current app key.'}
                            </p>
                        </div>
                        <div className="flex shrink-0 items-center gap-2">
                            {!set.is_active && (
                                <button
                                    type="button"
                                    onClick={() => activateSet(set.id)}
                                    className="rounded-md border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 shadow-sm transition hover:bg-gray-50"
                                >
                                    Make active
                                </button>
                            )}
                            <button
                                type="button"
                                onClick={() => removeSet(set.id)}
                                className="text-xs font-medium text-red-600 hover:text-red-500"
                            >
                                Remove
                            </button>
                        </div>
                    </div>
                ))}
            </div>
        );
    };

    const setForm = (provider: string) => {
        const form = setForms[provider] ?? {};
        const setValue = (name: string, value: string) =>
            setSetForms((prev) => ({
                ...prev,
                [provider]: { ...(prev[provider] ?? {}), [name]: value },
            }));

        const firstSet = credentialSets(provider).length === 0;

        return (
            <div className="border-t border-gray-200 pt-4">
                <h4 className="text-sm font-semibold text-gray-700">
                    Add a credential set
                </h4>
                <p className="mt-1 text-xs text-gray-500">
                    {firstSet
                        ? 'The first set for a provider becomes active automatically.'
                        : 'Save another set of keys (e.g. a different account or region) and toggle it active with a button.'}
                </p>

                <div className="mt-3 space-y-3">
                    <div>
                        <InputLabel value="Name" />
                        <TextInput
                            type="text"
                            value={form.label ?? ''}
                            onChange={(e) => setValue('label', e.target.value)}
                            className="mt-1 block w-full"
                            placeholder="e.g. Production account"
                            autoComplete="off"
                        />
                    </div>

                    {setFields[provider]?.map((field) => (
                        <div key={field.name}>
                            <InputLabel value={field.label} />
                            <TextInput
                                type={field.type}
                                value={form[field.name] ?? ''}
                                onChange={(e) => setValue(field.name, e.target.value)}
                                className="mt-1 block w-full"
                                placeholder={field.placeholder}
                                autoComplete="off"
                            />
                        </div>
                    ))}

                    {provider === 'paytabs' && (
                        <div>
                            <InputLabel value="Region" />
                            <select
                                value={form.region ?? paytabsRegion}
                                onChange={(e) => setValue('region', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                {paytabsRegions.map((region) => (
                                    <option key={region.value} value={region.value}>
                                        {region.label}
                                    </option>
                                ))}
                            </select>
                            <p className="mt-1.5 text-xs text-gray-400">
                                Must match the region of the PayTabs account
                                behind the profile ID — the API host differs per
                                region and a mismatched host fails
                                authentication.
                            </p>
                        </div>
                    )}

                    <button
                        type="button"
                        onClick={() => saveSet(provider)}
                        disabled={savingProvider !== null}
                        className="inline-flex items-center gap-2 rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500 disabled:opacity-50"
                    >
                        {savingProvider === provider
                            ? 'Saving…'
                            : 'Save credential set'}
                    </button>

                    {setError[provider] && (
                        <p className="text-sm text-red-600">{setError[provider]}</p>
                    )}
                </div>
            </div>
        );
    };

    const { data, setData, put, errors, processing } = useForm({
        gateway_provider: provider,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put(route('gateway.update'), { preserveScroll: true });
    };

    const anyKeysConfigured =
        stripeConfigured ||
        paytabsConfigured ||
        moyasarConfigured ||
        moyasarWebhookConfigured ||
        credentials.length > 0;

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Payment Gateway
                </h2>
            }
        >
            <Head title="Payment Gateway" />

            <div className="py-12">
                <div className="mx-auto max-w-2xl sm:px-6 lg:px-8">
                    <FlashMessage />

                    <div className="bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 className="text-base font-semibold text-gray-800">
                            Provider
                        </h3>
                        <p className="mt-1 text-sm text-gray-500">
                            Credential sets are encrypted at rest in the
                            database — never written to .env. You can store
                            several sets per provider (e.g. live and test
                            accounts) and toggle which one is active. Moyasar
                            processes credit / debit cards on its hosted
                            payment page, PayTabs handles Apple Pay (plus
                            cards), and Stripe Checkout is also available. When
                            both are configured, payers choose “card” (Moyasar)
                            or “Apple Pay” (PayTabs).
                        </p>

                        <form onSubmit={submit} className="mt-6 space-y-6">
                            <div>
                                <InputLabel htmlFor="gateway_provider" value="Active provider" />
                                <select
                                    id="gateway_provider"
                                    value={data.gateway_provider}
                                    onChange={(e) =>
                                        setData(
                                            'gateway_provider',
                                            e.target.value,
                                        )
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 bg-gray-50"
                                >
                                    <option value="manual">
                                        Offline / test mode
                                    </option>
                                    <option value="moyasar">
                                        Moyasar (cards)
                                    </option>
                                    <option value="paytabs">
                                        PayTabs (mada / Apple Pay / cards)
                                    </option>
                                    <option value="stripe">Stripe</option>
                                </select>
                            </div>

                            {data.gateway_provider === 'stripe' && (
                                <div className="space-y-6 rounded-lg bg-gray-50 p-4">
                                    <p className="text-sm text-gray-500">
                                        {stripeConfigured
                                            ? 'Stripe keys are configured — the active set below is used for checkout.'
                                            : 'Save a credential set to enable live checkout sessions.'}
                                    </p>

                                    {credentialList('stripe')}
                                    {setForm('stripe')}
                                    {testButton('stripe')}
                                </div>
                            )}

                            {data.gateway_provider === 'moyasar' && (
                                <div className="space-y-6 rounded-lg bg-gray-50 p-4">
                                    <p className="text-sm text-gray-500">
                                        {moyasarConfigured
                                            ? 'Moyasar keys are configured — the active set below is used for card payments.'
                                            : 'Save your Moyasar secret key (Moyasar dashboard → Settings → API Keys) to accept card payments on the hosted invoice page.'}
                                    </p>

                                    {credentialList('moyasar')}
                                    {setForm('moyasar')}
                                    <p className="text-xs text-gray-400">
                                        {moyasarWebhookConfigured
                                            ? 'A webhook secret is stored — register the webhook in the Moyasar dashboard → Settings → Webhooks with this URL to settle browser-closed payments.'
                                            : 'For browser-closed payments to settle, register the webhook in the Moyasar dashboard → Settings → Webhooks with this URL and add the shared secret to a credential set.'}
                                    </p>
                                    {testButton('moyasar')}
                                </div>
                            )}

                            {data.gateway_provider === 'paytabs' && (
                                <div className="space-y-6 rounded-lg bg-gray-50 p-4">
                                    <p className="text-sm text-gray-500">
                                        {paytabsConfigured
                                            ? 'PayTabs keys are configured — the active set below is used for Apple Pay and cards.'
                                            : 'Save your PayTabs profile ID and server key (PayTabs dashboard → Developers → Key management). The payment page is restricted to mada, Apple Pay and cards.'}
                                    </p>

                                    {credentialList('paytabs')}
                                    {setForm('paytabs')}
                                    {testButton('paytabs')}
                                </div>
                            )}

                            <div className="flex items-center gap-4">
                                <PrimaryButton disabled={processing}>
                                    Save Gateway Settings
                                </PrimaryButton>

                                {anyKeysConfigured && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    'Remove all stored gateway keys and credential sets?',
                                                )
                                            ) {
                                                router.delete(
                                                    route('gateway.clear-keys'),
                                                );
                                            }
                                        }}
                                        className="text-sm font-medium text-red-600 hover:text-red-500"
                                    >
                                        Remove stored keys
                                    </button>
                                )}
                            </div>
                        </form>
                    </div>

                    <div className="mt-6 bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 className="text-base font-semibold text-gray-800">
                            Webhook deliveries
                        </h3>
                        <p className="mt-1 text-sm text-gray-500">
                            Recent PayTabs and Moyasar hits (newest first).
                            Every notification is recorded here with its
                            outcome — even rejected ones — so a payment that
                            never settled can be traced back to what the
                            provider sent.
                        </p>

                        {webhookDeliveries.length === 0 ? (
                            <p className="mt-4 rounded-lg bg-gray-50 px-4 py-6 text-center text-sm text-gray-500">
                                No webhook deliveries yet — provider
                                notifications will appear here once payments
                                go through the hosted pages.
                            </p>
                        ) : (
                            <div className="mt-4 overflow-x-auto">
                                <table className="min-w-full divide-y divide-gray-200">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                When
                                            </th>
                                            <th className="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                Provider
                                            </th>
                                            <th className="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                Status
                                            </th>
                                            <th className="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                Invoice
                                            </th>
                                            <th className="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                                Transaction
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-200 bg-white">
                                        {webhookDeliveries.map((delivery) => (
                                            <tr key={delivery.id}>
                                                <td className="whitespace-nowrap px-4 py-2.5 text-sm text-gray-500">
                                                    {new Date(
                                                        delivery.created_at,
                                                    ).toLocaleString()}
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-2.5">
                                                    <span
                                                        className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wide ${
                                                            delivery.provider ===
                                                            'paytabs'
                                                                ? 'bg-indigo-100 text-indigo-800'
                                                                : 'bg-emerald-100 text-emerald-800'
                                                        }`}
                                                    >
                                                        {delivery.provider}
                                                    </span>
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-2.5">
                                                    <span
                                                        className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                            deliveryBadge[
                                                                delivery.status
                                                            ] ??
                                                            'bg-gray-100 text-gray-700'
                                                        }`}
                                                    >
                                                        {deliveryLabel[
                                                            delivery.status
                                                        ] ??
                                                            delivery.status}
                                                    </span>
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-2.5 text-sm font-medium text-gray-900">
                                                    {delivery.invoice_number ??
                                                        '—'}
                                                </td>
                                                <td className="max-w-40 truncate px-4 py-2.5 font-mono text-xs text-gray-500" title={delivery.tran_ref ?? undefined}>
                                                    {delivery.tran_ref ?? '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
