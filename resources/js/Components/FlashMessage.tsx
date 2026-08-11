import { usePage } from '@inertiajs/react';
import { PageProps } from '@/types';

export default function FlashMessage() {
    const { flash } = usePage<PageProps>().props;

    if (!flash?.success && !flash?.error) {
        return null;
    }

    return (
        <div className="no-print pointer-events-none fixed end-4 top-20 z-50 w-[min(24rem,calc(100vw-2rem))] space-y-2">
            {flash.success && (
                <div className="pointer-events-auto rounded-xl border border-green-500/25 bg-green-500/10 px-4 py-3 text-sm text-green-300 shadow-lg backdrop-blur-xl">
                    {flash.success}
                </div>
            )}
            {flash.error && (
                <div className="pointer-events-auto rounded-xl border border-red-500/25 bg-red-500/10 px-4 py-3 text-sm text-red-300 shadow-lg backdrop-blur-xl">
                    {flash.error}
                </div>
            )}
        </div>
    );
}
