import VideoPlate from '@/Components/ui/VideoPlate';
import CampusScene3D from '@/Components/Public/CampusScene3D';
import { ThemeSettings, WelcomeAssets } from '@/types';

/**
 * The public site's signature visual, composed from the shared VideoPlate
 * primitive: configured campus media when available, with an architectural
 * dusk scene as the dependable no-asset fallback. When WebGL is available the
 * fallback is the three.js dusk campus (CampusScene3D); otherwise (or under
 * prefers-reduced-motion) it falls back to the pure-CSS skyline. Every layer
 * is decorative; page copy remains the accessible hero content.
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
        <VideoPlate
            videoSrc={assetUrls.hero_video_path ?? undefined}
            poster={assetUrls.hero_image_path ?? undefined}
            imageSrc={assetUrls.hero_image_path ?? undefined}
            accentColor={theme.primary_color}
            className={compact ? 'campus-scene-compact' : ''}
            fallback={
                <CampusScene3D
                    fallback={
                        <div className="campus-scene-fallback">
                            <span className="campus-scene-aperture" />
                            <span className="campus-scene-skyline campus-scene-skyline-far" />
                            <span className="campus-scene-skyline campus-scene-skyline-near" />
                            <span className="campus-scene-window campus-scene-window-one" />
                            <span className="campus-scene-window campus-scene-window-two" />
                            <span className="campus-scene-window campus-scene-window-three" />
                        </div>
                    }
                />
            }
        />
    );
}
