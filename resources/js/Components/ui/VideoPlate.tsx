import { CSSProperties, ReactNode } from 'react';

/**
 * VideoPlate — the full-bleed looping media plate of the cinematic design
 * system (§5): media with the object-cover geometry, the two gradient
 * overlays (horizontal legibility wash + bottom fade), the accent glow, the
 * architectural grid and the film grain. Used only on public pages — the
 * dashboard never renders it.
 *
 * The `fallback` node is supplied by the caller (the architectural dusk scene
 * when no campus media is configured); the overlays below are the reusable
 * fade math.
 */
export default function VideoPlate({
    videoSrc,
    poster,
    imageSrc,
    accentColor,
    fallback,
    className = '',
}: {
    videoSrc?: string;
    poster?: string;
    imageSrc?: string;
    accentColor?: string;
    fallback?: ReactNode;
    className?: string;
}) {
    return (
        <div className={`campus-scene ${className}`.trim()} aria-hidden="true">
            {videoSrc ? (
                <video
                    className="campus-scene-media"
                    src={videoSrc}
                    poster={poster}
                    autoPlay
                    muted
                    loop
                    playsInline
                    preload="metadata"
                />
            ) : imageSrc ? (
                <img
                    src={imageSrc}
                    alt=""
                    width="1600"
                    height="1000"
                    fetchPriority="high"
                    className="campus-scene-media"
                />
            ) : (
                fallback
            )}

            <div className="campus-scene-wash" />
            <div
                className="campus-scene-accent"
                style={{ '--scene-accent': accentColor } as CSSProperties}
            />
            <div className="campus-scene-grid" />
            <div className="campus-scene-grain" />
        </div>
    );
}
