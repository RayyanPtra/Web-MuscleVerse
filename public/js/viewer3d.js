import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { FBXLoader } from 'three/addons/loaders/FBXLoader.js';

/* ==========================================================
   Helper matematika
   ========================================================== */
const V = (x, y, z) => new THREE.Vector3(x, y, z);
const T = (x, y, z) => new THREE.Matrix4().makeTranslation(x, y, z);
const smooth = (x) => (x <= 0 ? 0 : x >= 1 ? 1 : x * x * (3 - 2 * x));
const seg = (t, a, b) => smooth((t - a) / (b - a));           // 0→1 di antara detik a dan b
const pulse = (t, speed = 6) => 0.5 + 0.5 * Math.sin(t * speed); // 0..1 berdenyut
const scaleAbout = (axisX, s) => T(axisX, 0, 0).multiply(new THREE.Matrix4().makeScale(s, 1, 1)).multiply(T(-axisX, 0, 0));

/* ==========================================================
   Definisi animasi per jenis
   - Koordinat di bawah adalah koordinat asli file FBX.
   - update(t, ramp): t = detik dalam satu putaran, ramp = 0→1 di awal.
   ========================================================== */
const ANIMATIONS = {

    // Biseps: siku menekuk & meluruskan, otot menggembung saat memendek
    'fleksi-siku'(c) {
        const forearm = c.get('Lengan_Bawah');
        const chain = ['Biseps_Kepala_Panjang', 'Biseps_Kepala_Pendek', 'Tendon_Distal'].map(c.get);
        const elbow = V(0, 0.3, 0);                // poros siku
        const origin = V(-0.7, 25.2, 3.5);         // pangkal atas biseps (tetap)
        const insertion = V(0.9, -0.2, 3.2);       // perlekatan tendon distal pada radius
        const L0 = insertion.clone().sub(origin);
        const len0 = L0.length();
        const u0 = L0.clone().normalize();
        const D = 6;

        return {
            duration: D,
            update(t, ramp) {
                const p = 0.5 - 0.5 * Math.cos((2 * Math.PI * t) / D);   // 0→1→0
                const theta = ramp * THREE.MathUtils.lerp(0.9, -1.05, p); // + = lurus, − = menekuk
                const M = T(elbow.x, elbow.y, elbow.z)
                    .multiply(new THREE.Matrix4().makeRotationX(theta))
                    .multiply(T(-elbow.x, -elbow.y, -elbow.z));
                c.transform(forearm, M);

                // Otot ikut: diputar ke arah perlekatan baru, panjang menyesuaikan, menggembung bila memendek
                const L1 = insertion.clone().applyMatrix4(M).sub(origin);
                const k = L1.length() / len0;
                const u1 = L1.normalize();
                const b = THREE.MathUtils.clamp(1 + (1 - k) * 2.5, 0.85, 1.4);
                const e = (i, j) => (k - b) * u0.getComponent(i) * u0.getComponent(j);
                const S = new THREE.Matrix4().set(
                    b + e(0, 0), e(0, 1), e(0, 2), 0,
                    e(1, 0), b + e(1, 1), e(1, 2), 0,
                    e(2, 0), e(2, 1), b + e(2, 2), 0,
                    0, 0, 0, 1,
                );
                const MM = T(origin.x, origin.y, origin.z)
                    .multiply(new THREE.Matrix4().makeRotationFromQuaternion(new THREE.Quaternion().setFromUnitVectors(u0, u1)))
                    .multiply(S)
                    .multiply(T(-origin.x, -origin.y, -origin.z));
                chain.forEach((o) => c.transform(o, MM));

                const contracting = t < D / 2;
                if (contracting) c.glow(['Biseps_Kepala_Panjang', 'Biseps_Kepala_Pendek'], 0xff5533, 0.25 * p);
                c.caption(contracting ? 0 : 1);
            },
        };
    },

    // Sarkomer: aktin & garis Z bergeser ke garis M, lalu kembali
    'kontraksi-sarkomer'(c) {
        const left = c.get('Sisi_Kiri');
        const right = c.get('Sisi_Kanan');
        const titinL = c.get('Titin_Kiri');
        const titinR = c.get('Titin_Kanan');
        const dMax = 22;     // jarak geser (unit FBX); ujung aktin berada ±25 dari garis M
        const titinLen = 121;

        return {
            duration: 8,
            update(t) {
                let f;
                if (t < 1) f = 0;
                else if (t < 3.5) f = seg(t, 1, 3.5);
                else if (t < 4.8) f = 1;
                else f = 1 - seg(t, 4.8, 7.3);
                const d = f * dMax;

                c.transform(left, T(d, 0, 0));
                c.transform(right, T(-d, 0, 0));
                const s = (titinLen - d) / titinLen;
                c.transform(titinL, scaleAbout(-3, s));
                c.transform(titinR, scaleAbout(3, s));

                if (t < 1) {
                    c.glow(['Troponin_Kiri', 'Troponin_Kanan'], 0xffd34d, 0.9 * pulse(t, 9));
                    c.caption(0);
                } else if (t < 3.5) {
                    c.glow(['Miosin_Kepala'], 0xff6aa0, 0.6 * pulse(t, 14));
                    c.caption(1);
                } else if (t < 4.8) {
                    c.caption(2);
                } else {
                    c.caption(3);
                }
            },
        };
    },

    // Tingkatan struktur: kamera berpindah dari otot ke miofilamen
    'tur-tingkatan'(c) {
        const groups = ['Lv1_Otot', 'Lv2_Fasikulus', 'Lv3_Serabut_Otot', 'Lv4_Miofibril', 'Lv5_Miofilamen'];
        const sets = groups.map((g) => c.meshNamesUnder(g));
        const step = 3.6;
        return {
            duration: step * groups.length,
            stopOnDrag: true,
            update(t) {
                const i = Math.min(groups.length - 1, Math.floor(t / step));
                c.highlight(sets[i]);
                c.focus(groups[i]);
                c.caption(i);
            },
        };
    },

    // Retikulum sarkoplasma: sinyal → pelepasan Ca²⁺ → kontraksi → Ca²⁺ kembali
    'sinyal-kalsium'(c) {
        const ca = c.get('Ca2_Tersimpan');
        const myofibril = c.get('Miofibril');
        return {
            duration: 11,
            update(t) {
                let caMove = 0;
                let squeeze = 0;
                if (t < 2) {
                    c.highlight(['Sarkolema', 'Tubulus_T']);
                    c.glow(['Tubulus_T'], 0xd9b8ff, 0.9 * pulse(t, 10));
                    c.caption(0);
                } else if (t < 4) {
                    c.highlight(['Tubulus_T', 'SR_Sisterna_Terminal']);
                    c.glow(['Tubulus_T'], 0xd9b8ff, 0.3);
                    c.glow(['SR_Sisterna_Terminal'], 0x7fe0ff, 0.8 * pulse(t, 10));
                    c.caption(1);
                } else if (t < 6.5) {
                    caMove = seg(t, 4, 5.5);
                    c.highlight(['SR_Sisterna_Terminal', 'Ca2_Tersimpan', 'Miofibril']);
                    c.glow(['Ca2_Tersimpan'], 0x7dff8a, 0.6 + 0.4 * pulse(t, 12));
                    c.caption(2);
                } else if (t < 8.5) {
                    caMove = 1;
                    squeeze = seg(t, 6.5, 7.3);
                    c.highlight(['Ca2_Tersimpan', 'Miofibril']);
                    c.glow(['Ca2_Tersimpan'], 0x7dff8a, 0.6);
                    c.glow(['Miofibril'], 0xff7070, 0.35);
                    c.caption(3);
                } else {
                    caMove = 1 - seg(t, 8.5, 10.2);
                    squeeze = 1 - seg(t, 8.5, 9.3);
                    c.highlight(null);
                    c.caption(4);
                }
                c.transform(ca, T(0, 0, -4 * caMove));
                c.transform(myofibril, scaleAbout(0, 1 - 0.05 * squeeze));
            },
        };
    },

    // Animasi bawaan file FBX (dibuat di Blender). Opsi di config:
    //   speed : kecepatan putar (0.5 = setengah kecepatan, lebih mudah diikuti)
    //   at    : detik (waktu asli di Blender) saat tiap keterangan 'steps' mulai tampil
    'klip-fbx'(c) {
        const clip = c.clip();
        if (!clip) throw new Error('Model ini tidak punya animasi bawaan.');
        const speed = c.opt('speed', 1);
        const at = c.opt('at', []);
        const focus = c.opt('focus', []);   // nama objek yang didekati kamera per langkah (null = seluruh model)
        const mixer = new THREE.AnimationMixer(c.root());
        mixer.clipAction(clip).play();
        return {
            duration: clip.duration / speed,
            stopOnDrag: focus.length > 0,
            update(t) {
                const time = t * speed;
                mixer.setTime(time);
                let step = 0;
                at.forEach((s, i) => { if (time >= s) step = i; });
                c.caption(step);
                if (focus.length) {
                    if (focus[step]) c.focus(focus[step]);
                    else c.overview();
                }
            },
            stop() {
                mixer.stopAllAction();
                mixer.uncacheRoot(c.root());
            },
        };
    },

    // Molekul: fosfat gamma lepas dari ATP lalu kembali
    'hidrolisis-atp'(c) {
        const gamma = c.get('ATP_Fosfat_Gamma');
        const atp = c.meshNamesUnder('ATP');
        const adpPi = [...c.meshNamesUnder('ADP'), ...c.meshNamesUnder('Fosfat_Pi')];
        return {
            duration: 10,
            update(t) {
                let out = 0;
                if (t < 2) {
                    c.highlight(atp);
                    c.caption(0);
                } else if (t < 4) {
                    out = seg(t, 2, 3.2);
                    c.highlight(null);
                    c.glow(['ATP_Fosfat_Gamma'], 0xffe066, 1.0 * pulse(t, 14));
                    c.glow(atp.filter((n) => n !== 'ATP_Fosfat_Gamma'), 0xffc43d, 0.35 * pulse(t, 14));
                    c.caption(1);
                } else if (t < 6) {
                    out = 1;
                    c.highlight(adpPi);
                    c.caption(2);
                } else if (t < 8) {
                    out = 1 - seg(t, 6, 7.5);
                    c.highlight(null);
                    c.glow(['ATP_Fosfat_Gamma'], 0x7dff8a, 0.6);
                    c.caption(3);
                } else {
                    c.highlight(['Ca2']);
                    c.glow(['Ca2'], 0x7dff8a, 0.8 * pulse(t, 8));
                    c.caption(4);
                }
                c.transform(gamma, T(18 * out, 4 * Math.sin(out * Math.PI), 0));
            },
        };
    },
};

/* ==========================================================
   Penampil
   ========================================================== */
const root = document.querySelector('[data-viewer3d]');
const dataEl = document.getElementById('viewer3d-data');

if (root && dataEl) {
    const data = JSON.parse(dataEl.textContent);
    const $ = (sel) => root.querySelector(sel);
    const els = {
        canvas: $('[data-canvas]'),
        stage: $('.viewer3d__stage'),
        models: $('[data-models]'),
        loading: $('[data-loading]'),
        loadingText: $('[data-loading-text]'),
        loadingBar: $('[data-loading-bar]'),
        title: $('[data-title]'),
        desc: $('[data-desc]'),
        part: $('[data-part]'),
        parts: $('[data-parts]'),
        tip: $('[data-tip]'),
        reset: $('[data-reset]'),
        hint: $('.viewer3d__hint'),
        animBar: $('[data-anim-bar]'),
        play: $('[data-play]'),
        playIcon: $('[data-play-icon]'),
        playLabel: $('[data-play-label]'),
        caption: $('[data-caption]'),
    };
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let started = false;
    const io = new IntersectionObserver((entries) => {
        if (entries.some((e) => e.isIntersecting) && !started) {
            started = true;
            io.disconnect();
            start();
        }
    }, { rootMargin: '300px' });
    io.observe(root);

    function start() {
        let renderer;
        try {
            renderer = new THREE.WebGLRenderer({ canvas: els.canvas, antialias: true, alpha: true });
        } catch (e) {
            showMessage('Browser ini tidak mendukung WebGL, jadi model 3D tidak bisa ditampilkan.');
            return;
        }
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.outputColorSpace = THREE.SRGBColorSpace;

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(40, 1, 0.01, 1000);
        scene.add(camera);
        scene.add(new THREE.HemisphereLight(0xffffff, 0x4a3fa8, 2.2));
        const keyLight = new THREE.DirectionalLight(0xffffff, 2.4);
        keyLight.position.set(2, 3, 4);
        camera.add(keyLight); // cahaya mengikuti kamera

        const controls = new OrbitControls(camera, els.canvas);
        controls.enableDamping = true;
        controls.autoRotate = !reduceMotion;
        controls.autoRotateSpeed = 1.2;
        controls.addEventListener('start', () => {
            controls.autoRotate = false;
            els.hint.classList.add('is-hidden');
            camGoal = null;
            if (anim && anim.playing && anim.def.stopOnDrag) pauseAnimation();
        });

        // Tekstur yang tidak ditemukan membuat permukaan hitam → lepas teksturnya agar warna dasar terlihat
        const manager = new THREE.LoadingManager();
        manager.onLoad = () => cache.forEach(dropMissingMaps);
        // Nama tekstur di FBX yang filenya berbeda (mis. tanpa ekstensi) → 'textures' di config
        const textureAlias = {};
        data.levels.forEach((l) => l.models.forEach((m) => Object.assign(textureAlias, m.textures || {})));
        manager.setURLModifier((url) => {
            const name = decodeURIComponent(url.split('/').pop());
            return textureAlias[name] ? url.replace(/[^/]*$/, encodeURIComponent(textureAlias[name])) : url;
        });
        const loader = new FBXLoader(manager);
        const cache = new Map();   // id model -> { group, fbx, meshes, size, vFov }
        let current = null;        // entri cache yang sedang tampil
        let currentModel = null;   // data model dari config
        let selected = -1;         // indeks bagian yang dipilih
        let loadToken = 0;
        let anim = null;           // { def, t, elapsed, playing, captionIndex }
        let override = null;       // Set nama mesh yang disorot oleh animasi
        let camGoal = null;        // { target, pos } untuk kamera yang bergerak halus
        const clock = new THREE.Clock();

        // ---------- Ukuran canvas ----------
        function resize() {
            const w = els.stage.clientWidth;
            const h = els.stage.clientHeight;
            renderer.setSize(w, h, false);
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
        }
        new ResizeObserver(resize).observe(els.stage);
        resize();

        // Render hanya saat terlihat di layar
        new IntersectionObserver((entries) => {
            const visible = entries[0].isIntersecting;
            clock.getDelta();
            renderer.setAnimationLoop(visible ? frame : null);
        }).observe(els.stage);

        function frame() {
            const dt = Math.min(clock.getDelta(), 0.1);
            if (anim && anim.playing) {
                anim.elapsed += dt;
                anim.t = (anim.t + dt) % anim.def.duration;
                resetEmissive();
                anim.def.update(anim.t, Math.min(1, anim.elapsed / 0.6));
            }
            if (camGoal) {
                const a = 1 - Math.exp(-dt * 3);
                controls.target.lerp(camGoal.target, a);
                camera.position.lerp(camGoal.pos, a);
            }
            controls.update();
            renderer.render(scene, camera);
        }

        // ---------- Level & model ----------
        root.querySelectorAll('[data-level]').forEach((btn) => {
            btn.addEventListener('click', () => {
                root.querySelectorAll('[data-level]').forEach((b) => b.setAttribute('aria-selected', b === btn ? 'true' : 'false'));
                showLevel(Number(btn.dataset.level));
            });
        });

        function showLevel(num) {
            const level = data.levels.find((l) => l.num === num);
            els.models.innerHTML = '';
            level.models.forEach((m, i) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = m.title;
                b.dataset.model = m.id;
                b.addEventListener('click', () => showModel(m));
                els.models.appendChild(b);
                if (i === 0) showModel(m);
            });
        }

        async function showModel(model) {
            stopAnimation();
            currentModel = model;
            els.models.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', b.dataset.model === model.id ? 'true' : 'false'));
            els.title.textContent = model.title;
            els.desc.textContent = model.desc;
            els.animBar.hidden = true;
            renderParts(model);
            selectPart(-1);

            if (current) scene.remove(current.group);
            current = null;

            const token = ++loadToken;
            let entry = cache.get(model.id);
            if (!entry) {
                showMessage('Memuat model 3D…', 0);
                try {
                    const obj = await loader.loadAsync(model.url, (e) => {
                        if (token === loadToken && e.total) showMessage('Memuat model 3D…', e.loaded / e.total);
                    });
                    entry = prepare(obj, model);
                    cache.set(model.id, entry);
                } catch (err) {
                    console.error(err);
                    if (token === loadToken) showMessage('Model gagal dimuat. Periksa file: ' + model.file);
                    return;
                }
            }
            if (token !== loadToken) return; // pengguna sudah pindah model

            current = entry;
            scene.add(entry.group);
            entry.group.updateMatrixWorld(true);
            applyHighlight();
            resetView();
            hideMessage();
            els.animBar.hidden = !(model.animation && ANIMATIONS[model.animation.type]);
        }

        // Pusatkan, skalakan, dan siapkan material agar bisa di-highlight
        function prepare(obj, model) {
            // Kamera & lampu bawaan Blender tidak dipakai (viewer punya sendiri)
            const extras = [];
            obj.traverse((o) => { if (o.isCamera || o.isLight) extras.push(o); });
            extras.forEach((o) => o.removeFromParent());

            // Objek yang disembunyikan dengan skala 0 menghasilkan rotasi NaN → rusakkan perhitungan ukuran
            obj.traverse((o) => {
                const q = o.quaternion;
                if ([q.x, q.y, q.z, q.w].some(Number.isNaN)) o.quaternion.identity();
            });

            const clip = ownClip(obj.animations);

            // 'pose' di config: tampilkan model dengan pose animasi pada detik tersebut sejak awal
            // (untuk model bertulang yang pose bawaannya terlipat). Mixer sengaja tidak dihentikan
            // karena menghentikannya akan mengembalikan pose semula.
            if (clip && typeof model.pose === 'number') {
                const poser = new THREE.AnimationMixer(obj);
                poser.clipAction(clip).play();
                poser.setTime(model.pose);
                obj.updateMatrixWorld(true);
            }

            const box = new THREE.Box3().setFromObject(obj);
            const size = box.getSize(new THREE.Vector3());
            const center = box.getCenter(new THREE.Vector3());
            const scale = 10 / Math.max(size.x, size.y, size.z);

            obj.position.sub(center);
            const group = new THREE.Group();
            group.add(obj);
            group.scale.setScalar(scale);

            const meshes = [];
            obj.traverse((o) => {
                if (!o.isMesh) return;
                const mats = [].concat(o.material).map((m) => {
                    const c = m.clone();
                    c.side = THREE.DoubleSide;
                    c.userData.baseEmissive = c.emissive ? c.emissive.clone() : null;
                    return c;
                });
                o.material = Array.isArray(o.material) ? mats : mats[0];
                meshes.push(o);
            });

            // Simpan posisi/rotasi/skala awal objek yang dianimasikan klip agar bisa dikembalikan
            const rest = [];
            if (clip) {
                const names = new Set(clip.tracks.map((t) => t.name.split('.')[0]));
                obj.traverse((o) => {
                    if (names.has(o.name)) rest.push([o, o.position.clone(), o.quaternion.clone(), o.scale.clone()]);
                });
            }

            return {
                group, fbx: obj, meshes, clip, rest,
                size: size.clone().multiplyScalar(scale),
                vFov: THREE.MathUtils.degToRad(camera.fov),
                touched: new Set(),
            };
        }

        const MAP_SLOTS = ['map', 'normalMap', 'bumpMap', 'specularMap', 'emissiveMap', 'alphaMap', 'aoMap', 'displacementMap'];
        function dropMissingMaps(entry) {
            entry.meshes.forEach((mesh) => [].concat(mesh.material).forEach((m) => {
                MAP_SLOTS.forEach((slot) => {
                    if (m[slot] && !m[slot].image) {
                        m[slot] = null;
                        m.needsUpdate = true;
                    }
                });
            }));
        }

        // Blender ("All Actions") mengekspor setiap action ke setiap objek, mis. "ACh_4|Vesikel_6Action".
        // Ambil hanya pasangan yang cocok ("Objek|ObjekAction") lalu gabungkan jadi satu klip.
        // Bila satu objek punya beberapa versi (Action, Action.001), pakai versi terbaru.
        function ownClip(clips) {
            if (!clips || !clips.length) return null;
            const best = new Map();
            clips.forEach((c) => {
                const [objName, action] = c.name.split('|');
                if (!action) {
                    best.set(c.name, c); // klip biasa (bukan hasil ekspor All Actions)
                    return;
                }
                const m = action.match(/^(.*)Action(?:\.(\d+))?$/);
                if (!m || m[1] !== objName) return;
                const ver = Number(m[2] || 0);
                const prev = best.get(objName);
                if (!prev || ver > prev.ver) best.set(objName, Object.assign(c, { ver }));
            });
            if (!best.size) return null;
            const list = [...best.values()];
            const tracks = list.flatMap((c) => c.tracks);
            return new THREE.AnimationClip('animasi', Math.max(...list.map((c) => c.duration)), tracks);
        }

        function fitDistance(size) {
            const vFov = THREE.MathUtils.degToRad(camera.fov);
            const hFov = 2 * Math.atan(Math.tan(vFov / 2) * camera.aspect);
            return (size.length() / 2) / Math.sin(Math.min(vFov, hFov) / 2);
        }

        function resetView() {
            if (!current) return;
            // Pakai bola pembungkus agar model selalu muat dari sudut mana pun
            const dist = fitDistance(current.size) / (currentModel.zoom || 1);
            const dir = new THREE.Vector3(...(currentModel.camera || [0.45, 0.3, 1])).normalize();
            camGoal = null;
            camera.position.copy(dir.multiplyScalar(dist * 1.02));
            camera.near = dist / 100;
            camera.far = dist * 20;
            camera.updateProjectionMatrix();
            controls.target.set(0, 0, 0);
            controls.minDistance = dist * 0.05;
            controls.maxDistance = dist * 3;
            controls.update();
        }

        // ---------- Bagian model ----------
        function renderParts(model) {
            els.parts.innerHTML = '';
            model.parts.forEach((p, i) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = p.label;
                b.addEventListener('click', () => selectPart(selected === i ? -1 : i));
                els.parts.appendChild(b);
            });
        }

        function selectPart(index, extra) {
            selected = index;
            els.parts.querySelectorAll('button').forEach((b, i) => b.setAttribute('aria-pressed', i === index ? 'true' : 'false'));
            if (index < 0) {
                els.part.innerHTML = '<b>Ketuk bagian model</b><span>atau pilih salah satu bagian di bawah untuk melihat penjelasannya.</span>';
            } else {
                const p = currentModel.parts[index];
                els.part.innerHTML = '';
                const t = document.createElement('b');
                t.textContent = p.label;
                const d = document.createElement('span');
                d.textContent = p.desc;
                els.part.append(t, d);
                if (extra) {
                    const x = document.createElement('small');
                    x.textContent = extra;
                    els.part.append(x);
                }
            }
            applyHighlight();
        }

        const selectGlow = new THREE.Color(0x6a4300);
        function activeSet() {
            if (override) return override;
            return selected >= 0 ? new Set(currentModel.parts[selected].meshes) : null;
        }

        function applyHighlight() {
            if (!current || !currentModel) return;
            const names = activeSet();
            current.meshes.forEach((mesh) => {
                const on = !names || names.has(mesh.name);
                [].concat(mesh.material).forEach((m) => {
                    m.transparent = !on;
                    m.opacity = on ? 1 : 0.12;
                    m.depthWrite = on;
                    m.needsUpdate = true;
                });
            });
            resetEmissive();
        }

        // Emissive dasar: bagian yang dipilih pengguna menyala kuning
        function resetEmissive() {
            if (!current) return;
            const names = selected >= 0 && !override ? new Set(currentModel.parts[selected].meshes) : null;
            current.meshes.forEach((mesh) => {
                const on = names && names.has(mesh.name);
                [].concat(mesh.material).forEach((m) => {
                    if (m.emissive) m.emissive.copy(on ? selectGlow : m.userData.baseEmissive);
                });
            });
        }

        function partIndexOf(meshName) {
            return currentModel.parts.findIndex((p) => p.meshes.includes(meshName));
        }

        const pretty = (name) => name.replace(/_/g, ' ');

        // ---------- Animasi ----------
        function makeContext(entry, model) {
            const steps = model.animation.steps || [];
            const tmpColor = new THREE.Color();
            const ctx = {
                root: () => entry.fbx,
                clip: () => entry.clip,
                opt: (key, fallback) => (model.animation[key] !== undefined ? model.animation[key] : fallback),
                get(name) {
                    const o = entry.fbx.getObjectByName(name);
                    if (!o) throw new Error('Objek tidak ditemukan di model: ' + name);
                    return o;
                },
                meshNamesUnder(name) {
                    const out = [];
                    ctx.get(name).traverse((o) => o.isMesh && out.push(o.name));
                    return out;
                },
                // Terapkan transformasi (dalam koordinat asli FBX) pada sebuah objek
                transform(o, Mroot) {
                    let st = o.userData.anim;
                    if (!st) {
                        entry.group.updateMatrixWorld(true);
                        o.updateMatrix();
                        const B = entry.fbx.matrixWorld.clone().invert().multiply(o.parent.matrixWorld);
                        st = o.userData.anim = { M0: o.matrix.clone(), B, Binv: B.clone().invert(), auto: o.matrixAutoUpdate };
                    }
                    o.matrixAutoUpdate = false;
                    o.matrix.copy(st.Binv).multiply(Mroot).multiply(st.B).multiply(st.M0);
                    entry.touched.add(o);
                },
                glow(names, hex, intensity) {
                    const set = new Set(names);
                    tmpColor.setHex(hex).multiplyScalar(Math.max(0, intensity));
                    entry.meshes.forEach((mesh) => {
                        if (!set.has(mesh.name)) return;
                        [].concat(mesh.material).forEach((m) => m.emissive && m.emissive.copy(tmpColor));
                    });
                },
                highlight(names) {
                    const key = names ? names.join('|') : '';
                    if (key === anim.highlightKey) return;
                    anim.highlightKey = key;
                    override = names ? new Set(names) : null;
                    applyHighlight();
                },
                focus(name) {
                    if (anim.focusKey === name) return;
                    anim.focusKey = name;
                    const box = new THREE.Box3().setFromObject(ctx.get(name));
                    const target = box.getCenter(new THREE.Vector3());
                    const dist = fitDistance(box.getSize(new THREE.Vector3())) * 1.1;
                    const dir = V(0.35, 0.35, 1).normalize();
                    camGoal = { target, pos: target.clone().add(dir.multiplyScalar(dist)) };
                },
                overview() {
                    if (anim.focusKey === '*') return;
                    anim.focusKey = '*';
                    const dist = fitDistance(entry.size) / (model.zoom || 1);
                    const dir = new THREE.Vector3(...(model.camera || [0.45, 0.3, 1])).normalize();
                    camGoal = { target: V(0, 0, 0), pos: dir.multiplyScalar(dist * 1.02) };
                },
                caption(i) {
                    if (anim.captionIndex === i) return;
                    anim.captionIndex = i;
                    els.caption.textContent = steps[i] || '';
                    els.caption.classList.remove('is-idle');
                },
            };
            return ctx;
        }

        function playAnimation() {
            if (!current || !currentModel.animation) return;
            const factory = ANIMATIONS[currentModel.animation.type];
            if (!factory) return;
            if (!anim) {
                anim = { t: 0, elapsed: 0, playing: false, captionIndex: -1, highlightKey: null, focusKey: null };
                try {
                    anim.def = factory(makeContext(current, currentModel));
                } catch (err) {
                    console.error(err);
                    anim = null;
                    return;
                }
                if (selected >= 0) selectPart(-1);
            }
            anim.playing = true;
            anim.focusKey = null; // fokus ulang setelah jeda
            controls.autoRotate = false;
            els.hint.classList.add('is-hidden');
            updatePlayButton();
        }

        function pauseAnimation() {
            if (!anim) return;
            anim.playing = false;
            updatePlayButton();
        }

        function stopAnimation() {
            if (anim && anim.def && anim.def.stop) anim.def.stop();
            if (current) {
                current.rest.forEach(([o, p, q, s]) => { o.position.copy(p); o.quaternion.copy(q); o.scale.copy(s); });
                current.touched.forEach((o) => {
                    const st = o.userData.anim;
                    o.matrix.copy(st.M0);
                    o.matrixAutoUpdate = st.auto;
                });
                current.touched.clear();
            }
            anim = null;
            override = null;
            camGoal = null;
            els.caption.textContent = 'Tekan "Putar animasi" untuk melihat prosesnya langkah demi langkah.';
            els.caption.classList.add('is-idle');
            applyHighlight();
            updatePlayButton();
        }

        function updatePlayButton() {
            const playing = anim && anim.playing;
            els.playIcon.textContent = playing ? '❚❚' : '▶';
            els.playLabel.textContent = playing ? 'Jeda' : anim ? 'Lanjutkan' : 'Putar animasi';
            els.play.setAttribute('aria-pressed', playing ? 'true' : 'false');
        }

        els.play.addEventListener('click', () => {
            if (anim && anim.playing) pauseAnimation();
            else playAnimation();
        });

        // ---------- Klik / ketuk pada model ----------
        const raycaster = new THREE.Raycaster();
        const pointer = new THREE.Vector2();
        let downAt = null;

        function hit(ev) {
            if (!current) return null;
            const r = els.canvas.getBoundingClientRect();
            pointer.set(((ev.clientX - r.left) / r.width) * 2 - 1, -((ev.clientY - r.top) / r.height) * 2 + 1);
            raycaster.setFromCamera(pointer, camera);
            const names = activeSet();
            const visible = names ? current.meshes.filter((m) => names.has(m.name)) : current.meshes;
            // Utamakan bagian yang sedang disorot, lalu bagian lain
            return raycaster.intersectObjects(visible, false)[0] || raycaster.intersectObjects(current.meshes, false)[0] || null;
        }

        els.canvas.addEventListener('pointerdown', (ev) => { downAt = { x: ev.clientX, y: ev.clientY }; });
        els.canvas.addEventListener('pointerup', (ev) => {
            if (!downAt || Math.hypot(ev.clientX - downAt.x, ev.clientY - downAt.y) > 6) return;
            downAt = null;
            if (anim) stopAnimation(); // ketuk = keluar dari animasi, kembali ke mode jelajah
            const h = hit(ev);
            if (!h) { selectPart(-1); return; }
            const idx = partIndexOf(h.object.name);
            const mats = [].concat(h.object.material);
            const mat = mats[h.face && h.face.materialIndex !== undefined ? h.face.materialIndex : 0] || mats[0];
            const extra = data.materials[mat && mat.name] || null;
            if (idx >= 0) {
                selectPart(idx, extra);
            } else {
                selectPart(-1);
                els.part.innerHTML = '';
                const t = document.createElement('b');
                t.textContent = pretty(h.object.name);
                els.part.append(t);
                if (extra) { const x = document.createElement('span'); x.textContent = extra; els.part.append(x); }
            }
        });

        // Label saat kursor di atas bagian (khusus mouse)
        let hoverQueued = false;
        els.canvas.addEventListener('pointermove', (ev) => {
            if (ev.pointerType !== 'mouse' || ev.buttons || hoverQueued) return;
            hoverQueued = true;
            requestAnimationFrame(() => {
                hoverQueued = false;
                const h = hit(ev);
                if (!h) { els.tip.hidden = true; els.canvas.style.cursor = 'grab'; return; }
                const idx = partIndexOf(h.object.name);
                els.tip.textContent = idx >= 0 ? currentModel.parts[idx].label : pretty(h.object.name);
                const r = els.stage.getBoundingClientRect();
                els.tip.style.left = (ev.clientX - r.left + 14) + 'px';
                els.tip.style.top = (ev.clientY - r.top + 14) + 'px';
                els.tip.hidden = false;
                els.canvas.style.cursor = 'pointer';
            });
        });
        els.canvas.addEventListener('pointerleave', () => { els.tip.hidden = true; });

        els.reset.addEventListener('click', () => {
            stopAnimation();
            selectPart(-1);
            controls.autoRotate = !reduceMotion;
            resetView();
        });

        setTimeout(() => els.hint.classList.add('is-hidden'), 7000);

        const first = root.querySelector('[data-level][aria-selected="true"]');
        showLevel(Number(first.dataset.level));
    }

    function showMessage(text, progress) {
        els.loading.hidden = false;
        els.loadingText.textContent = text;
        els.loadingBar.parentElement.hidden = progress === undefined;
        if (progress !== undefined) els.loadingBar.style.width = Math.round(progress * 100) + '%';
    }

    function hideMessage() {
        els.loading.hidden = true;
    }
}
