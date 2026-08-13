import { ReactNode, useEffect, useRef, useState } from 'react';
import { usePrefersReducedMotion } from '@/lib/gsap';
import type * as THREE from 'three';

/**
 * CampusScene3D — the WebGL dusk campus hero (three.js, lazily loaded).
 *
 * Replaces the pure-CSS dusk skyline when WebGL is available and the user has
 * not requested reduced motion. The scene follows the site's Design DNA:
 * warm-black midnight stage, brass-lit windows, hemisphere dusk + warm sunset
 * key lighting, fog for depth. It renders beneath VideoPlate's cinematic
 * overlay stack (legibility wash, accent glow, architectural grid, film grain)
 * and is entirely decorative (aria-hidden).
 *
 * Technique notes (threejs-animation / -materials / -textures):
 * - `THREE.Clock` drives the loop (canonical three.js animation pattern);
 *   `delta` is clamped so a background tab can't cause huge jumps.
 * - All textures are generated procedurally on a 2D canvas (ground dust,
 *   soft star sprite, aperture glow) — no network assets, so the ~150KB
 *   chunk loads instantly and offline.
 * - Windows stay on an `InstancedMesh` with per-instance colour (cheap to
 *   breathe at 60fps); stars use an additive-blended soft sprite; the
 *   aperture glow uses AdditiveBlending so it reads as a light source.
 *
 * `three` is dynamically imported so the chunk never ships to admin surfaces
 * or browsers without WebGL — those get the CSS fallback instead.
 */
function probeWebGL(): boolean {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return false;
    }
    try {
        const canvas = document.createElement('canvas');
        return Boolean(
            window.WebGLRenderingContext &&
                (canvas.getContext('webgl2') || canvas.getContext('webgl')),
        );
    } catch {
        return false;
    }
}

interface WindowSpec {
    x: number;
    y: number;
    z: number;
    brightness: number;
    speed: number;
    phase: number;
}

interface BuildingDef {
    x: number;
    width: number;
    height: number;
    z: number;
}

const NEAR_ROW: BuildingDef[] = [
    { x: -6.2, width: 2.4, height: 3.4, z: -2.6 },
    { x: -3.4, width: 1.9, height: 4.6, z: -2.4 },
    { x: -1.0, width: 1.5, height: 2.9, z: -2.8 },
    { x: 1.1, width: 2.0, height: 5.2, z: -2.5 },
    { x: 3.5, width: 1.7, height: 3.8, z: -2.7 },
    { x: 5.7, width: 2.2, height: 2.6, z: -2.4 },
    { x: 8.0, width: 1.8, height: 3.2, z: -2.9 },
];

const FAR_ROW: BuildingDef[] = [
    { x: -5.4, width: 2.6, height: 2.1, z: -6.2 },
    { x: -2.2, width: 1.8, height: 3.1, z: -6.4 },
    { x: 0.6, width: 2.3, height: 2.4, z: -6.0 },
    { x: 3.4, width: 1.6, height: 2.8, z: -6.3 },
    { x: 6.2, width: 2.4, height: 2.0, z: -6.1 },
];

const rand = (min: number, max: number) => min + Math.random() * (max - min);

/**
 * Procedural texture helper — draw once onto a 2D canvas, wrap it in a
 * THREE.CanvasTexture. Nothing is fetched over the network.
 */
function makeCanvasTexture(
    THREE: typeof import('three'),
    size: number,
    draw: (ctx: CanvasRenderingContext2D) => void,
): THREE.CanvasTexture {
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        draw(ctx);
    }
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

function collectWindows(specs: WindowSpec[], rows: BuildingDef[], dim: number) {
    for (const b of rows) {
        const countX = Math.max(1, Math.floor((b.width - 0.6) / 0.5) + 1);
        const countY = Math.max(1, Math.floor((b.height - 0.7) / 0.62));
        for (let c = 0; c < countX; c += 1) {
            for (let r = 0; r < countY; r += 1) {
                const x =
                    countX === 1
                        ? b.x
                        : b.x - b.width / 2 + 0.3 + (c * (b.width - 0.6)) / (countX - 1);
                const y = 0.5 + (r * (b.height - 0.7)) / countY;
                specs.push({
                    x,
                    y,
                    z: b.z + 0.56,
                    brightness: rand(0.35, 1) * (1 - dim),
                    speed: rand(0.4, 1.3),
                    phase: rand(0, Math.PI * 2),
                });
            }
        }
    }
}

function buildScene(THREE: typeof import('three'), mount: HTMLDivElement): () => void {
    const renderer = new THREE.WebGLRenderer({
        antialias: true,
        alpha: true,
        powerPreference: 'low-power',
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.0;
    mount.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    scene.fog = new THREE.Fog(0x0a0806, 16, 40);

    const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 60);
    camera.position.set(0, 2.0, 11.5);
    camera.lookAt(0, 1.7, -2);

    /* --- Lights: hemisphere dusk + warm sunset key (DNA brass on midnight) */
    const hemi = new THREE.HemisphereLight(0x1d1712, 0x0d0b08, 1.05);
    scene.add(hemi);
    const sun = new THREE.DirectionalLight(0xd9b463, 2.2);
    sun.position.set(-7, 9, 6);
    scene.add(sun);
    const rim = new THREE.DirectionalLight(0xe9cfa2, 0.5);
    rim.position.set(6, 2, 5);
    scene.add(rim);

    const disposables: { dispose: () => void }[] = [renderer];

    /* --- Ground plane: warm-black with a procedural dust-noise texture so
       the apron reads as matter instead of a flat matte fill. */
    const groundTex = makeCanvasTexture(THREE, 256, (ctx) => {
        ctx.fillStyle = '#0c0a07';
        ctx.fillRect(0, 0, 256, 256);
        for (let i = 0; i < 900; i += 1) {
            const a = rand(0.02, 0.09);
            ctx.fillStyle = `rgba(233, 207, 162, ${a.toFixed(3)})`;
            const s = rand(0.6, 1.6);
            ctx.fillRect(rand(0, 256), rand(0, 256), s, s);
        }
    });
    groundTex.wrapS = THREE.RepeatWrapping;
    groundTex.wrapT = THREE.RepeatWrapping;
    groundTex.repeat.set(6, 3);

    const groundGeo = new THREE.PlaneGeometry(60, 26);
    const groundMat = new THREE.MeshStandardMaterial({
        color: 0x0c0a07,
        roughness: 1,
        map: groundTex,
    });
    const ground = new THREE.Mesh(groundGeo, groundMat);
    ground.rotation.x = -Math.PI / 2;
    ground.position.set(0, -0.02, -7);
    scene.add(ground);
    disposables.push(groundTex, groundGeo, groundMat);

    /* --- Buildings: shared box geometry, two depth rows. Standard material
       with low metalness keeps the dusk key light on the facades. */
    const buildingMat = new THREE.MeshStandardMaterial({
        color: 0x15110c,
        roughness: 0.92,
        metalness: 0.04,
    });
    const boxGeo = new THREE.BoxGeometry(1, 1, 1);
    disposables.push(buildingMat, boxGeo);

    const buildings = [...NEAR_ROW, ...FAR_ROW];
    for (const b of buildings) {
        const mesh = new THREE.Mesh(boxGeo, buildingMat);
        mesh.scale.set(b.width, b.height, 1.1);
        mesh.position.set(b.x, b.height / 2, b.z);
        scene.add(mesh);
    }

    /* --- Windows: instanced brass-lit quads, per-instance breathing */
    const windowGeo = new THREE.PlaneGeometry(0.16, 0.22);
    const windowMat = new THREE.MeshBasicMaterial({ color: 0xffffff });
    disposables.push(windowGeo, windowMat);

    const nearWindows: WindowSpec[] = [];
    const farWindows: WindowSpec[] = [];
    collectWindows(nearWindows, NEAR_ROW, 0);
    collectWindows(farWindows, FAR_ROW, 0.45);

    const makeWindowMesh = (specs: WindowSpec[]) => {
        const mesh = new THREE.InstancedMesh(windowGeo, windowMat, specs.length);
        const dummy = new THREE.Object3D();
        const color = new THREE.Color();
        specs.forEach((s, i) => {
            dummy.position.set(s.x, s.y, s.z);
            dummy.updateMatrix();
            mesh.setMatrixAt(i, dummy.matrix);
            color.setHSL(0.11, 0.6, s.brightness * 0.62);
            mesh.setColorAt(i, color);
        });
        mesh.instanceMatrix.needsUpdate = true;
        if (mesh.instanceColor) {
            mesh.instanceColor.needsUpdate = true;
        }
        scene.add(mesh);
        disposables.push(mesh);
        return mesh;
    };

    const nearMesh = makeWindowMesh(nearWindows);
    const farMesh = makeWindowMesh(farWindows);
    const windowColor = new THREE.Color();

    const updateWindows = (t: number) => {
        for (let i = 0; i < nearWindows.length; i += 1) {
            const s = nearWindows[i];
            const l = s.brightness * (0.55 + 0.45 * Math.sin(t * s.speed + s.phase));
            windowColor.setHSL(0.11, 0.6, Math.max(0.06, l * 0.62));
            nearMesh.setColorAt(i, windowColor);
        }
        for (let i = 0; i < farWindows.length; i += 1) {
            const s = farWindows[i];
            const l = s.brightness * (0.55 + 0.45 * Math.sin(t * s.speed + s.phase));
            windowColor.setHSL(0.11, 0.6, Math.max(0.06, l * 0.62));
            farMesh.setColorAt(i, windowColor);
        }
        if (nearMesh.instanceColor) {
            nearMesh.instanceColor.needsUpdate = true;
        }
        if (farMesh.instanceColor) {
            farMesh.instanceColor.needsUpdate = true;
        }
    };

    /* --- Star field: soft radial sprite + additive blending so distant
       points read as tiny glints instead of square pixels. */
    const starSprite = makeCanvasTexture(THREE, 64, (ctx) => {
        const grad = ctx.createRadialGradient(32, 32, 0, 32, 32, 32);
        grad.addColorStop(0, 'rgba(233, 207, 162, 1)');
        grad.addColorStop(0.35, 'rgba(233, 207, 162, 0.45)');
        grad.addColorStop(1, 'rgba(233, 207, 162, 0)');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 64, 64);
    });
    const starCount = 280;
    const starPos = new Float32Array(starCount * 3);
    for (let i = 0; i < starCount; i += 1) {
        starPos[i * 3] = rand(-14, 14);
        starPos[i * 3 + 1] = rand(3, 10);
        starPos[i * 3 + 2] = rand(-24, -9);
    }
    const starGeo = new THREE.BufferGeometry();
    starGeo.setAttribute('position', new THREE.BufferAttribute(starPos, 3));
    const starMat = new THREE.PointsMaterial({
        color: 0xe9cfa2,
        size: 0.16,
        map: starSprite,
        sizeAttenuation: true,
        transparent: true,
        opacity: 0.85,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
    });
    const stars = new THREE.Points(starGeo, starMat);
    scene.add(stars);
    disposables.push(starSprite, starGeo, starMat);

    /* --- Aperture glow (the signature warm light, upper right). Additive
       blending makes it emit rather than sit as a flat disc. */
    const glowTex = makeCanvasTexture(THREE, 256, (ctx) => {
        const grad = ctx.createRadialGradient(128, 128, 8, 128, 128, 128);
        grad.addColorStop(0, 'rgba(250, 249, 246, 0.9)');
        grad.addColorStop(0.18, 'rgba(217, 180, 99, 0.5)');
        grad.addColorStop(0.46, 'rgba(233, 207, 162, 0.14)');
        grad.addColorStop(1, 'rgba(0, 0, 0, 0)');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 256, 256);
    });
    const glowMat = new THREE.MeshBasicMaterial({
        map: glowTex,
        transparent: true,
        depthWrite: false,
        fog: false,
        blending: THREE.AdditiveBlending,
    });
    const glow = new THREE.Mesh(new THREE.PlaneGeometry(9, 9), glowMat);
    glow.position.set(4.6, 5.2, -12);
    scene.add(glow);
    disposables.push(glowTex, glowMat, glow.geometry);

    /* --- Pointer drift (spring-damped, like the CSS parallax language) */
    let pointerX = 0;
    const onPointerMove = (e: PointerEvent) => {
        pointerX = (e.clientX / window.innerWidth) * 2 - 1;
    };
    window.addEventListener('pointermove', onPointerMove, { passive: true });

    /* --- Visibility + resize */
    let running = true;
    const io = new IntersectionObserver(([entry]) => {
        running = entry.isIntersecting;
    }, { threshold: 0 });
    io.observe(mount);

    const resize = () => {
        const w = mount.clientWidth || 1;
        const h = mount.clientHeight || 1;
        renderer.setSize(w, h);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    };
    const ro = new ResizeObserver(resize);
    ro.observe(mount);
    resize();

    /* --- Animation loop: THREE.Clock for frame delta + elapsed time */
    const clock = new THREE.Clock();
    let raf = 0;
    let cameraX = 0;

    const tick = () => {
        raf = requestAnimationFrame(tick);
        if (!running) {
            return;
        }
        const dt = Math.min(clock.getDelta(), 0.1);
        const t = clock.getElapsedTime();
        const target = pointerX * 0.55 + Math.sin(t * 0.09) * 0.14;
        cameraX += (target - cameraX) * Math.min(1, dt * 3.2);
        camera.position.x = cameraX;
        camera.position.y = 2.0 + Math.sin(t * 0.07) * 0.06;
        camera.lookAt(cameraX * 0.55, 1.7, -2);
        updateWindows(t);
        stars.rotation.y = t * 0.004;
        renderer.render(scene, camera);
    };
    raf = requestAnimationFrame(tick);

    /* --- Cleanup */
    return () => {
        cancelAnimationFrame(raf);
        window.removeEventListener('pointermove', onPointerMove);
        io.disconnect();
        ro.disconnect();
        scene.traverse((obj) => {
            const mesh = obj as THREE.Mesh;
            if (mesh.geometry) {
                mesh.geometry.dispose();
            }
            const mat = mesh.material as THREE.Material | THREE.Material[] | undefined;
            if (Array.isArray(mat)) {
                mat.forEach((m) => m.dispose());
            } else if (mat) {
                mat.dispose();
            }
        });
        disposables.forEach((d) => d.dispose());
        renderer.dispose();
        if (renderer.domElement.parentNode === mount) {
            mount.removeChild(renderer.domElement);
        }
    };
}

export default function CampusScene3D({ fallback }: { fallback: ReactNode }) {
    const reduced = usePrefersReducedMotion();
    const mountRef = useRef<HTMLDivElement>(null);
    const [supported] = useState(probeWebGL);

    useEffect(() => {
        const mount = mountRef.current;
        if (reduced || !supported || !mount) {
            return;
        }
        let disposed = false;
        let cleanup: (() => void) | null = null;

        void (async () => {
            const THREE = await import('three');
            if (disposed || !mount.isConnected) {
                return;
            }
            cleanup = buildScene(THREE, mount);
        })();

        return () => {
            disposed = true;
            cleanup?.();
        };
    }, [reduced, supported]);

    if (reduced || !supported) {
        return <>{fallback}</>;
    }

    return <div ref={mountRef} className="campus-scene-canvas" aria-hidden="true" />;
}
