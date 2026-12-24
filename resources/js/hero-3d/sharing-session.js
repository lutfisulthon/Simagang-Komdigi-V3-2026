/*
 * Latar 3D hero landing page: suasana Sharing Session peserta magang di BBLSDM Komdigi Makassar.
 * Pemateri berdiri di panggung rumput hijau dengan mikrofon, moderator duduk di kursi kayu dengan laptop, layar proyeksi
 * di dinding berganti slide, dan peserta (sebagian berjas almamater) duduk di meja bundar mendengarkan.
 *
 * Sentuhan agar terasa hidup: napas, kedip, anggukan, kepala peserta mengikuti pemateri lalu ikut menoleh ke layar saat slide
 * berganti, pemateri berjalan dan menunjuk layar, peserta mencatat / merekam dengan ponsel / bertopang dagu, tepuk tangan saat
 * sesi dimulai, satu peserta mengangkat tangan di sesi tanya jawab, bendera bergoyang pelan, debu di sorot proyektor,
 * jam dinding menunjukkan waktu sebenarnya. Tubuh orang adalah mesh ber-skin (bahu, siku, lutut melentur halus).
 *
 * Bidikan film tiap putaran 40 detik: setelah tepuk tangan, kamera mundur keluar lewat jendela ruangan di lantai 2, terus
 * menjauh sampai gedung BBLSDM Komdigi Makassar dan papan namanya terlihat, menahan sejenak, lalu masuk kembali ke ruangan.
 *
 * Dibundel (Three.js ikut, hanya bagian yang dipakai) menjadi public/js/hero-3d.js:
 *   npx esbuild resources/js/hero-3d/sharing-session.js --bundle --minify --format=iife --target=es2019 --legal-comments=none \
 *     --define:__HERO_DEBUG__=false "--banner:js=/*! SIMAGANG hero 3D. Berisi three.js r188 (MIT License, https://threejs.org). *\/" \
 *     --outfile=public/js/hero-3d.js
 *
 * Dipasang dari resources/views/landingpage.blade.php (bagian #hero, saklar $hero3d). Foto lama tetap jadi cadangan: kanvas
 * baru tampil setelah frame pertama siap, dan tidak dijalankan bila WebGL tidak ada atau perangkat terlalu lemah.
 * prefers-reduced-motion: adegan digambar sekali tanpa gerak. Berhenti saat hero tidak terlihat atau tab disembunyikan.
 */
import {
    WebGLRenderer, Scene, PerspectiveCamera, Color, Fog, Group, Mesh, Vector2, Vector3, BufferGeometry, Float32BufferAttribute, LatheGeometry,
    BoxGeometry, CapsuleGeometry, SphereGeometry, CylinderGeometry, ConeGeometry, PlaneGeometry, CircleGeometry, TorusGeometry,
    TubeGeometry, CatmullRomCurve3, MeshStandardMaterial, MeshBasicMaterial, PointsMaterial, Points,
    HemisphereLight, DirectionalLight, PointLight, CanvasTexture, RepeatWrapping, SRGBColorSpace,
    ACESFilmicToneMapping, PCFShadowMap, AdditiveBlending, DoubleSide, PMREMGenerator,
    Bone, Skeleton, SkinnedMesh, Uint16BufferAttribute, Matrix4, Quaternion, Euler, IcosahedronGeometry, BackSide,
} from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

(function () {
    'use strict';

    const host = document.querySelector('[data-hero-3d]');
    if (!host) return;

    const weak = (navigator.hardwareConcurrency || 4) <= 2 || (navigator.deviceMemory && navigator.deviceMemory <= 2)
        || (navigator.connection && navigator.connection.saveData);
    if (weak) return;
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Kait uji (hanya pada build debug; build produksi menghapusnya lewat --define:__HERO_DEBUG__=false).
    const DBG = typeof __HERO_DEBUG__ !== 'undefined' && __HERO_DEBUG__ ? (window.__hero = { off: 0, cam: null }) : null;

    let renderer;
    try { renderer = new WebGLRenderer({ antialias: true, powerPreference: 'high-performance' }); } catch (_) { return; }
    if (!renderer.getContext()) return;

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    renderer.outputColorSpace = SRGBColorSpace;
    renderer.toneMapping = ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = PCFShadowMap;
    const canvas = renderer.domElement;
    canvas.className = 'hero-3d__canvas';
    canvas.setAttribute('aria-hidden', 'true');
    host.appendChild(canvas);

    const PI = Math.PI;
    const scene = new Scene();
    scene.background = new Color('#dce6ee');
    scene.fog = new Fog('#dfe8ef', 70, 360);
    const pmrem = new PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.42;
    pmrem.dispose();

    const camera = new PerspectiveCamera(38, 2, 0.1, 950);

    // ---------- Util ----------
    const mats = new Map();
    function mat(hex, o) {
        const k = hex + (o ? JSON.stringify(o) : '');
        if (!mats.has(k)) mats.set(k, new MeshStandardMaterial(Object.assign({ color: hex, roughness: 0.78, metalness: 0 }, o || {})));
        return mats.get(k);
    }
    const NC = { noCast: true };
    function add(parent, geo, m, x, y, z, opt) {
        const mesh = new Mesh(geo, typeof m === 'string' ? mat(m) : m);
        mesh.position.set(x || 0, y || 0, z || 0);
        mesh.castShadow = !(opt && opt.noCast);
        mesh.receiveShadow = true;
        parent.add(mesh);
        return mesh;
    }
    const rbox = (w, h, d, r) => new RoundedBoxGeometry(w, h, d, 2, r == null ? Math.min(w, h, d) * 0.25 : r);
    const yawTo = (fx, fz, tx, tz) => Math.atan2(-(tx - fx), -(tz - fz));
    const wrap = (a) => Math.atan2(Math.sin(a), Math.cos(a));
    const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
    const smooth = (a, b, x) => { const t = clamp((x - a) / (b - a), 0, 1); return t * t * (3 - 2 * t); };
    const noise = (t, s) => Math.sin(t + s) * 0.5 + Math.sin(t * 2.31 + s * 1.7) * 0.3 + Math.sin(t * 0.37 + s * 0.6) * 0.2;
    const damp = (cur, want, k, dt) => cur + (want - cur) * (1 - Math.exp(-k * dt));

    function canvasTex(w, h, draw) {
        const c = document.createElement('canvas'); c.width = w; c.height = h;
        draw(c.getContext('2d'), w, h);
        const t = new CanvasTexture(c); t.colorSpace = SRGBColorSpace; t.anisotropy = 4;
        t.userData.redraw = () => { draw(c.getContext('2d'), w, h); t.needsUpdate = true; };
        return t;
    }
    function rr(g, x, y, w, h, r) {
        g.beginPath(); g.moveTo(x + r, y); g.arcTo(x + w, y, x + w, y + h, r); g.arcTo(x + w, y + h, x, y + h, r);
        g.arcTo(x, y + h, x, y, r); g.arcTo(x, y, x + w, y, r); g.closePath();
    }
    const FONT = '"Plus Jakarta Sans", "Segoe UI", Arial, sans-serif';

    // ---------- Tekstur ----------
    const floorTex = canvasTex(512, 512, (g) => {
        for (let i = 0; i < 4; i++) for (let j = 0; j < 4; j++) {
            const v = 226 + ((i * 7 + j * 13) % 5) * 2;
            g.fillStyle = `rgb(${v},${v + 2},${v + 4})`; g.fillRect(i * 128, j * 128, 128, 128);
            g.strokeStyle = 'rgba(170,176,184,0.22)'; g.lineWidth = 1.2; g.beginPath();
            g.moveTo(i * 128 + 6, j * 128 + 20 + ((i * 37 + j * 11) % 80));
            g.bezierCurveTo(i * 128 + 40, j * 128 + 10, i * 128 + 80, j * 128 + 110, i * 128 + 124, j * 128 + 60 + ((i + j) % 3) * 12);
            g.stroke();
        }
        g.fillStyle = '#c3c8cd';
        for (let k = 0; k <= 4; k++) { g.fillRect(k * 128 - 1, 0, 2, 512); g.fillRect(0, k * 128 - 1, 512, 2); }
    });
    floorTex.wrapS = floorTex.wrapT = RepeatWrapping; floorTex.repeat.set(25.4 / 2.4, 15.4 / 2.4);

    const turfTex = canvasTex(256, 256, (g) => {
        g.fillStyle = '#2f8a3b'; g.fillRect(0, 0, 256, 256);
        for (let i = 0; i < 2600; i++) {
            const x = (i * 97) % 256, y = (i * 61 + (i >> 3) * 7) % 256;
            g.fillStyle = ['#3a9d47', '#267a31', '#46a953', '#2b8236'][i % 4];
            g.fillRect(x, y, 2, 3);
        }
    });
    turfTex.wrapS = turfTex.wrapT = RepeatWrapping; turfTex.repeat.set(6, 2.2);

    function brandBar(g, w, h) { ['#d6363b', '#1d6fca', '#2dabe2', '#efc400'].forEach((c, i) => { g.fillStyle = c; g.fillRect(i * w / 4, h - 12, w / 4, 12); }); }
    const slideTex = (draw) => canvasTex(1024, 576, draw);
    const SLIDES = [
        slideTex((g, w, h) => {
            const gr = g.createLinearGradient(0, 0, w, h); gr.addColorStop(0, '#ffffff'); gr.addColorStop(1, '#dde9fb');
            g.fillStyle = gr; g.fillRect(0, 0, w, h);
            g.fillStyle = '#1d6fca'; g.font = `700 26px ${FONT}`; g.fillText('SHARING SESSION #12', 70, 130);
            g.fillStyle = '#0b1f44'; g.font = `800 52px ${FONT}`; g.fillText('Membangun Portofolio', 70, 212); g.fillText('Selama Magang', 70, 276);
            g.fillStyle = '#475569'; g.font = `500 28px ${FONT}`; g.fillText('BBLSDM Komdigi Makassar', 70, 350);
            g.fillStyle = '#bfdbfe'; g.beginPath(); g.arc(815, 260, 150, 0, PI * 2); g.fill();
            g.fillStyle = '#1e293b'; rr(g, 712, 196, 206, 128, 12); g.fill();
            g.fillStyle = '#60a5fa'; rr(g, 724, 208, 182, 104, 6); g.fill();
            g.fillStyle = '#334155'; rr(g, 680, 326, 270, 16, 8); g.fill();
            brandBar(g, w, h);
        }),
        slideTex((g, w, h) => {
            const gr = g.createLinearGradient(0, 0, w, 0); gr.addColorStop(0, '#2bb3d1'); gr.addColorStop(1, '#86dceb');
            g.fillStyle = gr; g.fillRect(0, 0, w, h);
            g.fillStyle = '#05303c'; g.font = `800 54px ${FONT}`; g.fillText('Agenda', 70, 110);
            g.fillStyle = 'rgba(5,48,60,.72)'; g.font = `500 24px ${FONT}`; g.fillText('Yang kita bahas hari ini', 70, 152);
            ['Kenali portofolio', 'Dokumentasi tugas', 'Tips presentasi'].forEach((t, i) => {
                const x = 70 + i * 300;
                g.fillStyle = 'rgba(255,255,255,.94)'; rr(g, x, 205, 270, 240, 22); g.fill();
                g.fillStyle = ['#0ea5e9', '#22c55e', '#f59e0b'][i]; g.beginPath(); g.arc(x + 52, 262, 27, 0, PI * 2); g.fill();
                g.fillStyle = '#0f172a'; g.font = `700 25px ${FONT}`; g.fillText(t, x + 28, 336);
                g.fillStyle = '#cbd5e1'; rr(g, x + 28, 362, 200, 12, 6); g.fill(); rr(g, x + 28, 386, 150, 12, 6); g.fill();
            });
            brandBar(g, w, h);
        }),
        slideTex((g, w, h) => {
            g.fillStyle = '#ffffff'; g.fillRect(0, 0, w, h);
            g.fillStyle = '#0b1f44'; g.font = `800 48px ${FONT}`; g.fillText('Progres Logbook Peserta', 70, 100);
            g.fillStyle = '#64748b'; g.font = `500 22px ${FONT}`; g.fillText('Rata-rata kelengkapan per minggu', 70, 138);
            g.fillStyle = '#e2e8f0'; for (let i = 0; i < 5; i++) g.fillRect(90, 200 + i * 62, 860, 2);
            [52, 64, 71, 83, 90, 96].forEach((v, i) => {
                const bh = v * 2.8, x = 120 + i * 140;
                g.fillStyle = i === 5 ? '#1d6fca' : '#93c5fd'; rr(g, x, 470 - bh, 84, bh, 10); g.fill();
                g.fillStyle = '#0f172a'; g.font = `700 22px ${FONT}`; g.fillText(v + '%', x + 14, 458 - bh);
                g.fillStyle = '#64748b'; g.font = `500 20px ${FONT}`; g.fillText('M' + (i + 1), x + 26, 505);
            });
            brandBar(g, w, h);
        }),
        slideTex((g, w, h) => {
            const gr = g.createLinearGradient(0, 0, 0, h); gr.addColorStop(0, '#0b2a5e'); gr.addColorStop(1, '#1d4f9a');
            g.fillStyle = gr; g.fillRect(0, 0, w, h);
            g.fillStyle = '#facc15'; g.beginPath(); g.arc(w / 2, 210, 86, 0, PI * 2); g.fill();
            g.fillStyle = '#0b2a5e'; g.font = `800 120px ${FONT}`; g.textAlign = 'center'; g.fillText('?', w / 2, 252);
            g.fillStyle = '#ffffff'; g.font = `800 56px ${FONT}`; g.fillText('Sesi Tanya Jawab', w / 2, 380);
            g.fillStyle = 'rgba(226,238,255,.8)'; g.font = `500 26px ${FONT}`; g.fillText('Silakan angkat tangan untuk bertanya', w / 2, 428);
            g.textAlign = 'left';
            brandBar(g, w, h);
        }),
    ];

    const clockTex = canvasTex(256, 256, (g) => {
        g.clearRect(0, 0, 256, 256);
        g.fillStyle = '#fbfbfa'; g.beginPath(); g.arc(128, 128, 120, 0, PI * 2); g.fill();
        g.strokeStyle = '#1f2937';
        for (let i = 0; i < 12; i++) {
            const a = i * PI / 6; g.lineWidth = i % 3 ? 3 : 6;
            g.beginPath(); g.moveTo(128 + Math.sin(a) * 100, 128 - Math.cos(a) * 100); g.lineTo(128 + Math.sin(a) * 112, 128 - Math.cos(a) * 112); g.stroke();
        }
        const d = new Date(), hh = d.getHours() % 12 + d.getMinutes() / 60, mm = d.getMinutes() + d.getSeconds() / 60;
        const hand = (a, len, wdt) => { g.lineWidth = wdt; g.lineCap = 'round'; g.beginPath(); g.moveTo(128, 128); g.lineTo(128 + Math.sin(a) * len, 128 - Math.cos(a) * len); g.stroke(); };
        hand(hh * PI / 6, 58, 8); hand(mm * PI / 30, 88, 5);
        g.fillStyle = '#1f2937'; g.beginPath(); g.arc(128, 128, 7, 0, PI * 2); g.fill();
    });
    const grilleTex = canvasTex(128, 128, (g) => {
        g.fillStyle = '#f4f5f6'; g.fillRect(0, 0, 128, 128);
        g.fillStyle = '#cfd3d7'; for (let i = 0; i < 4; i++) { g.fillRect(14, 10 + i * 4, 100, 2); g.fillRect(14, 106 + i * 4, 100, 2); g.fillRect(10 + i * 4, 14, 2, 100); g.fillRect(106 + i * 4, 14, 2, 100); }
        g.fillStyle = '#e6e8ea'; g.fillRect(34, 34, 60, 60);
    });
    const posterTex = canvasTex(128, 170, (g) => {
        g.fillStyle = '#ffffff'; g.fillRect(0, 0, 128, 170);
        g.fillStyle = '#1d6fca'; g.fillRect(0, 0, 128, 22);
        for (let i = 0; i < 9; i++) for (let j = 0; j < 9; j++) if ((i * 7 + j * 5 + i * j) % 3 === 0) { g.fillStyle = '#111827'; g.fillRect(24 + i * 9, 40 + j * 9, 8, 8); }
        g.fillStyle = '#94a3b8'; g.fillRect(20, 136, 88, 6); g.fillRect(30, 148, 68, 6);
    });
    const flagTex = canvasTex(64, 128, (g) => { g.fillStyle = '#d71f26'; g.fillRect(0, 0, 64, 64); g.fillStyle = '#f7f7f7'; g.fillRect(0, 64, 64, 64); });
    const dotTex = canvasTex(32, 32, (g) => {
        const r = g.createRadialGradient(16, 16, 0, 16, 16, 16); r.addColorStop(0, 'rgba(255,255,255,1)'); r.addColorStop(1, 'rgba(255,255,255,0)');
        g.fillStyle = r; g.fillRect(0, 0, 32, 32);
    });

    // ---------- Ruangan ----------
    const room = new Group(); scene.add(room);
    const WALL = '#a9adb1', CEIL = '#f2f3f4';
    const floor = new Mesh(new PlaneGeometry(25.4, 15.4), new MeshStandardMaterial({ map: floorTex, roughness: 0.14, metalness: 0 }));
    floor.rotation.x = -PI / 2; floor.position.set(0.5, 0, -0.5); floor.receiveShadow = true; scene.add(floor);

    add(room, new BoxGeometry(25.4, 4.2, 0.2), WALL, 0.5, 2.1, -8.1, NC);            // dinding depan (panggung)
    add(room, new BoxGeometry(0.2, 4.2, 15.4), WALL, -12.1, 2.1, -0.5, NC);          // kiri
    add(room, new BoxGeometry(0.2, 4.2, 15.4), WALL, 13.1, 2.1, -0.5, NC);           // kanan
    add(room, new BoxGeometry(25.4, 0.1, 15.4), CEIL, 0.5, 4.15, -0.5, NC);          // plafon (dinding belakang = jendela gedung, z 7)
    add(room, new BoxGeometry(25.4, 0.44, 1.3), CEIL, 0.5, 3.88, -7.35, NC);         // plafon turun di depan
    add(room, new BoxGeometry(1.2, 0.44, 15.2), CEIL, 12.45, 3.88, -0.5, NC);

    // Lampu downlight (lingkaran menyala di plafon).
    const glow = new MeshBasicMaterial({ color: '#ffffff', toneMapped: false });
    for (let x = -9; x <= 11; x += 3.4) for (let z = -5; z <= 6; z += 3.2) {
        const c = add(room, new CircleGeometry(0.075, 16), glow, x, 4.095, z, NC); c.rotation.x = PI / 2;
    }
    // AC kaset.
    add(room, rbox(1.0, 0.12, 1.0, 0.03), '#f7f7f7', -0.8, 4.05, -0.8, NC);
    const grille = add(room, new PlaneGeometry(0.86, 0.86), new MeshStandardMaterial({ map: grilleTex, roughness: 0.9 }), -0.8, 3.985, -0.8, NC);
    grille.rotation.x = PI / 2;

    // Pintu terang (kiri) dan pintu kayu, jam dinding, poster QR.
    add(room, new PlaneGeometry(2.3, 2.3), new MeshBasicMaterial({ color: '#f3f7fa', toneMapped: false }), -4.6, 1.15, -7.99, NC);
    [[-5.78, 1.18, 0.07, 2.4], [-3.42, 1.18, 0.07, 2.4]].forEach(([x, y, w, h]) => add(room, new BoxGeometry(w, h, 0.08), '#d7dadd', x, y, -7.96, NC));
    add(room, new BoxGeometry(2.43, 0.07, 0.08), '#d7dadd', -4.6, 2.34, -7.96, NC);
    add(room, rbox(0.42, 0.12, 0.02, 0.01), '#e5e7eb', -4.6, 2.55, -7.98, NC);
    add(room, rbox(1.0, 2.25, 0.06, 0.01), '#86684d', 1.3, 1.125, -7.97, NC);
    add(room, new BoxGeometry(1.14, 2.36, 0.05), '#e7e5e0', 1.3, 1.17, -7.995, NC);
    add(room, new CylinderGeometry(0.235, 0.235, 0.04, 32), '#cfd3d7', -4.6, 3.18, -7.98, NC).rotation.x = PI / 2;
    add(room, new PlaneGeometry(0.43, 0.43), new MeshBasicMaterial({ map: clockTex, transparent: true }), -4.6, 3.18, -7.955, NC);
    add(room, new PlaneGeometry(0.42, 0.56), new MeshStandardMaterial({ map: posterTex, roughness: 0.6 }), 12.1, 1.75, -7.985, NC);
    add(room, new PlaneGeometry(1.0, 2.2), '#6b7280', -11.98, 1.1, 3.2, NC).rotation.y = PI / 2;

    // Panggung rumput sintetis.
    add(room, rbox(9.8, 0.32, 3.45, 0.035), new MeshStandardMaterial({ map: turfTex, roughness: 1 }), 7.8, 0.16, -6.27);
    const STAGE_Y = 0.32;

    // Speaker aktif dengan cincin merah.
    add(room, rbox(0.44, 0.74, 0.4, 0.03), '#151617', 3.45, 0.37, -4.05);
    add(room, new TorusGeometry(0.115, 0.014, 8, 32), new MeshBasicMaterial({ color: '#ff2b2b', toneMapped: false }), 3.45, 0.3, -3.845, NC);
    add(room, new CircleGeometry(0.1, 24), '#0b0b0c', 3.45, 0.3, -3.848, NC);

    // Tiang bendera.
    add(room, new CylinderGeometry(0.16, 0.18, 0.07, 24), '#1f2937', 2.35, 0.035, -7.35);
    add(room, new CylinderGeometry(0.017, 0.017, 2.7, 10), mat('#d9dde1', { metalness: 0.6, roughness: 0.3 }), 2.35, 1.38, -7.35);
    add(room, new SphereGeometry(0.035, 12, 10), mat('#d4a62a', { metalness: 0.7, roughness: 0.3 }), 2.35, 2.75, -7.35, NC);
    const flagGeo = new PlaneGeometry(0.56, 1.5, 6, 12);
    flagGeo.translate(0.28 + 0.02, -0.75, 0);
    const flag = new Mesh(flagGeo, new MeshStandardMaterial({ map: flagTex, side: DoubleSide, roughness: 0.85 }));
    flag.position.set(2.35, 2.68, -7.35); flag.castShadow = true; scene.add(flag);
    const flagBase = flagGeo.attributes.position.array.slice();

    // Kursi kayu, kursi kantor, meja bundar.
    const WOOD = mat('#d2a46a', { roughness: 0.6 });
    function woodChair(parent, x, y, z, yaw) {
        const c = new Group(); c.position.set(x, y, z); c.rotation.y = yaw; parent.add(c);
        add(c, rbox(0.46, 0.045, 0.44, 0.015), WOOD, 0, 0.45, 0);
        [[-0.19, -0.18], [0.19, -0.18], [-0.19, 0.18], [0.19, 0.18]].forEach(([a, b]) => add(c, new CylinderGeometry(0.018, 0.015, 0.45, 8), WOOD, a, 0.225, b));
        [-0.19, 0.19].forEach((a) => add(c, new CylinderGeometry(0.017, 0.017, 0.42, 8), WOOD, a, 0.67, 0.2));
        add(c, rbox(0.44, 0.07, 0.025, 0.01), WOOD, 0, 0.66, 0.205);
        add(c, rbox(0.44, 0.09, 0.025, 0.01), WOOD, 0, 0.84, 0.205);
        return c;
    }
    function officeChair(parent, x, z, yaw) {
        const c = new Group(); c.position.set(x, 0, z); c.rotation.y = yaw; parent.add(c);
        add(c, rbox(0.5, 0.08, 0.48, 0.03), '#a7b84a', 0, 0.46, 0);
        add(c, rbox(0.5, 0.6, 0.05, 0.05), '#f2f2f2', 0, 0.86, 0.22);
        add(c, rbox(0.42, 0.5, 0.03, 0.03), '#8a9099', 0, 0.86, 0.235, NC);
        add(c, new CylinderGeometry(0.03, 0.03, 0.38, 10), '#9ca3af', 0, 0.24, 0);
        for (let i = 0; i < 5; i++) { const leg = add(c, rbox(0.3, 0.03, 0.04, 0.01), '#6b7280', 0, 0.05, 0); leg.rotation.y = i * PI * 0.4; leg.translateX(0.14); }
        return c;
    }
    function roundTable(x, z) {
        add(room, new CylinderGeometry(0.76, 0.76, 0.04, 40), mat('#dcc196', { roughness: 0.5 }), x, 0.745, z);
        add(room, new CylinderGeometry(0.05, 0.05, 0.72, 12), '#f3f4f6', x, 0.37, z);
        add(room, new CylinderGeometry(0.32, 0.34, 0.03, 24), '#f3f4f6', x, 0.015, z);
    }

    // Tata letak peserta: meja bundar dan kursi menghadap panggung.
    const STAGE_T = new Vector3(6.1, 0, -5.9);
    const seats = [];
    const tables = [[-0.4, -2.9], [2.6, -2.6], [1.2, 0.2], [4.6, 0.0], [7.6, -1.6]];
    tables.forEach(([tx, tz], ti) => {
        roundTable(tx, tz);
        const a = Math.atan2(STAGE_T.z - tz, STAGE_T.x - tx);
        [-0.95, 0, 0.95].forEach((k, ki) => {
            const ang = a + PI + k;
            seats.push({ x: tx + Math.cos(ang) * 1.12, z: tz + Math.sin(ang) * 1.12, onTable: ki === 1, office: ti === 1 && ki === 2, table: [tx, tz] });
        });
        // botol minum dan buku di meja
        add(room, new CylinderGeometry(0.035, 0.035, 0.22, 12), mat('#cfe7f5', { roughness: 0.15 }), tx + 0.2, 0.875, tz - 0.15);
        add(room, new CylinderGeometry(0.012, 0.016, 0.03, 8), '#1d6fca', tx + 0.2, 1.0, tz - 0.15, NC);
    });
    [[3.0, -3.75], [4.05, -3.8], [8.9, -3.7], [9.9, -3.6]].forEach(([x, z]) => seats.push({ x, z, onTable: false }));
    seats.forEach((s, i) => {
        s.yaw = yawTo(s.x, s.z, STAGE_T.x, STAGE_T.z) + Math.sin(i * 12.9898) * 0.12;
        if (s.office) officeChair(room, s.x, s.z, s.yaw); else woodChair(room, s.x, 0, s.z, s.yaw);
    });
    // Jaket tersampir di kursi kosong dan tas di lantai.
    const EMPTY = new Set([5, 16]);
    EMPTY.forEach((i) => {
        const s = seats[i]; const g = new Group(); g.position.set(s.x, 0, s.z); g.rotation.y = s.yaw; room.add(g);
        add(g, rbox(0.48, 0.5, 0.08, 0.03), '#6fa8dc', 0, 0.72, 0.235);
        add(g, rbox(0.44, 0.06, 0.3, 0.03), '#6fa8dc', 0, 0.5, 0.05);
    });
    [[seats[0], '#f0a6c0'], [seats[9], '#1f2937'], [seats[12], '#7c6a55']].forEach(([s, c]) => {
        const g = new Group(); g.position.set(s.x, 0, s.z); g.rotation.y = s.yaw; room.add(g);
        add(g, rbox(0.34, 0.3, 0.16, 0.05), c, 0.38, 0.15, 0.05);
    });

    // Kursi panggung: moderator + kursi kosong + meja kecil.
    const MOD_POS = new Vector3(10.4, STAGE_Y, -6.55);
    const modYaw = yawTo(MOD_POS.x, MOD_POS.z, 1.5, 1.5);
    woodChair(room, MOD_POS.x, STAGE_Y, MOD_POS.z, modYaw);
    woodChair(room, 8.7, STAGE_Y, -7.0, yawTo(8.7, -7.0, 1.5, 1.5));
    add(room, new CylinderGeometry(0.22, 0.22, 0.03, 24), WOOD, 9.55, STAGE_Y + 0.5, -6.9);
    [0, 1, 2].forEach((i) => { const a = i * 2.1; add(room, new CylinderGeometry(0.014, 0.014, 0.5, 6), WOOD, 9.55 + Math.cos(a) * 0.16, STAGE_Y + 0.25, -6.9 + Math.sin(a) * 0.16); });
    add(room, new CylinderGeometry(0.05, 0.06, 0.16, 12), '#f8fafc', 9.5, STAGE_Y + 0.6, -6.88);

    // Layar proyeksi di dinding + proyektor gantung + kabel.
    const SCR = { c: new Vector3(7.6, 2.48, -7.975), w: 4.0, h: 2.25 };
    const screenA = new Mesh(new PlaneGeometry(SCR.w, SCR.h), new MeshBasicMaterial({ map: SLIDES[0], toneMapped: false, color: '#e9eef5' }));
    screenA.position.copy(SCR.c); scene.add(screenA);
    const screenB = new Mesh(new PlaneGeometry(SCR.w, SCR.h), new MeshBasicMaterial({ map: SLIDES[1], toneMapped: false, color: '#e9eef5', transparent: true, opacity: 0 }));
    screenB.position.copy(SCR.c).z += 0.004; scene.add(screenB);

    const PROJ = new Vector3(5.6, 3.5, -3.3);
    add(room, new CylinderGeometry(0.02, 0.02, 0.55, 8), '#2b2d31', PROJ.x, 3.85, PROJ.z, NC);
    const proj = new Group(); proj.position.copy(PROJ); room.add(proj);
    add(proj, rbox(0.42, 0.15, 0.34, 0.03), '#1c1d20', 0, 0, 0);
    add(proj, new CylinderGeometry(0.045, 0.05, 0.05, 16), '#0b0c0e', 0.08, 0, 0.18, NC).rotation.x = PI / 2;
    proj.lookAt(SCR.c);
    proj.updateMatrixWorld(true);
    const lens = new Vector3(0.08, 0, 0.2).applyMatrix4(proj.matrixWorld);
    // Kabel daya proyektor naik ke plafon bersama tiang gantungnya.
    add(room, new TubeGeometry(new CatmullRomCurve3([new Vector3(PROJ.x - 0.12, 3.44, PROJ.z + 0.05), new Vector3(PROJ.x - 0.2, 3.62, PROJ.z + 0.02), new Vector3(PROJ.x - 0.22, 4.1, PROJ.z)]), 12, 0.009, 6), '#18191b', 0, 0, 0, NC);

    // Sorot proyektor (kerucut tipis) + debu melayang.
    const right = new Vector3(1, 0, 0), up = new Vector3(0, 1, 0);
    const corner = (u, v) => SCR.c.clone().addScaledVector(right, u * SCR.w).addScaledVector(up, v * SCR.h).setZ(SCR.c.z + 0.01);
    const C = [corner(-0.5, -0.5), corner(0.5, -0.5), corner(0.5, 0.5), corner(-0.5, 0.5)];
    const beamPos = [];
    for (let i = 0; i < 4; i++) { const a = C[i], b = C[(i + 1) % 4]; beamPos.push(lens.x, lens.y, lens.z, a.x, a.y, a.z, b.x, b.y, b.z); }
    const beamGeo = new BufferGeometry(); beamGeo.setAttribute('position', new Float32BufferAttribute(beamPos, 3));
    scene.add(new Mesh(beamGeo, new MeshBasicMaterial({ color: '#cfe0ff', transparent: true, opacity: 0.045, blending: AdditiveBlending, depthWrite: false, side: DoubleSide })));
    const DUST = 110;
    const dustSeed = []; const dustArr = new Float32Array(DUST * 3);
    for (let i = 0; i < DUST; i++) dustSeed.push([Math.random() * 0.8 + 0.12, Math.random() - 0.5, Math.random() - 0.5, Math.random() * 10]);
    const dustGeo = new BufferGeometry(); dustGeo.setAttribute('position', new Float32BufferAttribute(dustArr, 3));
    const dust = new Points(dustGeo, new PointsMaterial({ map: dotTex, color: '#ffffff', size: 0.035, transparent: true, opacity: 0.6, blending: AdditiveBlending, depthWrite: false }));
    scene.add(dust);

    // ---------- Orang ----------
    // Badan dan pakaian adalah mesh ber-skin: satu permukaan menyambung dari pinggang, bahu, sampai lengan dan kaki, jadi
    // bahu, siku, dan lutut melentur halus seperti model karakter animasi (bukan potongan bola dan tabung). Kepala, tangan,
    // dan sepatu menempel kaku pada tulangnya. Kaki dan lengan digerakkan dengan IK dua sendi, telapak kaki tetap menapak.
    const SHX = 0.195;                           // jarak sendi bahu dari garis tengah
    const STAND_Y = 0.915;                       // tinggi pinggul saat berdiri: lutut hampir lurus
    const CH_Y = STAND_Y + 0.07;                 // pangkal tulang dada pada pose ikat (bind)
    const BI = { pelvis: 0, chest: 1, hip: [2, 4], knee: [3, 5], sh: [6, 8], el: [7, 9] };
    const AX = new Vector3(1, 0, 0), AZ = new Vector3(0, 0, 1), ANZ = new Vector3(0, 0, -1);

    // Menyapu penampang superelips di sepanjang cincin. Cincin: pusat c, sumbu u & v (u x v = arah tabung), setengah lebar a
    // (sumbu u), setengah tebal b (sumbu v), eksponen n, bobot tulang [[indeks, bobot], ...].
    function sweep(rings, seg, capStart, capEnd) {
        const pos = [], si = [], sw = [], idx = [];
        const vert = (x, y, z, wts) => {
            pos.push(x, y, z);
            const w4 = wts.filter((w) => w[1] > 1e-4).slice(0, 4);
            const sum = w4.reduce((s, w) => s + w[1], 0) || 1;
            while (w4.length < 4) w4.push([0, 0]);
            w4.forEach(([i, w]) => { si.push(i); sw.push(w / sum); });
        };
        rings.forEach((r) => {
            const e = 2 / (r.n || 2);
            for (let k = 0; k < seg; k++) {
                const th = (k / seg) * PI * 2, cs = Math.cos(th), sn = Math.sin(th);
                const x = Math.sign(cs) * Math.pow(Math.abs(cs), e) * r.a, y = Math.sign(sn) * Math.pow(Math.abs(sn), e) * r.b;
                vert(r.c.x + r.u.x * x + r.v.x * y, r.c.y + r.u.y * x + r.v.y * y, r.c.z + r.u.z * x + r.v.z * y, r.w);
            }
        });
        for (let i = 0; i < rings.length - 1; i++) for (let k = 0; k < seg; k++) {
            const a = i * seg + k, b = i * seg + (k + 1) % seg;
            idx.push(a, b, a + seg, b, b + seg, a + seg);
        }
        const cap = (ri, start) => {
            const r = rings[ri], ci = pos.length / 3; vert(r.c.x, r.c.y, r.c.z, r.w);
            for (let k = 0; k < seg; k++) { const a = ri * seg + k, b = ri * seg + (k + 1) % seg; if (start) idx.push(ci, b, a); else idx.push(ci, a, b); }
        };
        if (capStart) cap(0, true);
        if (capEnd) cap(rings.length - 1, false);
        const g = new BufferGeometry();
        g.setAttribute('position', new Float32BufferAttribute(pos, 3));
        g.setAttribute('skinIndex', new Uint16BufferAttribute(si, 4));
        g.setAttribute('skinWeight', new Float32BufferAttribute(sw, 4));
        g.setIndex(idx); g.computeVertexNormals();
        return g;
    }
    const ring = (c, u, v, a, b, n, w) => ({ c, u, v, a, b, n, w });
    const lerpTable = (tab, s) => {
        if (s <= tab[0][0]) return tab[0].slice(1);
        for (let i = 1; i < tab.length; i++) if (s <= tab[i][0]) {
            const f = (s - tab[i - 1][0]) / (tab[i][0] - tab[i - 1][0]);
            return tab[i].slice(1).map((v, k) => tab[i - 1][k + 1] + (v - tab[i - 1][k + 1]) * f);
        }
        return tab[tab.length - 1].slice(1);
    };

    // y relatif tulang dada, setengah lebar, setengah tebal, geser z (negatif = ke depan), eksponen
    const torsoT = (f) => [[-0.095, 0.157, 0.104, 0.01, 2.6], [-0.05, 0.156, 0.103, 0.008, 2.6], [0.02, 0.149, 0.097, 0.004, 2.5], [0.1, 0.144, 0.094, 0, 2.4],
        [0.18, 0.149, 0.099, -0.006, 2.4], [0.26, 0.157, f ? 0.112 : 0.106, f ? -0.017 : -0.01, 2.5], [0.33, 0.162, 0.107, -0.008, 2.6], [0.39, 0.159, 0.1, -0.002, 2.6],
        [0.43, 0.147, 0.088, 0.004, 2.4], [0.462, 0.124, 0.076, 0.008, 2.2], [0.492, 0.088, 0.064, 0.01, 2.1], [0.515, 0.06, 0.054, 0.01, 2]];
    // Badan atas (baju) + kedua lengan, dan celana (pinggul + kedua kaki). Dibuat sekali, dipakai bersama semua orang.
    const bodyCache = {};
    function bodyGeo(f) {
        if (bodyCache[f]) return bodyCache[f];
        const T = torsoT(f);
        const torso = sweep(T.map(([y, a, b, dz, n]) => {
            const wc = smooth(0.0, 0.16, y);
            return ring(new Vector3(0, CH_Y + y, dz), AX, ANZ, a, b, n, [[BI.chest, wc], [BI.pelvis, 1 - wc]]);
        }), 32, false, true);
        // Lengan baju: berpangkal di dalam bahu, melengkung keluar membentuk otot bahu, lalu turun ke siku dan pergelangan.
        const prof = [[0, 0.03, 0.046], [0.06, 0.045, 0.055], [0.11, 0.056, 0.059], [0.17, 0.054, 0.055], [0.26, 0.048, 0.05], [0.38, 0.042, 0.044], [0.45, 0.043, 0.045], [0.55, 0.038, 0.039], [0.66, 0.035, 0.036]];
        const arms = [0, 1].map((side) => {
            const s = side ? 1 : -1;
            const curve = new CatmullRomCurve3([[0.085, 0.462], [0.15, 0.461], [0.192, 0.44], [0.2, 0.39], [0.198, 0.3], [0.195, 0.155], [0.195, 0.03], [0.195, -0.085]]
                .map(([x, y]) => new Vector3(x * s, CH_Y + y, 0)), false, 'centripetal');
            const L = curve.getLength();
            const near = (py) => { let best = 0, bd = 1e9; for (let i = 0; i <= 240; i++) { const pt = curve.getPointAt(i / 240), d = Math.hypot(pt.x - SHX * s, pt.y - py); if (d < bd) { bd = d; best = i / 240 * L; } } return best; };
            const sJ = near(CH_Y + 0.445), sE = near(CH_Y + 0.155);
            const rs = [];
            for (let i = 0, N = 34; i <= N; i++) {
                const q = i / N, at = q * L, c = curve.getPointAt(q), tg = curve.getTangentAt(q);
                const u = new Vector3().crossVectors(AZ, tg).normalize();
                const [a, b] = lerpTable(prof, at);
                const wu = smooth(sJ - 0.09, sJ + 0.03, at), wf = smooth(sE - 0.035, sE + 0.035, at);
                rs.push(ring(c, u, AZ, a, b, 2, [[BI.chest, 1 - wu], [BI.sh[side], wu * (1 - wf)], [BI.el[side], wf]]));
            }
            return sweep(rs, 18, false, true);
        });
        const hips = sweep([[-0.1, 0.1, 0.07, 0.01, 2.2], [-0.075, 0.136, 0.09, 0.012, 2.3], [-0.035, 0.145, 0.095, 0.013, 2.3], [0.01, 0.143, 0.093, 0.011, 2.3], [0.045, 0.136, 0.089, 0.006, 2.2], [0.065, 0.12, 0.08, 0.004, 2.1]]
            .map(([y, a, b, dz, n]) => ring(new Vector3(0, STAND_Y + y, dz), AX, ANZ, a, b, n, [[BI.pelvis, 1]])), 32, true, true);
        // y relatif sendi pinggul, setengah lebar, setengah tebal, geser z (positif = ke belakang), bobot paha, bobot betis, geser ke dalam
        const LEG = [[0.075, 0.06, 0.075, 0.01, 0, 0, 0.02], [0.03, 0.072, 0.086, 0.01, 0.4, 0, 0.014], [-0.03, 0.078, 0.086, 0.004, 0.8, 0, 0.008], [-0.1, 0.079, 0.084, -0.004, 1, 0, 0.004],
            [-0.2, 0.075, 0.08, -0.008, 1, 0], [-0.3, 0.07, 0.072, -0.006, 1, 0], [-0.38, 0.062, 0.063, -0.002, 0.95, 0.05], [-0.415, 0.058, 0.06, 0, 0.75, 0.25],
            [-0.43, 0.057, 0.059, 0, 0.5, 0.5], [-0.45, 0.056, 0.058, 0.002, 0.25, 0.75], [-0.49, 0.056, 0.06, 0.008, 0, 1], [-0.57, 0.058, 0.064, 0.014, 0, 1],
            [-0.66, 0.053, 0.056, 0.01, 0, 1], [-0.76, 0.047, 0.048, 0.004, 0, 1], [-0.83, 0.049, 0.05, 0, 0, 1]];
        const legs = [0, 1].map((side) => sweep(LEG.map(([dy, a, b, dz, wh, wk, din]) =>
            ring(new Vector3((0.088 - (din || 0)) * (side ? 1 : -1), STAND_Y - 0.01 + dy, dz), AX, AZ, a, b, 2, [[BI.pelvis, 1 - wh - wk], [BI.hip[side], wh], [BI.knee[side], wk]])), 20, false, true));
        bodyCache[f] = { top: mergeGeometries([torso, ...arms]), pants: mergeGeometries([hips, ...legs]) };
        return bodyCache[f];
    }

    // Bagian kaku digabung per bahan (lebih sedikit draw call).
    const M4 = new Matrix4(), Q4 = new Quaternion(), E4 = new Euler(), V4 = new Vector3(), S4 = new Vector3();
    function part(g, x, y, z, rx, ry, rz, sx, sy, sz) {
        const c = g.index ? g.toNonIndexed() : g.clone();
        Object.keys(c.attributes).forEach((k) => { if (k !== 'position' && k !== 'normal') c.deleteAttribute(k); });
        M4.compose(V4.set(x || 0, y || 0, z || 0), Q4.setFromEuler(E4.set(rx || 0, ry || 0, rz || 0)), S4.set(sx == null ? 1 : sx, sy == null ? 1 : sy, sz == null ? 1 : sz));
        return c.applyMatrix4(M4);
    }
    const geoCache = new Map();
    const cached = (key, make) => { if (!geoCache.has(key)) geoCache.set(key, mergeGeometries(make())); return geoCache.get(key); };
    const lathe = (pts) => new LatheGeometry(pts.map(([x, y]) => new Vector2(x, y)), 28);
    const G = {
        sole: new RoundedBoxGeometry(0.104, 0.028, 0.27, 2, 0.012),
        shoe: new RoundedBoxGeometry(0.094, 0.07, 0.23, 3, 0.034),
        neck: new CylinderGeometry(0.05, 0.057, 0.12, 16),
        eye: new SphereGeometry(0.0105, 10, 8),
        emblem: new CircleGeometry(0.022, 16),
    };
    const handGeo = (s) => cached('hand' + s, () => [
        part(new RoundedBoxGeometry(0.07, 0.082, 0.03, 2, 0.013), 0, -0.042, 0),
        part(new RoundedBoxGeometry(0.066, 0.068, 0.022, 2, 0.01), 0, -0.106, -0.006, 0.22),
        part(new CapsuleGeometry(0.012, 0.036, 3, 8), -0.036 * s, -0.034, -0.016, -0.3, 0, 0.5 * s),
    ]);
    const headSkin = () => cached('headSkin', () => [
        part(new SphereGeometry(0.105, 28, 20), 0, 0.105, 0, 0, 0, 0, 0.92, 1.06, 0.98),
        part(new SphereGeometry(0.074, 20, 14), 0, 0.05, -0.022, 0, 0, 0, 0.95, 0.85, 0.95),
        part(new SphereGeometry(0.02, 10, 8), 0.097, 0.1, 0.005, 0, 0, 0, 0.6, 1, 1),
        part(new SphereGeometry(0.02, 10, 8), -0.097, 0.1, 0.005, 0, 0, 0, 0.6, 1, 1),
        part(new SphereGeometry(0.016, 10, 8), 0, 0.083, -0.104),
    ]);
    const hairGeo = (long) => cached('hair' + (long ? 'L' : 'S'), () => [
        part(new SphereGeometry(0.113, 28, 14, 0, PI * 2, 0, PI * 0.5), 0, 0.122, 0.008, 0.3),
        part(new SphereGeometry(0.111, 24, 12, 0, PI, PI * 0.22, PI * 0.5), 0, 0.1, 0.004),
        part(new BoxGeometry(0.034, 0.007, 0.01), 0.037, 0.137, -0.093),
        part(new BoxGeometry(0.034, 0.007, 0.01), -0.037, 0.137, -0.093),
    ].concat(long ? [part(new CapsuleGeometry(0.096, 0.2, 6, 14), 0, 0, 0.065, 0, 0, 0, 1.05, 1, 0.5)] : []));
    const hijabGeo = () => cached('hijab', () => [
        part(new SphereGeometry(0.123, 28, 20), 0, 0.105, 0.03, 0, 0, 0, 1, 1.13, 1.02),
        part(lathe([[0.212, -0.232], [0.224, -0.222], [0.212, -0.19], [0.178, -0.13], [0.14, -0.06], [0.124, 0.0], [0.108, 0.07], [0.07, 0.115], [0, 0.125]]), 0, 0, 0.012, 0, 0, 0, 1, 1, 0.8),
    ]);
    const faceGeo = () => cached('face', () => [
        part(new SphereGeometry(0.091, 24, 18), 0, 0.095, -0.017, 0, 0, 0, 0.94, 1.1, 0.95),
        part(new SphereGeometry(0.016, 10, 8), 0, 0.082, -0.104),
    ]);
    // Titik di permukaan depan badan (untuk tempelan: kemeja di balik jas, lambang almamater).
    function frontZ(x, y) {
        const [a, b, dz, n] = lerpTable(torsoT(0), y);
        return dz - b * Math.pow(Math.max(0, 1 - Math.pow(Math.min(1, Math.abs(x) / a), n)), 1 / n);
    }
    // Kemeja putih di balik jas almamater: segitiga yang menempel mengikuti lengkung dada.
    const veeGeo = (() => {
        const pos = [], idx = [], R = 8;
        for (let r = 0; r <= R; r++) {
            const y = 0.33 + (0.495 - 0.33) * r / R, w = 0.058 * r / R;
            [-w, 0, w].forEach((x) => pos.push(x, y, frontZ(x, y) - 0.0025));
        }
        for (let r = 0; r < R; r++) { const a = r * 3; idx.push(a, a + 4, a + 1, a, a + 3, a + 4, a + 1, a + 5, a + 2, a + 1, a + 4, a + 5); }
        const g = new BufferGeometry(); g.setAttribute('position', new Float32BufferAttribute(pos, 3)); g.setIndex(idx); g.computeVertexNormals();
        return g;
    })();
    const dark = mat('#141414', { roughness: 0.4 });

    // Menghadap -z. Tulang: panggul -> (pinggul -> lutut -> pergelangan kaki), panggul -> dada -> (kepala, bahu -> siku -> tangan).
    function person(o) {
        const S = o.f ? 0.94 : 1;
        const root = new Group(); root.scale.setScalar(S);
        const top = mat(o.top, { roughness: 0.86 });
        const skin = mat(o.skin, { roughness: 0.55 });
        const pants = mat(o.pants || '#23262c', { roughness: 0.9 });
        const shoeUp = mat(o.shoes || '#1b1c1f', { roughness: 0.45 });
        const sole = mat(o.sole || (o.shoes ? '#d6d6d6' : '#0e0e10'), { roughness: 0.7 });
        const hairM = mat(o.hair || '#151312', { roughness: 0.7 });
        const bone = (parent, x, y, z) => { const b = new Bone(); b.position.set(x, y, z); parent.add(b); return b; };
        const pelvis = bone(root, 0, STAND_Y, 0);
        const chest = bone(pelvis, 0, 0.07, 0);
        const legs = [-1, 1].map((s) => {
            const hip = bone(pelvis, 0.088 * s, -0.01, 0), knee = bone(hip, 0, -0.43, 0), ankle = bone(knee, 0, -0.41, 0);
            add(ankle, G.sole, sole, 0, -0.056, -0.045, NC);
            add(ankle, G.shoe, shoeUp, 0, -0.024, -0.035, NC);
            return { hip, knee, ankle, side: s };
        });
        const arms = [-1, 1].map((s) => {
            const sh = bone(chest, SHX * s, 0.445, 0), el = bone(sh, 0, -0.29, 0), hand = bone(el, 0, -0.255, 0);
            add(hand, handGeo(s), skin, 0, 0, 0, NC);
            return { sh, el, hand, side: s };
        });
        root.updateMatrixWorld(true);
        const skel = new Skeleton([pelvis, chest, legs[0].hip, legs[0].knee, legs[1].hip, legs[1].knee, arms[0].sh, arms[0].el, arms[1].sh, arms[1].el]);
        const body = bodyGeo(o.f ? 1 : 0);
        [[body.top, top], [body.pants, pants]].forEach(([g, m]) => {
            const sm = new SkinnedMesh(g, m); sm.castShadow = true; sm.receiveShadow = true; sm.frustumCulled = false;
            root.add(sm); sm.bind(skel);
        });
        if (o.alm) {
            add(chest, veeGeo, mat(o.inner || '#f8fafc', { roughness: 0.8 }), 0, 0, 0, NC);
            const em = add(chest, G.emblem, mat('#e9c44f', { roughness: 0.5 }), -0.085, 0.37, frontZ(-0.085, 0.37) - 0.003, NC); em.rotation.y = PI + 0.4;
        }
        add(chest, G.neck, skin, 0, 0.56, 0, NC);
        const head = new Group(); head.position.y = 0.61; head.rotation.order = 'YXZ'; chest.add(head);
        const hd = new Group(); head.add(hd);                    // proporsi kepala lebih ramping
        let eyes;
        if (o.hijab) {
            hd.scale.set(0.9, 1, 0.95);
            add(hd, faceGeo(), skin, 0, 0, 0, NC);
            add(hd, hijabGeo(), mat(o.hijab, { roughness: 0.92 }), 0, 0, 0);
            eyes = [-1, 1].map((s) => add(hd, G.eye, dark, 0.033 * s, 0.112, -0.099, NC));
        } else {
            hd.scale.set(0.86, 1, 0.94);
            add(hd, headSkin(), skin, 0, 0, 0);
            add(hd, hairGeo(o.long), hairM, 0, 0, 0);
            eyes = [-1, 1].map((s) => add(hd, G.eye, dark, 0.036 * s, 0.112, -0.094, NC));
        }
        return { root, pelvis, chest, head, eyes, legs, arms, o, S, yaw: 0, pitch: 0, stand: 0, blinkAt: Math.random() * 4, seed: Math.random() * 100 };
    }

    // IK dua sendi: rantai menggantung ke -y dan menekuk ke -z (depan). Hasil: [rotasi x bahu, rotasi z bahu, tekuk siku].
    function solve2(x, y, z, L1, L2) {
        const len = Math.hypot(x, y, z) || 1e-6;
        const d = clamp(len, 0.06, L1 + L2 - 0.0015);
        x *= d / len; y *= d / len; z *= d / len;
        const phi = PI - Math.acos(clamp((L1 * L1 + L2 * L2 - d * d) / (2 * L1 * L2), -1, 1));
        const k1 = L1 + L2 * Math.cos(phi), k2 = L2 * Math.sin(phi);
        const b = Math.asin(clamp(x / k1, -1, 1));
        const a = Math.atan2(z, y) - Math.atan2(-k2, -k1 * Math.cos(b));
        return [a, b, phi];
    }
    // Lengan: target pergelangan tangan dalam koordinat dada.
    function reach(arm, tx, ty, tz) {
        const [a, b, phi] = solve2(tx - SHX * arm.side, ty - 0.445, tz, 0.29, 0.255);
        arm.sh.rotation.set(a, 0, b); arm.el.rotation.x = phi;
    }
    // Kaki: target pergelangan kaki dalam koordinat tubuh (lantai y = 0). Lutut menekuk ke belakang (cermin sumbu z),
    // pergelangan kaki menjaga sepatu tetap rata dengan lantai.
    function plant(p, leg, fx, fy, fz) {
        const P = p.pelvis.position;
        const [a, b, phi] = solve2(fx - P.x - 0.088 * leg.side, fy - P.y + 0.01, -(fz - P.z), 0.43, 0.41);
        leg.hip.rotation.set(-a, 0, b); leg.knee.rotation.x = -phi; leg.ankle.rotation.x = a + phi;
    }
    // Duduk (e = 0) sampai berdiri (e = 1) di depan kursi: kaki ditarik ke bawah badan, pinggul maju lalu naik.
    function audienceBody(p, e) {
        const seatY = 0.47 / p.S;
        p.pelvis.position.set(0, seatY + (STAND_Y - seatY) * smooth(0.12, 1, e), -0.26 * smooth(0, 0.75, e));
        const fz = -0.47 + 0.16 * smooth(0, 0.4, e);
        p.legs.forEach((l) => plant(p, l, 0.11 * l.side, 0.07, fz));
    }
    // Berdiri santai dengan perpindahan berat badan pelan (satu lutut sedikit lebih menekuk).
    function standIdle(p, t, sway) {
        const w = Math.sin(t * 0.4 + p.seed) * sway;
        p.pelvis.position.set(w, STAND_Y, 0);
        p.pelvis.rotation.z = -w * 0.8;
        p.legs.forEach((l) => plant(p, l, 0.11 * l.side, 0.07, l.side * 0.025));
    }
    function clap(p, t) {
        const open = 0.028 + Math.max(0, Math.sin(t * (13 + (p.seed % 3)) + p.seed)) * 0.075;
        reach(p.arms[0], -open, 0.4, -0.3); reach(p.arms[1], open, 0.4, -0.3);
        p.arms.forEach((a) => a.hand.rotation.set(0, PI / 2, 0));
    }
    function blink(p, t) {
        if (t > p.blinkAt + 0.13) p.blinkAt = t + 2 + ((p.seed * 7.3 + t) % 4);
        const shut = t > p.blinkAt && t < p.blinkAt + 0.13;
        p.eyes.forEach((e) => { e.scale.y = shut ? 0.15 : 1; });
    }
    // Arah pandang (yaw/pitch) relatif terhadap tubuh, ke titik dunia.
    const tmp = new Vector3(), v3a = new Vector3(), v3b = new Vector3();
    function lookAngles(p, target) {
        p.root.worldToLocal(tmp.copy(target));
        tmp.y -= p.pelvis.position.y + 0.785; tmp.z -= p.pelvis.position.z;
        return [Math.atan2(-tmp.x, -tmp.z), Math.atan2(tmp.y, Math.hypot(tmp.x, tmp.z))];
    }

    const SKIN = ['#e2b18f', '#d49a74', '#c08560', '#ebc2a1', '#b77a55'];
    const AUD = [
        { top: '#b71c1c', alm: 1, hijab: '#1d1f24', f: 1, role: 'listen' },
        { top: '#1d1f24', hair: '#141414', role: 'notes' },
        { top: '#d9a300', alm: 1, hijab: '#7a5c48', f: 1, role: 'listen' },
        { top: '#2f5d46', role: 'chin' },
        { top: '#1f4fa3', alm: 1, role: 'phone' },
        null,
        { top: '#6d1b2b', alm: 1, hair: '#2a1d15', role: 'notes' },
        { top: '#b71c1c', alm: 1, hijab: '#f2f2f2', f: 1, role: 'listen', ask: 1 },
        { top: '#3b5b8a', role: 'whisper' },
        { top: '#c8b79a', hijab: '#4b5563', f: 1, role: 'notes' },
        { top: '#1f6f3a', alm: 1, role: 'listen' },
        { top: '#1d1f24', hijab: '#e7a3b9', f: 1, role: 'whisper' },
        { top: '#d9a300', alm: 1, role: 'listen' },
        { top: '#7c8b6a', hijab: '#3f5f7f', f: 1, role: 'chin' },
        { top: '#b71c1c', alm: 1, long: 1, f: 1, role: 'notes' },
        { top: '#24324d', role: 'listen' },
        null,
        { top: '#1f4fa3', alm: 1, hijab: '#9ca3af', f: 1, role: 'phone' },
        { top: '#f2f2f2', hair: '#2a1d15', role: 'listen' },
        { top: '#6d1b2b', alm: 1, hijab: '#5b2333', f: 1, role: 'listen' },
        { top: '#1d1f24', long: 1, f: 1, role: 'notes' },
    ];
    const audience = [];
    seats.forEach((s, i) => {
        const o = AUD[i % AUD.length];
        if (!o || EMPTY.has(i)) return;
        const p = person(Object.assign({ skin: SKIN[(i * 3) % SKIN.length], pants: o.f ? ['#23262c', '#3a3f4a', '#5b4f41'][i % 3] : ['#23262c', '#2f3a4f', '#8c7a5b'][i % 3] }, o));
        p.root.position.set(s.x, 0, s.z); p.root.rotation.y = s.yaw;
        audienceBody(p, 0);
        p.stander = [3, 9, 11, 12, 15, 18].includes(i);
        p.role = s.onTable ? o.role : (o.role === 'notes' || o.role === 'chin' ? 'listen' : o.role);
        p.onTable = s.onTable;
        p.delay = (i * 0.37) % 0.7;
        p.tableY = 0.765 / p.S - (0.47 / p.S + 0.07);
        if (p.role === 'notes') {
            const g = new Group(); g.position.set(s.x, 0, s.z); g.rotation.y = s.yaw; room.add(g);
            add(g, rbox(0.17, 0.012, 0.24, 0.004), '#fafafa', 0.06, 0.772, -0.5, NC);
            const pen = add(p.arms[1].hand, new CylinderGeometry(0.006, 0.006, 0.13, 6), '#1d4ed8', 0, -0.05, -0.02, NC); pen.rotation.x = 0.6;
        }
        if (p.role === 'phone') {
            const ph = new Group(); ph.position.set(0, 0.7, -0.33); ph.rotation.x = 0.12; p.chest.add(ph);
            add(ph, rbox(0.075, 0.155, 0.009, 0.006), '#111214', 0, 0, 0, NC);
            add(ph, new PlaneGeometry(0.066, 0.142), new MeshBasicMaterial({ color: '#cfe0ff', toneMapped: false }), 0, 0, 0.0055, NC);
            p.phone = ph;
        }
        scene.add(p.root); audience.push(p);
    });
    const asker = audience.find((p) => p.o.ask) || audience[0];

    // Pemateri: almamater merah, hijab putih, celana putih, memegang mikrofon (tangan kiri).
    const pres = person({ top: '#b71c1c', alm: 1, hijab: '#f4f4f4', f: 1, skin: SKIN[0], pants: '#ecebe6', shoes: '#f5f5f5' });
    const mic = new Group(); pres.arms[0].hand.add(mic);
    add(mic, new CylinderGeometry(0.016, 0.012, 0.17, 10), '#121314', 0, -0.06, -0.01, NC);
    add(mic, new SphereGeometry(0.03, 12, 10), mat('#3a3d42', { roughness: 0.4, metalness: 0.4 }), 0, -0.16, -0.012, NC);
    scene.add(pres.root);
    const SPOTS = [[5.4, -5.55], [6.7, -5.45], [5.9, -5.95], [7.1, -5.65]];
    const presState = { x: SPOTS[0][0], z: SPOTS[0][1], yaw: 0, gait: 0, pointW: 0, walk: 0, mx: 0, mz: -1 };

    // Moderator: hijab merah muda, busana hitam, laptop di pangkuan.
    const mod = person({ top: '#1d1f24', hijab: '#e7a3b9', f: 1, skin: SKIN[3], pants: '#1d1f24' });
    mod.root.position.copy(MOD_POS); mod.root.rotation.y = modYaw; audienceBody(mod, 0);
    const lap = new Group(); lap.position.set(0, 0.075, -0.3); mod.pelvis.add(lap);
    add(lap, rbox(0.32, 0.018, 0.22, 0.006), '#c9ced6', 0, 0, 0, NC);
    const lid = new Group(); lid.position.set(0, 0.01, 0.11); lap.add(lid); lid.rotation.x = -1.85;
    add(lid, rbox(0.32, 0.01, 0.22, 0.006), '#c9ced6', 0, 0, -0.11, NC);
    scene.add(mod.root);

    // Staf berdiri di belakang (tangan bersedekap) dan juru foto dokumentasi.
    const staff = person({ top: '#5b6472', hijab: '#d8c3a5', f: 1, skin: SKIN[1], pants: '#2f3a4f' });
    staff.root.position.set(0.3, 0, -6.3); scene.add(staff.root);
    const photog = person({ top: '#1d1f24', hair: '#141414', skin: SKIN[2], pants: '#2f3a4f' });
    photog.root.position.set(10.2, 0, -3.0); scene.add(photog.root);
    const cam = new Group(); photog.chest.add(cam);
    add(cam, rbox(0.15, 0.1, 0.08, 0.015), '#101113', 0, 0, 0, NC);
    add(cam, new CylinderGeometry(0.035, 0.04, 0.08, 14), '#1a1b1e', 0.02, -0.005, -0.07, NC).rotation.x = PI / 2;

    // ---------- Gedung BBLSDM Komdigi Makassar (tampak luar) ----------
    // Ruang sharing session berada di lantai 2. Setelah tepuk tangan, kamera mundur keluar lewat jendela ruangan lalu terus
    // menjauh sampai seluruh muka gedung terlihat, kemudian masuk kembali. Hanya sisi yang terlihat kamera yang dibangun.
    const EXT = { g: -4.6, z: 7.0, x0: -13.9, bays: 10, bw: 3 };
    const BX = (k) => EXT.x0 + k * EXT.bw;            // tepi kiri teluk jendela ke-k
    const EW = EXT.bays * EXT.bw, EXC = EXT.x0 + EW / 2;
    const ext = new Group(); room.add(ext);            // ikut digabung per bahan bersama isi ruangan

    const glassTex = canvasTex(512, 256, (g) => {
        for (let i = 0; i < 4; i++) for (let j = 0; j < 2; j++) {
            const x = i * 128, y = j * 128;
            g.save(); g.beginPath(); g.rect(x, y, 128, 128); g.clip();
            const gr = g.createLinearGradient(0, y, 0, y + 128);
            gr.addColorStop(0, '#b9d4ec'); gr.addColorStop(0.5, '#7aa5cb'); gr.addColorStop(1, '#3b6690');
            g.fillStyle = gr; g.fillRect(x, y, 128, 128);
            g.fillStyle = 'rgba(255,255,255,0.45)'; for (let k = 0; k < 3; k++) g.fillRect(x + 8 + k * 42, y + 12, 28, 3);
            g.fillStyle = 'rgba(18,34,56,0.32)'; g.fillRect(x, y + 80 + ((i * 7 + j * 13) % 16), 128, 48);
            if ((i + j * 2) % 3 === 0) { g.fillStyle = 'rgba(238,240,242,0.8)'; const hh = 26 + ((i * 17 + j * 5) % 48); for (let k = 0; k < hh; k += 5) g.fillRect(x, y + k, 128, 3); }
            g.fillStyle = 'rgba(255,255,255,0.16)'; g.beginPath();
            g.moveTo(x + 30 + i * 11, y); g.lineTo(x + 78 + i * 11, y); g.lineTo(x + 18 + i * 11, y + 128); g.lineTo(x - 30 + i * 11, y + 128); g.fill();
            g.restore();
        }
    });
    let logoImg = null;
    const BRAND = (g, x, y, w, h) => ['#d6363b', '#1d6fca', '#2dabe2', '#efc400'].forEach((c, i) => { g.fillStyle = c; g.fillRect(x + i * w / 4, y, w / 4, h); });
    const signTex = canvasTex(2048, 192, (g, w, h) => {
        g.clearRect(0, 0, w, h);
        const text = 'BBLSDM KOMDIGI MAKASSAR';
        g.font = `800 108px ${FONT}`; if ('letterSpacing' in g) g.letterSpacing = '5px';
        const tw = g.measureText(text).width, lw = logoImg ? h * 1.18 : 0, gap = logoImg ? 44 : 0;
        let x = (w - (lw + gap + tw)) / 2;
        if (logoImg) { g.drawImage(logoImg, x, 2, lw, h - 4); x += lw + gap; }
        g.fillStyle = '#0c4a92'; g.textBaseline = 'middle'; g.fillText(text, x, h / 2 + 6);
    });
    const fasciaTex = canvasTex(1024, 64, (g, w, h) => {
        g.fillStyle = '#f7f8f9'; g.fillRect(0, 0, w, h); BRAND(g, 0, h - 9, w, 9);
        g.font = `800 30px ${FONT}`; g.fillStyle = '#0c4a92'; g.textAlign = 'center'; g.textBaseline = 'middle';
        if ('letterSpacing' in g) g.letterSpacing = '5px';
        g.fillText('BBLSDM KOMDIGI MAKASSAR', w / 2, (h - 9) / 2 + 2);
    });
    if (host.dataset.logo) {
        const im = new Image();
        im.onload = () => { logoImg = im; signTex.userData.redraw(); };
        im.src = host.dataset.logo;
    }
    const grassTex = canvasTex(256, 256, (g) => {
        g.fillStyle = '#6f9a4c'; g.fillRect(0, 0, 256, 256);
        for (let i = 0; i < 3000; i++) { g.fillStyle = ['#7aa555', '#628c42', '#86ad5e', '#5d8540'][i % 4]; g.fillRect((i * 97) % 256, (i * 61 + (i >> 4) * 13) % 256, 2, 2); }
    });
    grassTex.wrapS = grassTex.wrapT = RepeatWrapping; grassTex.repeat.set(160, 160);
    const paveTex = canvasTex(256, 256, (g) => {
        g.fillStyle = '#d9d5cc'; g.fillRect(0, 0, 256, 256);
        for (let i = 0; i < 8; i++) for (let j = 0; j < 8; j++) { const v = 205 + ((i * 5 + j * 3) % 4) * 6; g.fillStyle = `rgb(${v},${v - 3},${v - 10})`; g.fillRect(i * 32 + 1, j * 32 + 1, 30, 30); }
    });
    paveTex.wrapS = paveTex.wrapT = RepeatWrapping; paveTex.repeat.set(12, 4);

    const bandM = mat('#eceeef', { roughness: 0.62 });
    const finM = mat('#d3d8dc', { roughness: 0.4, metalness: 0.3 });
    const frameM = mat('#5b646d', { roughness: 0.45, metalness: 0.5 });
    const glassM = new MeshStandardMaterial({ map: glassTex, roughness: 0.16, metalness: 0.3 });
    const roomGlassM = new MeshStandardMaterial({ color: '#d5e7f3', transparent: true, opacity: 0.13, roughness: 0.05, depthWrite: false });

    // Pita lantai (putih) dan jalur kaca tiap lantai. Lantai 2 (indeks 1) = ruang sharing session.
    const strips = [[-4.3, -0.85], [0.9, 3.75], [5.5, 8.35], [10.1, 12.95]];
    [[-4.6, -4.3, '#7d838b'], [-0.85, 0.9], [3.75, 5.5], [8.35, 10.1], [12.95, 15.2]].forEach(([y0, y1, c]) =>
        add(ext, new BoxGeometry(EW + 0.6, y1 - y0, 0.42), c ? mat(c, { roughness: 0.8 }) : bandM, EXC, (y0 + y1) / 2, EXT.z + 0.21, NC));
    const pane = (w, h, cell) => {
        const g = new PlaneGeometry(w, h), uv = g.attributes.uv;
        for (let i = 0; i < uv.count; i++) uv.setXY(i, ((cell % 4) + uv.getX(i)) / 4, (1 - (Math.floor(cell / 4) % 2 + 1) / 2) + uv.getY(i) / 2);
        return g;
    };
    const roomPanes = [];
    strips.forEach(([y0, y1], f) => {
        for (let k = 0; k < EXT.bays; k++) {
            const inRoom = f === 1 && k >= 1 && k <= 8;
            const xa = BX(k) + 0.14, span = EXT.bw - 0.28, pw = (span - 0.12) / 3, h = y1 - y0, yc = (y0 + y1) / 2;
            for (let m = 0; m < 3; m++) {
                const xc = xa + pw / 2 + m * (pw + 0.06);
                if (inRoom) { const g = new PlaneGeometry(pw, h); g.translate(xc, yc, EXT.z + 0.1); roomPanes.push(g); }
                else add(ext, pane(pw, h, (k * 3 + f * 5 + m) % 8), glassM, xc, yc, EXT.z + 0.1, NC);
                if (m) add(ext, new BoxGeometry(0.06, h, 0.1), frameM, xa + m * (pw + 0.06) - 0.03, yc, EXT.z + 0.13, NC);
            }
            [y0 + 0.03, y1 - 0.03].forEach((y) => add(ext, new BoxGeometry(span, 0.06, 0.1), frameM, BX(k) + EXT.bw / 2, y, EXT.z + 0.13, NC));
        }
    });
    const roomGlass = new Mesh(mergeGeometries(roomPanes), roomGlassM); room.add(roomGlass);
    // Sirip vertikal sepanjang muka gedung, kolom sudut lebih tebal.
    for (let k = 0; k <= EXT.bays; k++) {
        const edge = k === 0 || k === EXT.bays;
        const yTop = edge ? 15.3 : 12.95;
        add(ext, new BoxGeometry(edge ? 0.7 : 0.28, yTop + 4.6, edge ? 0.9 : 0.75), edge ? bandM : finM, BX(k), (yTop - 4.6) / 2, EXT.z + (edge ? 0.45 : 0.375), NC);
    }
    // Papan nama di atap dan kanopi pintu masuk.
    const sign = add(ext, new PlaneGeometry(17, 1.6), new MeshBasicMaterial({ map: signTex, transparent: true, toneMapped: false, color: '#e6ebf2' }), EXC, 14.08, EXT.z + 0.44, NC);
    sign.renderOrder = 1;
    ['#d6363b', '#1d6fca', '#2dabe2', '#efc400'].forEach((c, i) => add(ext, new BoxGeometry(EW / 4, 0.14, 0.04), mat(c, { roughness: 0.5 }), EXT.x0 + EW / 8 + i * EW / 4, 13.06, EXT.z + 0.44, NC));
    add(ext, rbox(9.6, 0.36, 4.6, 0.05), bandM, EXC, -1.0, EXT.z + 0.42 + 2.3, NC);
    add(ext, new PlaneGeometry(9.6, 0.36), new MeshStandardMaterial({ map: fasciaTex, roughness: 0.6 }), EXC, -1.0, EXT.z + 0.42 + 4.61, NC);
    [-3.9, -1.6, 1.6, 3.9].forEach((dx) => add(ext, new CylinderGeometry(0.2, 0.2, 3.4, 16), bandM, EXC + dx, -2.9, EXT.z + 4.6, NC));
    add(ext, new BoxGeometry(5.6, 3.3, 0.12), mat('#34506b', { roughness: 0.12, metalness: 0.55 }), EXC, -2.95, EXT.z + 0.16, NC);   // pintu kaca lobi
    [-2.8, -1.4, 0, 1.4, 2.8].forEach((dx) => add(ext, new BoxGeometry(0.07, 3.3, 0.16), frameM, EXC + dx, -2.95, EXT.z + 0.2, NC));
    // Bangunan atap dan menara antena (khas kantor komunikasi).
    add(ext, new BoxGeometry(9, 2.6, 6), bandM, EXC + 4, 16.5, 1.5, NC);
    add(ext, new BoxGeometry(9.1, 0.2, 6.1), mat('#9aa3ad'), EXC + 4, 17.9, 1.5, NC);
    {
        const TX = EXC - 7.5, TZ = -1, H0 = 15.2, H = 11, red = mat('#d0312d', { roughness: 0.6 }), white = mat('#f1f1f1', { roughness: 0.6 });
        const at = (y) => 1.1 - (y - H0) / H * 0.85;
        for (let i = 0; i < 6; i++) {
            const ya = H0 + i * H / 6, yb = ya + H / 6, m = i % 2 ? white : red;
            for (let l = 0; l < 3; l++) {
                const ang = l * PI * 2 / 3, pa = new Vector3(TX + Math.cos(ang) * at(ya), ya, TZ + Math.sin(ang) * at(ya)), pb = new Vector3(TX + Math.cos(ang) * at(yb), yb, TZ + Math.sin(ang) * at(yb));
                add(ext, new TubeGeometry(new CatmullRomCurve3([pa, pb]), 1, 0.05, 6), m, 0, 0, 0, NC);
                const a2 = ang + PI * 2 / 3, pc = new Vector3(TX + Math.cos(a2) * at(yb), yb, TZ + Math.sin(a2) * at(yb));
                add(ext, new TubeGeometry(new CatmullRomCurve3([pb, pc]), 1, 0.025, 4), white, 0, 0, 0, NC);
                add(ext, new TubeGeometry(new CatmullRomCurve3([pa, pc]), 1, 0.018, 4), white, 0, 0, 0, NC);
            }
        }
        add(ext, new CylinderGeometry(0.04, 0.05, 2.2, 6), white, TX, H0 + H + 1.1, TZ, NC);
        add(ext, new SphereGeometry(0.09, 10, 8), new MeshBasicMaterial({ color: '#ff3b30', toneMapped: false }), TX, H0 + H + 2.25, TZ, NC);
        [[0.6, 4.2, 0.4], [-0.5, 6.6, 2.3]].forEach(([dx, dy, ry]) => {
            const d = add(ext, new CylinderGeometry(0.42, 0.06, 0.22, 18), white, TX + dx, H0 + dy, TZ + 0.5, NC); d.rotation.set(PI / 2, ry, 0);
        });
    }
    // Halaman: rumput, pelataran, trotoar, jalan.
    const ground = new Mesh(new PlaneGeometry(900, 900), new MeshStandardMaterial({ map: grassTex, roughness: 1 }));
    ground.rotation.x = -PI / 2; ground.position.set(0, EXT.g - 0.02, 0); ground.receiveShadow = true; scene.add(ground);
    const flat = (w, d, m, x, z, dy) => { const pl = add(ext, new PlaneGeometry(w, d), m, x, EXT.g + (dy || 0), z, NC); pl.rotation.x = -PI / 2; return pl; };
    flat(46, 15.2, new MeshStandardMaterial({ map: paveTex, roughness: 0.85 }), EXC, EXT.z + 0.4 + 7.6, 0.01);
    flat(900, 3, mat('#cfccc5', { roughness: 0.9 }), 0, 26, 0.015);
    flat(900, 9, mat('#5a5f65', { roughness: 0.95 }), 0, 32, 0.012);
    flat(900, 2.6, mat('#cfccc5', { roughness: 0.9 }), 0, 37.8, 0.015);
    for (let x = -60; x <= 60; x += 6) flat(2.6, 0.16, mat('#f2f2f2'), x, 32, 0.02);
    add(ext, new BoxGeometry(900, 0.16, 0.22), mat('#bdbab3'), 0, EXT.g + 0.08, 27.5, NC);
    add(ext, new BoxGeometry(46, 0.5, 1.1), mat('#4e7b36', { roughness: 1 }), EXC, EXT.g + 0.25, 23.4, NC);   // pagar tanaman
    // Pohon, palem, mobil, lampu jalan, gedung lain di kejauhan.
    const leaf = ['#4f7d3a', '#5d8b43', '#3f6c31'].map((c) => mat(c, { roughness: 0.9 }));
    const bark = mat('#6b5440', { roughness: 0.9 });
    const crown = new IcosahedronGeometry(1, 1);
    function tree(x, z, s) {
        add(ext, new CylinderGeometry(0.16 * s, 0.24 * s, 3 * s, 8), bark, x, EXT.g + 1.5 * s, z, NC);
        [[0, 3.6, 0, 1.9], [0.9, 3.1, 0.4, 1.4], [-0.8, 3.2, -0.3, 1.5], [0.1, 4.4, -0.2, 1.3]].forEach(([dx, dy, dz, r], i) =>
            add(ext, crown, leaf[i % 3], x + dx * s, EXT.g + dy * s, z + dz * s, NC).scale.setScalar(r * s));
    }
    [[-18.5, 12, 1.1], [-22, 4, 1.3], [-17.5, 20.5, 1], [20.5, 11, 1.2], [24, 3, 1.35], [19.5, 20.5, 1], [-16.5, -4, 1.5], [19.5, -5, 1.6],
        [-30, 24, 1.2], [31, 24, 1.2], [-42, 10, 1.4], [44, 12, 1.5]].forEach(([x, z, s]) => tree(x, z, s));
    function palm(x, z) {
        const pts = [0, 1, 2, 3].map((i) => new Vector3(x + Math.sin(i * 0.5) * 0.25, EXT.g + i * 2.3, z));
        add(ext, new TubeGeometry(new CatmullRomCurve3(pts), 8, 0.17, 8), mat('#8a7458', { roughness: 0.9 }), 0, 0, 0, NC);
        const top = pts[3];
        for (let i = 0; i < 9; i++) {
            const a = i * PI * 2 / 9, fr = add(ext, new ConeGeometry(0.3, 3.2, 4), leaf[i % 3], top.x + Math.cos(a) * 1.2, top.y - 0.35, top.z + Math.sin(a) * 1.2, NC);
            fr.scale.set(0.18, 1, 1); fr.rotation.set(0, -a, 0); fr.rotateZ(-PI / 2 - 0.35);
        }
    }
    palm(EXC - 12.4, 20.2); palm(EXC + 9.8, 20.2);
    function car(x, z, c) {
        const body = mat(c, { roughness: 0.3, metalness: 0.45 });
        add(ext, rbox(1.82, 0.62, 4.3, 0.2), body, x, EXT.g + 0.62, z, NC);
        add(ext, rbox(1.6, 0.56, 2.3, 0.22), mat('#1d2732', { roughness: 0.15, metalness: 0.4 }), x, EXT.g + 1.16, z + 0.2, NC);
        [[-0.82, -1.35], [0.82, -1.35], [-0.82, 1.35], [0.82, 1.35]].forEach(([dx, dz]) => add(ext, new CylinderGeometry(0.33, 0.33, 0.24, 14), '#151515', x + dx, EXT.g + 0.33, z + dz, NC).rotation.z = PI / 2);
    }
    car(EXC - 19, 17.5, '#f2f2f2'); car(EXC - 16.2, 17.8, '#9aa3ad'); car(EXC + 14.5, 17.6, '#1f2937'); car(EXC + 17.3, 17.4, '#b91c1c');
    [-30, 30].forEach((x) => {
        add(ext, new CylinderGeometry(0.06, 0.09, 6.2, 8), '#4b5563', x, EXT.g + 3.1, 25.3, NC);
        add(ext, new BoxGeometry(0.06, 0.06, 1.3), '#4b5563', x, EXT.g + 6.1, 24.7, NC);
        add(ext, rbox(0.28, 0.12, 0.55, 0.04), '#e5e7eb', x, EXT.g + 6.02, 24.1, NC);
    });
    const townTex = canvasTex(128, 128, (g) => {
        g.fillStyle = '#ffffff'; g.fillRect(0, 0, 128, 128);
        g.fillStyle = '#9fb3c6'; for (let j = 0; j < 4; j++) for (let i = 0; i < 4; i++) g.fillRect(6 + i * 31, 8 + j * 31, 22, 15);
    });
    townTex.wrapS = townTex.wrapT = RepeatWrapping;
    [[-58, -26, 16, 14, 18, '#e2e5e8'], [52, -22, 14, 18, 16, '#dde3e8'], [-82, -52, 26, 22, 20, '#e6e1d8'], [80, -50, 22, 16, 20, '#dfe5ea'],
        [8, -78, 40, 26, 24, '#dce2e7'], [-40, -66, 18, 12, 18, '#e8e4dc'], [40, -70, 20, 30, 18, '#dbe1e6']].forEach(([x, z, w, h, d, c]) => {
        const g = new BoxGeometry(w, h, d), uv = g.attributes.uv;
        const faces = [[d, h], [d, h], [w, d], [w, d], [w, h], [w, h]];
        for (let i = 0; i < uv.count; i++) { const [fw, fh] = faces[Math.floor(i / 4)]; uv.setXY(i, uv.getX(i) * fw / 12, uv.getY(i) * fh / 12); }
        add(ext, g, new MeshStandardMaterial({ map: townTex, color: c, roughness: 0.9 }), x, EXT.g + h / 2, z, NC);
    });
    // Tiang bendera di pelataran dengan bendera besar yang berkibar.
    const FX = EXC + 12.5, FZ = 14;
    add(ext, rbox(1.6, 0.5, 1.6, 0.06), '#9aa1a8', FX, EXT.g + 0.25, FZ, NC);
    add(ext, new CylinderGeometry(0.07, 0.1, 11.5, 10), mat('#d9dde1', { metalness: 0.6, roughness: 0.3 }), FX, EXT.g + 5.75, FZ, NC);
    add(ext, new SphereGeometry(0.14, 12, 10), mat('#d4a62a', { metalness: 0.7, roughness: 0.3 }), FX, EXT.g + 11.55, FZ, NC);
    const bigFlagGeo = new PlaneGeometry(2.4, 1.6, 12, 8); bigFlagGeo.translate(1.28, -0.8, 0);
    const bigFlag = new Mesh(bigFlagGeo, new MeshStandardMaterial({ map: flagTex, side: DoubleSide, roughness: 0.85 }));
    bigFlag.position.set(FX, EXT.g + 11.3, FZ); scene.add(bigFlag);
    const bigFlagBase = bigFlagGeo.attributes.position.array.slice();
    // Langit: kubah bergradasi dengan awan, mengikuti kamera.
    const skyTex = canvasTex(1024, 512, (g, w, h) => {
        const gr = g.createLinearGradient(0, 0, 0, h);
        gr.addColorStop(0, '#2a62b6'); gr.addColorStop(0.32, '#4c8bd4'); gr.addColorStop(0.45, '#8dbce6'); gr.addColorStop(0.5, '#d2e3f0'); gr.addColorStop(1, '#e3e9ee');
        g.fillStyle = gr; g.fillRect(0, 0, w, h);
        for (let i = 0; i < 28; i++) {
            const cx = (i * 233) % w, cy = h * (0.33 + ((i * 37) % 13) / 100), r = 22 + (i * 13) % 34;
            for (let k = 0; k < 5; k++) {
                const x = cx + (k - 2) * r * 0.7, y = cy + Math.sin(k * 1.7 + i) * r * 0.18, rr2 = r * (0.7 + ((k * 7 + i) % 5) * 0.12);
                const rg = g.createRadialGradient(x, y, 0, x, y, rr2); rg.addColorStop(0, 'rgba(255,255,255,0.6)'); rg.addColorStop(1, 'rgba(255,255,255,0)');
                g.fillStyle = rg; g.beginPath(); g.ellipse(x, y, rr2, rr2 * 0.45, 0, 0, PI * 2); g.fill();
            }
        }
    });
    const sky = new Mesh(new SphereGeometry(420, 32, 16), new MeshBasicMaterial({ map: skyTex, side: BackSide, fog: false, depthWrite: false, toneMapped: false }));
    sky.renderOrder = -1; scene.add(sky);

    // ---------- Gabungkan benda diam ----------
    scene.updateMatrixWorld(true);
    const groups = new Map(); const removeList = [];
    room.traverse((o) => {
        if (!o.isMesh || o.material.transparent) return;
        const g = o.geometry.index ? o.geometry.toNonIndexed() : o.geometry.clone();
        g.applyMatrix4(o.matrixWorld);
        Object.keys(g.attributes).forEach((k) => { if (!['position', 'normal', 'uv'].includes(k)) g.deleteAttribute(k); });
        const key = o.material.uuid + (o.castShadow ? 's' : '');
        if (!groups.has(key)) groups.set(key, { m: o.material, geos: [], cast: o.castShadow });
        groups.get(key).geos.push(g);
        removeList.push(o);
    });
    removeList.forEach((o) => o.parent.remove(o));
    groups.forEach(({ m, geos, cast }) => {
        const merged = mergeGeometries(geos, false); if (!merged) return;
        const mesh = new Mesh(merged, m); mesh.castShadow = cast; mesh.receiveShadow = true; scene.add(mesh);
    });

    // ---------- Cahaya ----------
    scene.add(new HemisphereLight('#ffffff', '#8d9297', 1.05));
    const key = new DirectionalLight('#fff6ea', 1.9);
    key.position.set(-5, 10, 6); key.target.position.set(3, 0, -3); scene.add(key.target);
    key.castShadow = true; key.shadow.mapSize.set(2048, 2048);
    Object.assign(key.shadow.camera, { left: -14, right: 14, top: 12, bottom: -12, near: 1, far: 40 });
    key.shadow.bias = -0.0006; key.shadow.normalBias = 0.025; key.shadow.radius = 3;
    scene.add(key);
    const screenLight = new PointLight('#c8dbff', 7, 10, 1.6); screenLight.position.set(7.7, 2.3, -7.1); scene.add(screenLight);
    const doorLight = new PointLight('#fff7ea', 4, 7, 1.6); doorLight.position.set(-4.6, 1.5, -7.2); scene.add(doorLight);

    // ---------- Kamera ----------
    // Bidikan film: kamera mundur dari kursi penonton, keluar lewat jendela lantai 2 (teluk jendela yang dilewati tidak
    // bersekat), terus menjauh sampai gedung dan papan namanya terlihat utuh, menahan sejenak, lalu masuk kembali.
    const base = { pos: new Vector3(), target: new Vector3(), fov: 34, fov2: 40, out: new Vector3(), path: null };
    const V = (x, y, z) => new Vector3(x, y, z);
    function frame() {
        const w = host.clientWidth || 1, h = host.clientHeight || 1;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        if (camera.aspect >= 1.2) {
            base.pos.set(-2.3, 2.45, 5.1); base.target.set(4.6, 1.4, -6.6); base.fov = 34; base.fov2 = 40;
            base.path = new CatmullRomCurve3([base.pos.clone(), V(-3.0, 2.5, 6.45), V(-3.4, 2.55, 7.75), V(-4.3, 3.9, 15), V(-5.2, 6.6, 55)], false, 'centripetal');
            base.out.set(-7.4, 4.8, 7);
        } else {
            base.pos.set(2.2, 2.9, 6.0); base.target.set(7.0, 1.4, -6.0); base.fov = 52; base.fov2 = 56;
            base.path = new CatmullRomCurve3([base.pos.clone(), V(2.45, 2.7, 6.6), V(2.6, 2.55, 7.85), V(2.3, 3.7, 16), V(1.6, 7.0, 56)], false, 'centripetal');
            base.out.set(1.1, 5.4, 7);
        }
        camera.fov = base.fov;
        camera.updateProjectionMatrix();
    }
    frame();

    const mouse = { x: 0, y: 0, tx: 0, ty: 0 };
    if (!still) window.addEventListener('pointermove', (e) => { mouse.tx = (e.clientX / window.innerWidth) * 2 - 1; mouse.ty = (e.clientY / window.innerHeight) * 2 - 1; }, { passive: true });

    // ---------- Alur waktu sesi ----------
    const SLIDE = 10;                                 // detik per slide
    const LOOP = SLIDE * 4;
    const FILM = [5.4, 12.6, 17.6, 23.6];            // keluar gedung (setelah tepuk tangan), tahan, masuk kembali
    const easeIO = (x) => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
    const inPos = new Vector3(), camTgt = new Vector3(), v3c = new Vector3();
    let slideIdx = 0, fadeAt = -10;
    const presHead = new Vector3(), lookT = new Vector3(), crowd = new Vector3();
    function attention(t) {                         // 0 = melihat pemateri, 1 = melihat layar
        const p = ((t % SLIDE) + SLIDE) % SLIDE;
        return smooth(0.6, 1.3, p) * (1 - smooth(3.0, 3.9, p));
    }

    let lastT = 0;
    function animate(t) {
        const dt = clamp(t - lastT, 0, 0.1); lastT = t;
        const cycle = Math.floor(t / SLIDE), p = t - cycle * SLIDE;
        const idx = ((Math.floor((t - 0.6) / SLIDE) % 4) + 4) % 4;
        const applause = idx === 0 && p > 0.9 && p < 5.4;      // tepuk tangan 4,5 detik saat sesi dibuka
        const qa = idx === 3 && p > 3.5 && p < 9.5;

        // Slide berganti dengan pudar silang.
        if (idx !== slideIdx) { screenB.material.map = SLIDES[idx]; screenB.material.needsUpdate = true; fadeAt = t; slideIdx = idx; }
        const f = clamp((t - fadeAt) / 0.5, 0, 1);
        screenB.material.opacity = f;
        if (f >= 1 && screenA.material.map !== SLIDES[idx]) { screenA.material.map = SLIDES[idx]; screenA.material.needsUpdate = true; screenB.material.opacity = 0; fadeAt = -10; }
        screenLight.intensity = 6.5 + Math.sin(t * 0.9) * 0.3 + (idx === 3 ? -1.5 : 0);

        // --- Pemateri: berjalan dengan langkah menapak, menunjuk layar, membungkuk saat disambut tepuk tangan ---
        const ps = presState;
        const spot = SPOTS[((Math.floor((t - 6) / SLIDE) % 4) + 4) % 4];
        const dx = spot[0] - ps.x, dz = spot[1] - ps.z, dist = Math.hypot(dx, dz);
        const moving = dist > 0.03;
        let step = 0;
        if (moving) {
            step = Math.min(dist, 0.62 * dt * (0.3 + 0.7 * ps.walk));
            ps.x += dx / dist * step; ps.z += dz / dist * step; ps.mx = dx / dist; ps.mz = dz / dist;
        }
        ps.walk = damp(ps.walk, moving ? 1 : 0, 4, dt);
        ps.gait += step / 0.87;                                   // 0,87 m per siklus dua langkah
        const audYaw = yawTo(ps.x, ps.z, -2.5, 1.2);
        const scrYaw = yawTo(ps.x, ps.z, SCR.c.x, SCR.c.z);
        ps.pointW = damp(ps.pointW, (qa || idx === 0) ? 0 : smooth(0.1, 0.6, p) * (1 - smooth(2.2, 2.9, p)), 6, dt);
        const bow = idx === 0 ? smooth(1.4, 1.9, p) * (1 - smooth(2.9, 3.5, p)) : 0;
        let wantYaw = audYaw + wrap(scrYaw - audYaw) * 0.45 * ps.pointW;
        if (qa) wantYaw = audYaw + wrap(yawTo(ps.x, ps.z, asker.root.position.x, asker.root.position.z) - audYaw) * 0.6;
        if (moving && ps.walk > 0.3) wantYaw = Math.atan2(-ps.mx, -ps.mz);
        ps.yaw += wrap(wantYaw - ps.yaw) * (1 - Math.exp(-3.5 * dt));
        pres.root.position.set(ps.x, STAGE_Y, ps.z);
        pres.root.rotation.y = ps.yaw;
        const W = ps.walk, ph = ((ps.gait % 1) + 1) % 1;
        const cy = Math.cos(ps.yaw), sy = Math.sin(ps.yaw);
        const lx = ps.mx * cy - ps.mz * sy, lz = ps.mx * sy + ps.mz * cy;   // arah jalan dalam koordinat tubuh
        const sway = Math.sin(t * 0.45) * 0.028 * (1 - W);
        // Pinggul paling rendah saat kedua kaki menapak, paling tinggi di tengah langkah.
        pres.pelvis.position.set(sway, STAND_Y - 0.02 * W - 0.012 * W * Math.cos((ph - 0.03) * 4 * PI), 0);
        pres.pelvis.rotation.set(0, Math.sin(ph * 2 * PI) * 0.07 * W, -sway * 0.7);
        pres.legs.forEach((l, i) => {
            const fph = (ph + (i ? 0.5 : 0)) % 1;
            let off, lift = 0;
            if (fph < 0.55) off = 0.24 - (fph / 0.55) * 0.48;                       // kaki menapak, bergeser ke belakang
            else { const u = (fph - 0.55) / 0.45; off = -0.24 + smooth(0, 1, u) * 0.48; lift = Math.sin(PI * u) * 0.075; } // kaki melangkah
            plant(pres, l, 0.105 * l.side + lx * off * W, 0.07 + lift * W, (1 - W) * 0.03 * l.side + lz * off * W);
        });
        pres.chest.rotation.set(0.02 - bow * 0.42 + Math.sin(t * 1.5) * 0.008, -pres.pelvis.rotation.y * 0.9, sway * 0.5);
        reach(pres.arms[0], -0.02, 0.53, -0.17);                                     // mikrofon dekat mulut
        pres.arms[0].hand.rotation.set(0.35, 0, 0.2);
        pres.root.updateMatrixWorld(true);
        let rt = [0.2 + noise(t * 1.1, 1) * 0.07, 0.2 + noise(t * 1.4, 4) * 0.1, -0.28 + noise(t * 0.9, 9) * 0.06];
        const swing = [0.25, -0.08, -0.03 - Math.sin(ph * 2 * PI) * 0.15];
        rt = rt.map((v, k) => v + (swing[k] - v) * W);
        if (ps.pointW > 0.02) {
            const sp = pres.chest.worldToLocal(tmp.copy(SCR.c).add(v3a.set(-0.6, -0.2, 0)));
            v3b.set(SHX, 0.445, 0); sp.sub(v3b).normalize().multiplyScalar(0.53).add(v3b);
            rt = rt.map((v, k) => v + ([sp.x, sp.y, sp.z][k] - v) * ps.pointW);
        }
        if (bow > 0) rt = rt.map((v, k) => v + ([0.04, 0.36, -0.13][k] - v) * bow);     // tangan di dada
        reach(pres.arms[1], rt[0], rt[1], rt[2]);
        pres.arms[1].hand.rotation.set(noise(t * 1.6, 3) * 0.3 * (1 - bow), bow * PI / 2, -0.2 * (1 - bow));
        crowd.set(-3.5 + Math.sin(t * 0.21) * 3.5, 1.15, 1.0 + Math.sin(t * 0.13) * 2.2);
        if (qa) crowd.copy(asker.root.position).setY(1.2);
        lookT.copy(crowd).lerp(SCR.c, ps.pointW);
        const [hy, hp] = lookAngles(pres, lookT);
        pres.yawH = damp(pres.yawH || 0, clamp(hy, -1.25, 1.25) * (1 - bow), 5, dt);
        pres.pitchH = damp(pres.pitchH || 0, clamp(hp, -0.5, 0.4) - bow * 0.3, 5, dt);
        pres.head.rotation.set(pres.pitchH + Math.sin(t * 3.1) * 0.015, pres.yawH, Math.sin(t * 0.7) * 0.03);
        blink(pres, t);
        pres.head.getWorldPosition(presHead); presHead.y += 0.1;

        // --- Peserta ---
        audience.forEach((a) => {
            const s = a.seed;
            // Sebagian peserta berdiri saat tepuk tangan, lalu duduk kembali.
            a.stand = clamp(a.stand + ((a.stander && applause && p < 5.0) ? 1 : -1) * dt / 1.0, 0, 1);
            const e = smooth(0, 1, a.stand);
            audienceBody(a, e);
            const att = attention(t - a.delay);
            lookT.copy(presHead).lerp(SCR.c, att);
            let writing = false, down = 0;
            if (a.role === 'notes' && att < 0.2 && !applause) { writing = Math.sin(t * 0.21 + s) > 0.15; down = writing ? 1 : 0; }
            if (a.role === 'whisper' && Math.sin(t * 0.17 + s) > 0.82 && !applause) {
                const nb = audience[(audience.indexOf(a) + 1) % audience.length];
                lookT.copy(nb.root.position).setY(1.2); a.lean = damp(a.lean || 0, 1, 3, dt);
            } else a.lean = damp(a.lean || 0, 0, 3, dt);
            let [y, pch] = lookAngles(a, lookT);
            y = clamp(y, -1.3, 1.3) + noise(t * 0.3, s) * 0.08;
            pch = clamp(pch, -0.45, 0.35) - down * 0.55 + (a.role === 'phone' ? -0.05 : 0);
            a.yaw = damp(a.yaw, y, 3.2, dt); a.pitch = damp(a.pitch, pch, 3.2, dt);
            const nod = Math.pow(Math.max(0, Math.sin(t * 0.23 + s)), 10) * Math.sin(t * 7) * 0.09;
            const rise = -Math.sin(PI * e) * 0.5;                                     // condong ke depan saat bangkit / duduk
            const seatedLean = (-0.05 - a.lean * 0.12 - (a.role === 'chin' ? 0.12 : 0) - down * 0.08) * (1 - e);
            a.chest.rotation.set(seatedLean + rise + Math.sin(t * 1.55 + s) * 0.012, a.yaw * 0.28, noise(t * 0.25, s) * 0.025);
            a.head.rotation.set(a.pitch + nod - rise * 0.6, a.yaw * 0.72, a.role === 'chin' ? 0.12 * (1 - e) : 0);
            blink(a, t);

            a.arms.forEach((arm) => arm.hand.rotation.set(0, 0, 0));
            const raise = a === asker && qa && p < 6.4;
            const midRise = a.stand > 0.02 && a.stand < 0.8;
            if (a.role === 'phone') {
                // Tetap merekam, juga saat tepuk tangan.
                const lower = Math.sin(t * 0.15 + s) < -0.6 && !applause ? 1 : 0;
                a.phoneUp = damp(a.phoneUp == null ? 1 : a.phoneUp, 1 - lower, 2.5, dt);
                const py = 0.25 + a.phoneUp * 0.45, pz = -0.3 - a.phoneUp * 0.03;
                a.phone.position.set(0, py, pz); a.phone.rotation.x = 0.12 - (1 - a.phoneUp) * 0.9;
                reach(a.arms[0], -0.045, py - 0.06, pz + 0.02); reach(a.arms[1], 0.045, py - 0.06, pz + 0.02);
            } else if (a.stander && midRise) {
                reach(a.arms[0], -0.17, 0.02, -0.2); reach(a.arms[1], 0.17, 0.02, -0.2);  // bertumpu di paha saat bangkit
            } else if (applause) {
                clap(a, t);
            } else if (raise) {
                reach(a.arms[1], 0.27, 1.05, -0.05);
                reach(a.arms[0], -0.1, a.onTable ? a.tableY : 0.02, a.onTable ? -0.42 : -0.28);
            } else if (a.role === 'chin') {
                reach(a.arms[1], 0.02, 0.57, -0.17);
                reach(a.arms[0], -0.12, a.tableY, -0.4);
            } else if (writing) {
                reach(a.arms[1], 0.08 + Math.sin(t * 9 + s) * 0.012, a.tableY + 0.01, -0.47 + Math.sin(t * 2.3 + s) * 0.02);
                reach(a.arms[0], -0.12, a.tableY, -0.42);
            } else if (a.onTable) {
                reach(a.arms[0], -0.11, a.tableY, -0.41 + noise(t * 0.2, s) * 0.02);
                reach(a.arms[1], 0.11, a.tableY, -0.41);
            } else {
                reach(a.arms[0], -0.1, 0.02, -0.28); reach(a.arms[1], 0.1, 0.02, -0.28);
            }
        });

        // --- Moderator ---
        {
            const typing = Math.sin(t * 0.13) > 0.35 && !applause;
            const [y, pch] = lookAngles(mod, presHead);
            mod.yaw = damp(mod.yaw, typing ? 0 : clamp(y, -1.3, 1.3), 3, dt);
            mod.pitch = damp(mod.pitch, typing ? -0.6 : clamp(pch, -0.4, 0.3), 3, dt);
            const nod = Math.pow(Math.max(0, Math.sin(t * 0.31)), 12) * Math.sin(t * 6.5) * 0.08;
            mod.chest.rotation.set(-0.03 + Math.sin(t * 1.5) * 0.01, mod.yaw * 0.25, 0);
            mod.head.rotation.set(mod.pitch + nod, mod.yaw * 0.75, 0);
            mod.arms.forEach((arm) => arm.hand.rotation.set(0, 0, 0));
            if (applause) clap(mod, t + 0.4);
            else if (typing) { reach(mod.arms[0], -0.08, 0.06 + Math.max(0, Math.sin(t * 13)) * 0.012, -0.36); reach(mod.arms[1], 0.08, 0.06 + Math.max(0, Math.sin(t * 13 + 1.7)) * 0.012, -0.36); }
            else { reach(mod.arms[0], -0.12, 0.05, -0.33); reach(mod.arms[1], 0.12, 0.05, -0.33); }
            blink(mod, t);
        }

        // --- Staf berdiri (bersedekap, ikut bertepuk tangan) ---
        {
            staff.root.rotation.y = yawTo(0.3, -6.3, ps.x, ps.z) - 0.2;
            standIdle(staff, t, 0.022);
            staff.arms.forEach((arm) => arm.hand.rotation.set(0, 0, 0));
            if (applause) clap(staff, t + 1.1);
            else { reach(staff.arms[0], 0.13, 0.28, -0.14); reach(staff.arms[1], -0.13, 0.3, -0.15); }
            const [y, pch] = lookAngles(staff, presHead);
            staff.yaw = damp(staff.yaw, clamp(y, -1, 1), 3, dt); staff.pitch = damp(staff.pitch, clamp(pch, -0.3, 0.3), 3, dt);
            staff.head.rotation.set(staff.pitch, staff.yaw, 0);
            blink(staff, t);
        }
        // --- Juru foto: mengangkat kamera, memotret, lalu menurunkannya ---
        {
            photog.root.rotation.y = yawTo(10.2, -3.0, ps.x, ps.z) + 0.1;
            standIdle(photog, t, 0.018);
            const up2 = Math.sin(t * 0.33 + 2) > -0.3 ? 1 : 0;
            photog.camUp = damp(photog.camUp == null ? 1 : photog.camUp, up2, 3, dt);
            const cyy = 0.22 + photog.camUp * 0.46, czz = -0.22;
            cam.position.set(0, cyy, czz);
            reach(photog.arms[0], -0.08, cyy - 0.03, czz + 0.02); reach(photog.arms[1], 0.08, cyy - 0.02, czz + 0.02);
            photog.head.rotation.set(photog.camUp > 0.5 ? -0.02 : -0.3, 0, 0);
            blink(photog, t);
        }

        // --- Bendera dan debu ---
        const pos = flagGeo.attributes.position;
        for (let i = 0; i < pos.count; i++) {
            const x0 = flagBase[i * 3], y0 = flagBase[i * 3 + 1];
            const u = x0 / 0.58;
            pos.setZ(i, (Math.sin(t * 1.4 + u * 5 + y0 * 2) * 0.035 + Math.sin(t * 0.6 + y0 * 3) * 0.015) * u);
        }
        pos.needsUpdate = true; flagGeo.computeVertexNormals();
        for (let i = 0; i < DUST; i++) {
            const [s0, u0, v0, phs] = dustSeed[i];
            const s1 = (s0 + t * 0.006 * (1 + (i % 3))) % 1;
            const u = u0 + Math.sin(t * 0.3 + phs) * 0.06, v = v0 + Math.sin(t * 0.21 + phs * 1.3) * 0.08 + Math.sin(t * 0.05 + phs) * 0.05;
            const end = corner(clamp(u, -0.5, 0.5), clamp(v, -0.5, 0.5));
            dustArr[i * 3] = lens.x + (end.x - lens.x) * s1; dustArr[i * 3 + 1] = lens.y + (end.y - lens.y) * s1; dustArr[i * 3 + 2] = lens.z + (end.z - lens.z) * s1;
        }
        dustGeo.attributes.position.needsUpdate = true;

        // --- Kamera: gerak pelan seperti kamera dokumentasi + paralaks mouse, lalu bidikan keluar gedung ---
        mouse.x += (mouse.tx - mouse.x) * 0.04; mouse.y += (mouse.ty - mouse.y) * 0.04;
        inPos.copy(base.pos);
        inPos.x += Math.sin(t * 0.05) * 0.45 + mouse.x * 0.35;
        inPos.y += Math.sin(t * 0.043) * 0.12 - mouse.y * 0.22;
        inPos.z += Math.sin(t * 0.031) * 0.35;
        const u = ((t % LOOP) + LOOP) % LOOP;
        let q = 0;
        if (u > FILM[0] && u < FILM[1]) q = easeIO((u - FILM[0]) / (FILM[1] - FILM[0]));
        else if (u >= FILM[1] && u < FILM[2]) q = 1;
        else if (u >= FILM[2] && u < FILM[3]) q = 1 - easeIO((u - FILM[2]) / (FILM[3] - FILM[2]));
        let fov = base.fov;
        if (q <= 0) { camera.position.copy(inPos); camTgt.copy(base.target); }
        else {
            base.path.getPointAt(q, v3c);
            camera.position.copy(inPos).lerp(v3c, smooth(0, 0.08, q));
            // gerak crane pelan selama gedung ditahan di layar
            const hold = smooth(FILM[1] - 1.5, FILM[1] + 2.5, u) * (1 - smooth(FILM[2] - 0.5, FILM[2] + 3, u));
            camera.position.x += hold * 1.1; camera.position.y += hold * 0.6; camera.position.z -= hold * 1.4;
            camTgt.copy(base.target).lerp(base.out, smooth(0.05, 0.7, q));
            fov += (base.fov2 - base.fov) * smooth(0.05, 1, q);
            // bendera besar di halaman
            const fp = bigFlagGeo.attributes.position;
            for (let i = 0; i < fp.count; i++) {
                const x0 = bigFlagBase[i * 3], y0 = bigFlagBase[i * 3 + 1], uu = x0 / 2.5;
                fp.setZ(i, (Math.sin(t * 2.2 - uu * 6 + y0 * 1.2) * 0.13 + Math.sin(t * 1.1 - uu * 3) * 0.06) * uu);
            }
            fp.needsUpdate = true; bigFlagGeo.computeVertexNormals();
        }
        camera.lookAt(camTgt);
        if (camera.fov !== fov) { camera.fov = fov; camera.updateProjectionMatrix(); }
        if (DBG && DBG.cam) { camera.position.set(...DBG.cam[0]); camera.lookAt(...DBG.cam[1]); }
        sky.position.copy(camera.position);
    }

    // Jam dinding mengikuti waktu sebenarnya.
    setInterval(() => clockTex.userData.redraw(), 20000);

    // ---------- Putaran render ----------
    const clock = {
        acc: 0, since: 0, on: false,
        start() { if (!this.on) { this.on = true; this.since = performance.now(); } },
        stop() { if (this.on) { this.acc += (performance.now() - this.since) / 1000; this.on = false; } },
        now() { return this.acc + (this.on ? (performance.now() - this.since) / 1000 : 0); },
    };
    let running = false, visible = true, raf = 0, shown = false;
    if (DBG) DBG.now = () => clock.now();
    function renderOnce() { if (still) { for (let k = 0; k < 40; k++) animate(24 + k * 0.05); } else animate(clock.now()); renderer.render(scene, camera); }
    function loop() {
        raf = requestAnimationFrame(loop);
        animate(clock.now() + (DBG ? DBG.off : 0));
        renderer.render(scene, camera);
        if (!shown) { shown = true; host.classList.add('is-ready'); }
    }
    function sync() {
        const want = visible && !document.hidden && !still;
        if (want && !running) { running = true; clock.start(); loop(); }
        else if (!want && running) { running = false; cancelAnimationFrame(raf); clock.stop(); }
    }
    new ResizeObserver(() => { frame(); if (still || !running) renderOnce(); }).observe(host);
    new IntersectionObserver((es) => { visible = es[0].isIntersecting; sync(); }, { threshold: 0.02 }).observe(host);
    document.addEventListener('visibilitychange', sync);
    canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); host.classList.remove('is-ready'); running = false; cancelAnimationFrame(raf); });

    if (still) { renderOnce(); host.classList.add('is-ready'); }
    else sync();
})();
