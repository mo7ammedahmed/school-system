import { Transition } from '@headlessui/react';
import { InertiaLinkProps, Link } from '@inertiajs/react';
import {
    createContext,
    Dispatch,
    MouseEvent,
    PropsWithChildren,
    SetStateAction,
    useContext,
    useEffect,
    useState,
} from 'react';

const DropDownContext = createContext<{
    open: boolean;
    setOpen: Dispatch<SetStateAction<boolean>>;
    toggleOpen: () => void;
}>({
    open: false,
    setOpen: () => {},
    toggleOpen: () => {},
});

const Dropdown = ({ children }: PropsWithChildren) => {
    const [open, setOpen] = useState(false);

    const toggleOpen = () => {
        setOpen((previousState) => !previousState);
    };

    useEffect(() => {
        if (!open) return;

        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') setOpen(false);
        };

        window.addEventListener('keydown', closeOnEscape);
        return () => window.removeEventListener('keydown', closeOnEscape);
    }, [open]);

    return (
        <DropDownContext.Provider value={{ open, setOpen, toggleOpen }}>
            <div className="relative">{children}</div>
        </DropDownContext.Provider>
    );
};

const Trigger = ({
    children,
    className = '',
    ariaLabel,
}: PropsWithChildren<{ className?: string; ariaLabel?: string }>) => {
    const { open, setOpen, toggleOpen } = useContext(DropDownContext);

    return (
        <>
            <button
                type="button"
                onClick={toggleOpen}
                aria-expanded={open}
                aria-haspopup="menu"
                aria-label={ariaLabel}
                className={className}
            >
                {children}
            </button>

            {open && (
                <button
                    type="button"
                    className="fixed inset-0 z-40"
                    onClick={() => setOpen(false)}
                    aria-label="Close menu"
                    tabIndex={-1}
                />
            )}
        </>
    );
};

const Content = ({
    align = 'right',
    width = '48',
    contentClasses = 'py-1',
    children,
}: PropsWithChildren<{
    align?: 'left' | 'right';
    width?: '48';
    contentClasses?: string;
}>) => {
    const { open, setOpen } = useContext(DropDownContext);

    let alignmentClasses = 'origin-top';

    if (align === 'left') {
        alignmentClasses = 'ltr:origin-top-left rtl:origin-top-right start-0';
    } else if (align === 'right') {
        alignmentClasses = 'ltr:origin-top-right rtl:origin-top-left end-0';
    }

    let widthClasses = '';

    if (width === '48') {
        widthClasses = 'w-48';
    }

    return (
        <>
            <Transition
                show={open}
                enter="transition ease-out duration-200"
                enterFrom="opacity-0 scale-95"
                enterTo="opacity-100 scale-100"
                leave="transition ease-in duration-75"
                leaveFrom="opacity-100 scale-100"
                leaveTo="opacity-0 scale-95"
            >
                <div
                    className={`absolute z-50 mt-2 rounded-xl shadow-lg ${alignmentClasses} ${widthClasses}`}
                >
                    <div
                        role="menu"
                        className={
                            `overflow-hidden rounded-xl border border-white/10 bg-[#101013] backdrop-blur-2xl ` +
                            contentClasses
                        }
                    >
                        {children}
                    </div>
                </div>
            </Transition>
        </>
    );
};

const DropdownLink = ({
    className = '',
    children,
    ...props
}: InertiaLinkProps) => {
    const { setOpen } = useContext(DropDownContext);
    const { onClick, ...linkProps } = props;

    const closeAfterClick = (event: MouseEvent<Element>) => {
        onClick?.(event);
        if (!event.defaultPrevented) setOpen(false);
    };

    return (
        <Link
            {...linkProps}
            onClick={closeAfterClick}
            role="menuitem"
            className={
                'block w-full px-4 py-2 text-start text-sm leading-5 text-white/70 transition duration-150 ease-in-out hover:bg-white/10 hover:text-white focus-visible:bg-white/10 focus-visible:text-white ' +
                className
            }
        >
            {children}
        </Link>
    );
};

Dropdown.Trigger = Trigger;
Dropdown.Content = Content;
Dropdown.Link = DropdownLink;

export default Dropdown;
