import { createContext, Dispatch, PropsWithChildren, SetStateAction, useContext, useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import NewActivityToast from '@/Components/NewActivityToast';
import { NotificationSnapshot, PageProps } from '@/types';
import { api } from '@/lib/api';

const POLL_MS = 6000;

interface UnreadContextValue {
    snapshot: NotificationSnapshot | null;
    setSnapshot: Dispatch<SetStateAction<NotificationSnapshot | null>>;
}

const UnreadContext = createContext<UnreadContextValue>({
    snapshot: null,
    setSnapshot: () => {},
});

/**
 * One live unread-count poll shared by every badge in the shell — the top-bar
 * bell, the sidebar bell (mobile), and the Messages nav badge all read the
 * same snapshot, so they can never disagree and only one request fires.
 */
export function UnreadProvider({ children }: PropsWithChildren) {
    const { bell: initial } = usePage<PageProps>().props;
    const [snapshot, setSnapshot] = useState<NotificationSnapshot | null>(initial ?? null);

    // Inertia preserves the layout instance across navigations, so the state
    // initializer above runs only once. Re-sync whenever the server hands us a
    // fresh 'bell' prop — that keeps every badge correct immediately on page
    // load, with the poll keeping it live in between.
    useEffect(() => {
        if (initial) {
            setSnapshot(initial);
        }
    }, [initial]);

    useEffect(() => {
        const load = async () => {
            try {
                setSnapshot(await api<NotificationSnapshot>(route('notifications.poll')));
            } catch {
                // Network hiccup — keep the previous snapshot.
            }
        };

        load();
        const timer = setInterval(load, POLL_MS);
        return () => clearInterval(timer);
    }, []);

    return (
        <UnreadContext.Provider value={{ snapshot, setSnapshot }}>
            <NewActivityToast />
            {children}
        </UnreadContext.Provider>
    );
}

export function useUnread(): UnreadContextValue {
    return useContext(UnreadContext);
}
