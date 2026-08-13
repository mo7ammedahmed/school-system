#!/usr/bin/env node
/**
 * WCAG 2.x contrast calculator for the design-system palette.
 *
 * Usage: node scripts/contrast-check.mjs
 *
 * Prints a table of every named pair with its ratio and an AA verdict
 * (4.5:1 normal text, 3:1 large text).
 */

function hexToRgb(hex) {
    const h = hex.replace('#', '');
    return [
        parseInt(h.slice(0, 2), 16),
        parseInt(h.slice(2, 4), 16),
        parseInt(h.slice(4, 6), 16),
    ];
}

function blend(fg, bg, alpha) {
    return fg.map((c, i) => Math.round(c * alpha + bg[i] * (1 - alpha)));
}

function lum(c) {
    const lin = c.map((v) => {
        const s = v / 255;
        return s <= 0.04045 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * lin[0] + 0.7152 * lin[1] + 0.0722 * lin[2];
}

function contrast(a, b) {
    const l1 = lum(a);
    const l2 = lum(b);
    const [hi, lo] = l1 > l2 ? [l1, l2] : [l2, l1];
    return (hi + 0.05) / (lo + 0.05);
}

/** Named rgba(250,249,246,a) over a dark background. */
function whiteAlpha(alpha, bg) {
    const fg = [250, 249, 246];
    return blend(fg, bg, alpha);
}

const STAGE = hexToRgb('#0a0806'); // public --stage / --public-midnight
const NAVY = hexToRgb('#14110d'); // public elevated surface
const SHELL = hexToRgb('#0d0b09'); // dashboard --app-bg
const PAPER = hexToRgb('#efe9dc'); // warm paper
const GOLD = hexToRgb('#d9b463');
const WHITE = hexToRgb('#faf9f6');
const INK = hexToRgb('#0a0806');
const MUTED = hexToRgb('#a8a4a0');
const NAV = hexToRgb('#b8b2ac');
const OK = hexToRgb('#6fae7c');
const WARN = hexToRgb('#d9a441');
const DANGER = hexToRgb('#c96a5a');
const DANGER_STRONG = hexToRgb('#a84d3f');

const rows = [
    // Public site
    ['ivory on stage (body)', WHITE, STAGE, 'normal'],
    ['muted on stage (lede)', MUTED, STAGE, 'normal'],
    ['muted on navy (stat labels)', MUTED, NAVY, 'normal'],
    ['nav links on nav pill', NAV, blend(hexToRgb('#17130e'), STAGE, 0.86), 'normal'],
    ['gold on stage (kicker/stat)', GOLD, STAGE, 'large'],
    ['ink on gold CTA band', INK, GOLD, 'normal'],
    ['ink on white pill', INK, WHITE, 'normal'],
    ['white/40 on stage', whiteAlpha(0.4, STAGE), STAGE, 'normal'],
    ['white/45 on stage', whiteAlpha(0.45, STAGE), STAGE, 'normal'],
    ['white/50 on stage', whiteAlpha(0.5, STAGE), STAGE, 'normal'],
    ['white/55 on stage', whiteAlpha(0.55, STAGE), STAGE, 'normal'],
    ['white/60 on stage (kicker)', whiteAlpha(0.6, STAGE), STAGE, 'normal'],
    ['white/72 on stage', whiteAlpha(0.72, STAGE), STAGE, 'normal'],
    ['accreditation white/52 on strip', whiteAlpha(0.52, blend(hexToRgb('#060504'), STAGE, 0.72)), STAGE, 'normal'],
    // Dashboard
    ['app-fg white/90 on shell', whiteAlpha(0.9, SHELL), SHELL, 'normal'],
    ['app-fg-soft white/70 on shell', whiteAlpha(0.7, SHELL), SHELL, 'normal'],
    ['app-fg-muted white/50 on shell', whiteAlpha(0.5, SHELL), SHELL, 'normal'],
    ['white/40 on shell', whiteAlpha(0.4, SHELL), SHELL, 'normal'],
    ['white/35 on shell', whiteAlpha(0.35, SHELL), SHELL, 'normal'],
    ['white/30 on shell', whiteAlpha(0.3, SHELL), SHELL, 'normal'],
    ['white/45 on shell', whiteAlpha(0.45, SHELL), SHELL, 'normal'],
    ['white/48 on shell (elevated faint)', whiteAlpha(0.48, SHELL), SHELL, 'normal'],
    ['ok on shell (badge text)', OK, SHELL, 'normal'],
    ['warn on shell', WARN, SHELL, 'normal'],
    ['danger on shell', DANGER, SHELL, 'normal'],
    ['white on danger-strong (badge)', WHITE, DANGER_STRONG, 'normal'],
    ['gold accent on shell', GOLD, SHELL, 'normal'],
    ['ink on gold (pill button)', INK, GOLD, 'normal'],
    // Remapped utility levels (scoped elevation layer)
    ['remap /25 → 0.48 on shell', whiteAlpha(0.48, SHELL), SHELL, 'normal'],
    ['remap /30 → 0.50 on shell', whiteAlpha(0.5, SHELL), SHELL, 'normal'],
    ['remap /35 → 0.53 on shell', whiteAlpha(0.53, SHELL), SHELL, 'normal'],
    ['remap /40 → 0.57 on shell', whiteAlpha(0.57, SHELL), SHELL, 'normal'],
    ['remap /45 → 0.61 on shell', whiteAlpha(0.61, SHELL), SHELL, 'normal'],
    ['placeholder 0.56 on stage', whiteAlpha(0.56, STAGE), STAGE, 'normal'],
];

console.log('Ratio  Verdict  Label');
for (const [label, fg, bg, size] of rows) {
    const ratio = contrast(fg, bg);
    const need = size === 'large' ? 3 : 4.5;
    const pass = ratio >= need;
    console.log(
        `${ratio.toFixed(2).padStart(5)}  ${pass ? 'PASS' : 'FAIL'}    ${label}`,
    );
}
