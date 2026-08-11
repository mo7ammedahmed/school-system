import { CSSProperties } from 'react';
import { ThemeSettings, WelcomeAssets } from '@/types';

/**
 * The public site's signature visual: configured campus media when available,
 * with an architectural dusk scene as the dependable no-asset fallback.
 * Every layer is decorative; page copy remains the accessible hero content.
 */
export default function CampusScene({
    theme,
    assetUrls,
    compact = false,
}: {
    theme: ThemeSettings;
    assetUrls: WelcomeAssets;
    compact?: boolean;
}) {
    return (
        <div
            className={`campus-scene ${compact ? 'campus-scene-compact' : ''}`}
            aria-hidden="true"
        >
            {assetUrls.hero_video_path ? (
                <video
                    className="campus-scene-media"
                    src={assetUrls.hero_video_path}
                    poster={assetUrls.hero_image_path ?? undefined}
                    autoPlay
                    muted
                    loop
                    playsInline
                    preload="metadata"
                />
            ) : assetUrls.hero_image_path ? (
                <img
                    src={assetUrls.hero_image_path}
                    alt=""
                    width="1600"
                    height="1000"
                    fetchPriority="high"
                    className="campus-scene-media"
                />
            ) : (
                <div className="campus-scene-fallback">
                    <span className="campus-scene-aperture" />
                    <span className="campus-scene-skyline campus-scene-skyline-far" />
                    <span className="campus-scene-skyline campus-scene-skyline-near" />
                    <span className="campus-scene-window campus-scene-window-one" />
                    <span className="campus-scene-window campus-scene-window-two" />
                    <span className="campus-scene-window campus-scene-window-three" />
                </div>
            )}

            <div className="campus-scene-wash" />
            <div
                className="campus-scene-accent"
                style={{ '--scene-accent': theme.primary_color } as CSSProperties}
            />
            <div className="campus-scene-grid" />
            <div className="campus-scene-grain" />
        </div>
    );
}
