const SOUND_KEY = 'fb_unread_sound';

/**
 * Whether the arrival chime is enabled. Stored per browser; defaults to on so
 * staff never silently miss a message (the bell dropdown has the toggle).
 */
export function soundEnabled(): boolean {
    try {
        return localStorage.getItem(SOUND_KEY) !== 'off';
    } catch {
        return true;
    }
}

export function setSoundEnabled(enabled: boolean): void {
    try {
        localStorage.setItem(SOUND_KEY, enabled ? 'on' : 'off');
    } catch {
        // Storage unavailable (private mode etc.) — the toggle just won't persist.
    }
}

let audioContext: AudioContext | null = null;

function context(): AudioContext | null {
    try {
        audioContext ??= new AudioContext();
        if (audioContext.state === 'suspended') {
            // The first user gesture (e.g. flipping the toggle) unlocks it.
            void audioContext.resume();
        }
        return audioContext;
    } catch {
        return null;
    }
}

/**
 * Create/resume the audio context inside a user gesture (e.g. flipping the
 * sound toggle) so the first real chime isn't silently blocked by the
 * browser's autoplay policy.
 */
export function primeAudio(): void {
    context();
}

/**
 * A soft two-note chime generated entirely with WebAudio — no asset files, no
 * network. Best-effort: browsers without audio or before a user gesture simply
 * stay silent.
 */
export function playChime(): void {
    const audio = context();
    if (!audio) return;

    const now = audio.currentTime;

    // A5 → D6, a gentle "ding" that fits a school rather than an alarm.
    [880, 1174.66].forEach((freq, index) => {
        const oscillator = audio.createOscillator();
        const gain = audio.createGain();

        oscillator.type = 'sine';
        oscillator.frequency.value = freq;

        const start = now + index * 0.13;
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(0.06, start + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.5);

        oscillator.connect(gain).connect(audio.destination);
        oscillator.start(start);
        oscillator.stop(start + 0.55);
    });
}
