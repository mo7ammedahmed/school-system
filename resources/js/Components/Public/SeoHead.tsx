import { Head } from '@inertiajs/react';
import { useEffect } from 'react';

interface SeoHeadProps {
    /** Browser title (Inertia appends the app-name suffix). */
    title: string;
    /** Social title — defaults to the browser title when omitted. */
    ogTitle?: string;
    description?: string;
    keywords?: string;
    image?: string | null;
    url?: string;
    /** School name for og:site_name — defaults to the page title when omitted. */
    siteName?: string;
}

/**
 * Sets or updates a meta tag in the document head, creating it only when the
 * server-rendered one is missing. Updating in place (rather than appending)
 * guarantees the blade-rendered tags are never duplicated after hydration.
 *
 * @param selector  CSS selector for the existing tag, e.g. 'meta[property="og:title"]'.
 * @param attribute The identifying attribute to write on creation ('name' or 'property').
 * @param identity  The value of that identifying attribute, e.g. 'og:title'.
 * @param content   The tag's content value.
 */
function setMeta(
    selector: string,
    attribute: 'name' | 'property',
    identity: string,
    content: string,
) {
    let el = document.head.querySelector<HTMLMetaElement>(selector);

    if (!el) {
        el = document.createElement('meta');
        el.setAttribute(attribute, identity);
        el.setAttribute('content', content);
        document.head.appendChild(el);
        return;
    }

    el.setAttribute('content', content);
}

/**
 * Per-page SEO for the public site. The server renders the initial meta/OG
 * tags in the Blade root view (so crawlers and link-unfurlers see them);
 * this component keeps those same tags in sync when Inertia navigates
 * between public pages without a full page load.
 */
export default function SeoHead({
    title,
    ogTitle,
    description,
    keywords,
    image,
    url,
    siteName,
}: SeoHeadProps) {
    const socialTitle = ogTitle ?? title;

    useEffect(() => {
        // Leaving the public site (e.g. into the authenticated app) must not
        // leave stale social/canonical tags behind — the next page's head is
        // server-rendered without them, so remove what we manage.
        return () => {
            document.head
                .querySelectorAll(
                    'link[rel="canonical"], meta[property^="og:"], meta[name^="twitter:"]',
                )
                .forEach((el) => el.remove());
        };
    }, []);

    useEffect(() => {
        if (description) {
            setMeta('meta[name="description"]', 'name', 'description', description);
            setMeta(
                'meta[property="og:description"]',
                'property',
                'og:description',
                description,
            );
            setMeta(
                'meta[name="twitter:description"]',
                'name',
                'twitter:description',
                description,
            );
        }

        if (keywords) {
            setMeta('meta[name="keywords"]', 'name', 'keywords', keywords);
        }

        if (url) {
            setMeta('meta[property="og:url"]', 'property', 'og:url', url);

            let canonical = document.head.querySelector<HTMLLinkElement>(
                'link[rel="canonical"]',
            );

            if (!canonical) {
                canonical = document.createElement('link');
                canonical.rel = 'canonical';
                document.head.appendChild(canonical);
            }

            canonical.href = url;
        }

        setMeta('meta[property="og:title"]', 'property', 'og:title', socialTitle);
        setMeta('meta[name="twitter:title"]', 'name', 'twitter:title', socialTitle);
        setMeta('meta[property="og:type"]', 'property', 'og:type', 'website');
        setMeta(
            'meta[property="og:site_name"]',
            'property',
            'og:site_name',
            siteName ?? socialTitle,
        );

        if (image) {
            setMeta('meta[property="og:image"]', 'property', 'og:image', image);
            setMeta('meta[name="twitter:image"]', 'name', 'twitter:image', image);
            setMeta('meta[name="twitter:card"]', 'name', 'twitter:card', 'summary_large_image');
        } else {
            setMeta('meta[name="twitter:card"]', 'name', 'twitter:card', 'summary');
        }
    }, [socialTitle, description, keywords, image, url, siteName]);

    return <Head title={title} />;
}
