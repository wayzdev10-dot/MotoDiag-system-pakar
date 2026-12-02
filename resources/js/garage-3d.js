import * as THREE from 'three';

function createGarageFloorTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');

    ctx.fillStyle = '#0d1526';
    ctx.fillRect(0, 0, 512, 512);

    // Subtle brushed concrete / epoxy tiles
    ctx.strokeStyle = 'rgba(148, 163, 184, 0.08)';
    ctx.lineWidth = 2;
    for (let i = 0; i <= 512; i += 64) {
        ctx.beginPath();
        ctx.moveTo(i, 0);
        ctx.lineTo(i, 512);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(0, i);
        ctx.lineTo(512, i);
        ctx.stroke();
    }

    // Subtle speckles for polished garage epoxy depth
    for (let i = 0; i < 650; i++) {
        const x = Math.random() * 512;
        const y = Math.random() * 512;
        const alpha = Math.random() * 0.05;
        ctx.fillStyle = `rgba(226, 232, 240, ${alpha})`;
        ctx.fillRect(x, y, 2, 2);
    }

    const texture = new THREE.CanvasTexture(canvas);
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.RepeatWrapping;
    texture.repeat.set(8, 8);
    return texture;
}

function createGarageWallTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 256;
    const ctx = canvas.getContext('2d');

    const grad = ctx.createLinearGradient(0, 0, 0, 256);
    grad.addColorStop(0, '#0a1222');
    grad.addColorStop(0.55, '#131f38');
    grad.addColorStop(1, '#09101d');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 512, 256);

    // Industrial corrugated garage wall ribs
    for (let x = 0; x < 512; x += 24) {
        ctx.fillStyle = 'rgba(255, 255, 255, 0.03)';
        ctx.fillRect(x, 0, 8, 256);
        ctx.fillStyle = 'rgba(0, 0, 0, 0.22)';
        ctx.fillRect(x + 8, 0, 4, 256);
    }

    // Subtle automotive accent stripe along mid-wall
    ctx.fillStyle = 'rgba(37, 99, 235, 0.45)';
    ctx.fillRect(0, 178, 512, 5);
    ctx.fillStyle = 'rgba(56, 189, 248, 0.28)';
    ctx.fillRect(0, 186, 512, 2);

    const texture = new THREE.CanvasTexture(canvas);
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.ClampToEdgeWrapping;
    texture.repeat.set(4, 1);
    return texture;
}

function buildWheel({ radius, tube, isFront, materials }) {
    const wheel = new THREE.Group();

    // Rubber tire
    const tireGeo = new THREE.TorusGeometry(radius, tube, 20, 48);
    const tire = new THREE.Mesh(tireGeo, materials.tire);
    tire.castShadow = true;
    tire.receiveShadow = true;
    wheel.add(tire);

    // Rim outer barrel
    const rimGeo = new THREE.TorusGeometry(radius - tube * 0.72, 0.032, 12, 36);
    const rim = new THREE.Mesh(rimGeo, materials.alloy);
    wheel.add(rim);

    // Rim electric blue pinstripe
    const stripeGeo = new THREE.TorusGeometry(radius - tube * 0.68, 0.009, 8, 40);
    const stripe = new THREE.Mesh(stripeGeo, materials.glowBlue);
    stripe.position.z = 0.045;
    wheel.add(stripe);
    const stripeBack = stripe.clone();
    stripeBack.position.z = -0.045;
    wheel.add(stripeBack);

    // Center hub
    const hub = new THREE.Mesh(
        new THREE.CylinderGeometry(0.085, 0.085, isFront ? 0.16 : 0.22, 20),
        materials.darkMetal
    );
    hub.rotation.x = Math.PI / 2;
    wheel.add(hub);

    // 5 Y-style twin spokes
    const spokeLen = radius - tube * 0.78;
    for (let i = 0; i < 5; i++) {
        const angle = (i / 5) * Math.PI * 2;
        for (const offset of [-0.07, 0.07]) {
            const spoke = new THREE.Mesh(
                new THREE.BoxGeometry(0.026, spokeLen, 0.024),
                materials.alloy
            );
            const a = angle + offset;
            spoke.position.set(Math.cos(a) * (spokeLen * 0.5), Math.sin(a) * (spokeLen * 0.5), 0);
            spoke.rotation.z = a - Math.PI / 2;
            wheel.add(spoke);
        }
    }

    // Brake disc rotor
    const disc = new THREE.Mesh(
        new THREE.CylinderGeometry(radius * 0.52, radius * 0.52, 0.015, 28),
        materials.chrome
    );
    disc.rotation.x = Math.PI / 2;
    disc.position.z = isFront ? 0.075 : -0.095;
    wheel.add(disc);

    // Brake caliper (anodized orange accent)
    const caliper = new THREE.Mesh(
        new THREE.BoxGeometry(0.11, 0.075, 0.055),
        materials.caliper
    );
    caliper.position.set(isFront ? -0.15 : 0.14, 0.12, isFront ? 0.082 : -0.102);
    caliper.rotation.z = isFront ? 0.55 : -0.5;
    wheel.add(caliper);

    return wheel;
}

function buildMotorcycle() {
    const bike = new THREE.Group();

    const materials = {
        paint: new THREE.MeshPhysicalMaterial({
            color: 0x2563eb,
            metalness: 0.55,
            roughness: 0.22,
            clearcoat: 1.0,
            clearcoatRoughness: 0.12,
        }),
        navyBody: new THREE.MeshPhysicalMaterial({
            color: 0x101c36,
            metalness: 0.45,
            roughness: 0.3,
            clearcoat: 0.7,
        }),
        tire: new THREE.MeshStandardMaterial({
            color: 0x111827,
            roughness: 0.85,
            metalness: 0.05,
        }),
        alloy: new THREE.MeshStandardMaterial({
            color: 0x94a3b8,
            metalness: 0.85,
            roughness: 0.28,
        }),
        chrome: new THREE.MeshStandardMaterial({
            color: 0xe2e8f0,
            metalness: 0.95,
            roughness: 0.12,
        }),
        goldFork: new THREE.MeshStandardMaterial({
            color: 0xd97706,
            metalness: 0.82,
            roughness: 0.22,
        }),
        darkMetal: new THREE.MeshStandardMaterial({
            color: 0x1e293b,
            metalness: 0.75,
            roughness: 0.4,
        }),
        seat: new THREE.MeshStandardMaterial({
            color: 0x0f172a,
            roughness: 0.9,
            metalness: 0.05,
        }),
        caliper: new THREE.MeshStandardMaterial({
            color: 0xea580c,
            metalness: 0.65,
            roughness: 0.25,
        }),
        windscreen: new THREE.MeshPhysicalMaterial({
            color: 0x0f172a,
            transparent: true,
            opacity: 0.58,
            roughness: 0.08,
            metalness: 0.1,
            clearcoat: 1.0,
        }),
        headlight: new THREE.MeshStandardMaterial({
            color: 0xe0f2fe,
            emissive: 0x38bdf8,
            emissiveIntensity: 2.6,
            roughness: 0.1,
        }),
        taillight: new THREE.MeshStandardMaterial({
            color: 0xff4d4d,
            emissive: 0xef4444,
            emissiveIntensity: 2.4,
            roughness: 0.2,
        }),
        glowBlue: new THREE.MeshStandardMaterial({
            color: 0x38bdf8,
            emissive: 0x2563eb,
            emissiveIntensity: 1.5,
            roughness: 0.2,
        }),
    };

    const wheelY = 0.47;

    // 1. Front & Rear Wheels
    const rearWheel = buildWheel({ radius: 0.34, tube: 0.125, isFront: false, materials });
    rearWheel.position.set(-0.96, wheelY, 0);
    bike.add(rearWheel);

    const frontWheel = buildWheel({ radius: 0.35, tube: 0.105, isFront: true, materials });
    frontWheel.position.set(0.98, wheelY, 0);
    bike.add(frontWheel);

    // 2. Rear Swingarm & Mono-Shock
    for (const z of [-0.145, 0.145]) {
        const arm = new THREE.Mesh(new THREE.BoxGeometry(0.84, 0.075, 0.045), materials.alloy);
        arm.position.set(-0.56, 0.5, z);
        arm.rotation.z = 0.08;
        arm.castShadow = true;
        bike.add(arm);
    }

    const shockSpring = new THREE.Mesh(new THREE.CylinderGeometry(0.05, 0.05, 0.36, 16), materials.caliper);
    shockSpring.position.set(-0.34, 0.68, 0);
    shockSpring.rotation.z = -0.45;
    bike.add(shockSpring);

    // 3. Engine Block, Crankcase & Cooling Fins
    const engineCore = new THREE.Mesh(new THREE.BoxGeometry(0.56, 0.42, 0.36), materials.darkMetal);
    engineCore.position.set(-0.02, 0.56, 0);
    engineCore.castShadow = true;
    bike.add(engineCore);

    const cylinderHead = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.28, 0.32), materials.alloy);
    cylinderHead.position.set(0.14, 0.78, 0);
    cylinderHead.rotation.z = -0.35;
    bike.add(cylinderHead);

    for (const z of [-0.19, 0.19]) {
        const cover = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.14, 0.05, 20), materials.navyBody);
        cover.rotation.x = Math.PI / 2;
        cover.position.set(-0.04, 0.52, z);
        bike.add(cover);
    }

    // Swept Exhaust Pipe & Titanium Muffler
    const headerCurve = new THREE.CatmullRomCurve3([
        new THREE.Vector3(0.28, 0.72, 0.14),
        new THREE.Vector3(0.32, 0.34, 0.18),
        new THREE.Vector3(-0.22, 0.3, 0.21),
        new THREE.Vector3(-0.62, 0.44, 0.23),
    ]);
    const headerMesh = new THREE.Mesh(
        new THREE.TubeGeometry(headerCurve, 24, 0.032, 12, false),
        materials.chrome
    );
    headerMesh.castShadow = true;
    bike.add(headerMesh);

    const muffler = new THREE.Mesh(new THREE.CylinderGeometry(0.068, 0.055, 0.54, 18), materials.alloy);
    muffler.position.set(-0.84, 0.54, 0.24);
    muffler.rotation.z = Math.PI / 2 - 0.34;
    muffler.castShadow = true;
    bike.add(muffler);

    const mufflerTip = new THREE.Mesh(new THREE.CylinderGeometry(0.058, 0.068, 0.09, 18), materials.darkMetal);
    mufflerTip.position.set(-1.1, 0.63, 0.24);
    mufflerTip.rotation.z = Math.PI / 2 - 0.34;
    bike.add(mufflerTip);

    // 4. Twin-Spar Chassis Frame Rails
    for (const z of [-0.15, 0.15]) {
        const rail = new THREE.Mesh(new THREE.BoxGeometry(0.92, 0.07, 0.04), materials.darkMetal);
        rail.position.set(0.08, 0.88, z);
        rail.rotation.z = 0.24;
        bike.add(rail);
    }

    // 5. Sculpted Fuel Tank & Side Fairings
    const tank = new THREE.Mesh(new THREE.BoxGeometry(0.68, 0.3, 0.42), materials.paint);
    tank.position.set(0.14, 1.07, 0);
    tank.rotation.z = -0.14;
    tank.castShadow = true;
    bike.add(tank);

    const tankCap = new THREE.Mesh(new THREE.CylinderGeometry(0.055, 0.055, 0.02, 16), materials.chrome);
    tankCap.position.set(0.18, 1.22, 0);
    bike.add(tankCap);

    // Aerodynamic Side Fairing Panels
    for (const z of [-0.21, 0.21]) {
        const sidePanel = new THREE.Mesh(new THREE.BoxGeometry(0.68, 0.42, 0.06), materials.paint);
        sidePanel.position.set(0.46, 0.84, z);
        sidePanel.rotation.z = 0.26;
        sidePanel.castShadow = true;
        bike.add(sidePanel);

        const lowerBelly = new THREE.Mesh(new THREE.BoxGeometry(0.76, 0.16, 0.055), materials.navyBody);
        lowerBelly.position.set(0.16, 0.37, z * 0.92);
        lowerBelly.rotation.z = 0.06;
        bike.add(lowerBelly);
    }

    // 6. Front Inverted Forks, Fender & Nose Cowl
    for (const z of [-0.135, 0.135]) {
        const upperFork = new THREE.Mesh(new THREE.CylinderGeometry(0.032, 0.032, 0.56, 14), materials.goldFork);
        upperFork.position.set(0.76, 0.94, z);
        upperFork.rotation.z = 0.42;
        bike.add(upperFork);

        const lowerFork = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.025, 0.42, 14), materials.chrome);
        lowerFork.position.set(0.9, 0.62, z);
        lowerFork.rotation.z = 0.42;
        bike.add(lowerFork);
    }

    // Front Fender
    const fender = new THREE.Mesh(
        new THREE.TorusGeometry(0.44, 0.055, 10, 20, Math.PI * 0.42),
        materials.paint
    );
    fender.position.set(0.98, 0.47, 0);
    fender.rotation.z = Math.PI * 0.32;
    bike.add(fender);

    // Front Nose Fairing + Tinted Windscreen + Twin LED Headlights
    const nose = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.34, 0.38), materials.navyBody);
    nose.position.set(0.78, 1.07, 0);
    nose.rotation.z = -0.32;
    nose.castShadow = true;
    bike.add(nose);

    const screen = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.22, 0.32), materials.windscreen);
    screen.position.set(0.68, 1.28, 0);
    screen.rotation.z = -0.58;
    bike.add(screen);

    for (const z of [-0.1, 0.1]) {
        const drl = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.045, 0.11), materials.headlight);
        drl.position.set(0.97, 1.04, z);
        drl.rotation.z = -0.25;
        bike.add(drl);
    }

    // Handlebars & Grips
    const handlebar = new THREE.Mesh(new THREE.CylinderGeometry(0.018, 0.018, 0.72, 12), materials.darkMetal);
    handlebar.rotation.x = Math.PI / 2;
    handlebar.position.set(0.55, 1.18, 0);
    bike.add(handlebar);

    for (const z of [-0.34, 0.34]) {
        const grip = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.025, 0.14, 12), materials.seat);
        grip.rotation.x = Math.PI / 2;
        grip.position.set(0.55, 1.18, z);
        bike.add(grip);

        // Mirror stalk & housing
        const mirror = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.05, 0.11), materials.navyBody);
        mirror.position.set(0.66, 1.35, z * 0.78);
        bike.add(mirror);
    }

    // 7. Stepped Sport Seat, Tail Section & Glowing LED Taillight
    const riderSeat = new THREE.Mesh(new THREE.BoxGeometry(0.54, 0.12, 0.34), materials.seat);
    riderSeat.position.set(-0.34, 0.94, 0);
    riderSeat.rotation.z = -0.06;
    bike.add(riderSeat);

    const tailCowl = new THREE.Mesh(new THREE.BoxGeometry(0.68, 0.19, 0.32), materials.paint);
    tailCowl.position.set(-0.84, 1.07, 0);
    tailCowl.rotation.z = 0.24;
    tailCowl.castShadow = true;
    bike.add(tailCowl);

    const pillionSeat = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.07, 0.24), materials.seat);
    pillionSeat.position.set(-0.8, 1.16, 0);
    pillionSeat.rotation.z = 0.24;
    bike.add(pillionSeat);

    const taillight = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.065, 0.2), materials.taillight);
    taillight.position.set(-1.17, 1.14, 0);
    bike.add(taillight);

    // Rear Fender & Plate Bracket
    const plateBracket = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.28, 0.18), materials.darkMetal);
    plateBracket.position.set(-1.24, 0.9, 0);
    plateBracket.rotation.z = -0.35;
    bike.add(plateBracket);

    return { bike, frontWheel, rearWheel };
}

function buildGarageStage() {
    const stage = new THREE.Group();

    // Polished Garage Epoxy Floor
    const floorMat = new THREE.MeshStandardMaterial({
        map: createGarageFloorTexture(),
        roughness: 0.34,
        metalness: 0.28,
    });
    const floor = new THREE.Mesh(new THREE.CircleGeometry(14, 48), floorMat);
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    stage.add(floor);

    // Curved Industrial Garage Bay Backdrop Wall
    const wallMat = new THREE.MeshStandardMaterial({
        map: createGarageWallTexture(),
        roughness: 0.65,
        metalness: 0.35,
        side: THREE.BackSide,
    });
    const wall = new THREE.Mesh(new THREE.CylinderGeometry(8.5, 8.5, 6.2, 40, 1, true), wallMat);
    wall.position.y = 3.0;
    stage.add(wall);

    // Garage Structural Columns around the Bay
    const pillarMat = new THREE.MeshStandardMaterial({
        color: 0x0b1324,
        roughness: 0.45,
        metalness: 0.6,
    });
    for (let i = 0; i < 8; i++) {
        const a = (i / 8) * Math.PI * 2 + 0.35;
        const pillar = new THREE.Mesh(new THREE.BoxGeometry(0.32, 6.2, 0.32), pillarMat);
        pillar.position.set(Math.cos(a) * 8.1, 3.0, Math.sin(a) * 8.1);
        pillar.lookAt(0, 3.0, 0);
        stage.add(pillar);
    }

    // Overhead Luminous Garage Studio LED Light Strips
    const ledMat = new THREE.MeshStandardMaterial({
        color: 0xf0f9ff,
        emissive: 0x60a5fa,
        emissiveIntensity: 1.8,
        roughness: 0.2,
    });
    for (const z of [-2.4, 0, 2.4]) {
        const bar = new THREE.Mesh(new THREE.BoxGeometry(5.6, 0.06, 0.16), ledMat);
        bar.position.set(0, 4.4, z);
        stage.add(bar);
    }

    // Circular Rotating Showroom Turntable Platform
    const turntable = new THREE.Group();
    const deck = new THREE.Mesh(
        new THREE.CylinderGeometry(1.78, 1.9, 0.1, 64),
        new THREE.MeshStandardMaterial({
            color: 0x111c33,
            metalness: 0.6,
            roughness: 0.25,
        })
    );
    deck.position.y = 0.05;
    deck.receiveShadow = true;
    turntable.add(deck);

    // Glowing Electric Blue Turntable Rim Ring
    const outerRing = new THREE.Mesh(
        new THREE.TorusGeometry(1.82, 0.025, 12, 80),
        new THREE.MeshStandardMaterial({
            color: 0x38bdf8,
            emissive: 0x2563eb,
            emissiveIntensity: 2.2,
            roughness: 0.15,
        })
    );
    outerRing.rotation.x = Math.PI / 2;
    outerRing.position.y = 0.1;
    turntable.add(outerRing);

    // Inner Recessed Technical Ring
    const innerRing = new THREE.Mesh(
        new THREE.TorusGeometry(1.38, 0.01, 8, 64),
        new THREE.MeshStandardMaterial({
            color: 0x94a3b8,
            emissive: 0x38bdf8,
            emissiveIntensity: 0.55,
        })
    );
    innerRing.rotation.x = Math.PI / 2;
    innerRing.position.y = 0.105;
    turntable.add(innerRing);

    stage.add(turntable);

    return { stage, turntable };
}

export function mountGarageShowcase(container) {
    if (!container || container.dataset.garageMounted === 'true') {
        return;
    }

    const canvasHost = container.querySelector('[data-garage-canvas]');
    if (!canvasHost) {
        return;
    }

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
    } catch {
        // WebGL unavailable -> leave graceful fallback visible
        return;
    }

    container.dataset.garageMounted = 'true';

    const scene = new THREE.Scene();
    scene.fog = new THREE.FogExp2(0x09101f, 0.085);

    const width = canvasHost.clientWidth || 560;
    const height = canvasHost.clientHeight || 340;

    const camera = new THREE.PerspectiveCamera(36, width / height, 0.1, 40);
    const cameraState = {
        angleY: 0.55,
        height: 1.55,
        distance: 4.5,
        targetAngleY: 0.55,
        targetHeight: 1.55,
        targetDistance: 4.5,
    };

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.25;

    // Remove fallback placeholder & attach canvas
    canvasHost.innerHTML = '';
    renderer.domElement.className = 'w-full h-full block cursor-grab active:cursor-grabbing';
    canvasHost.appendChild(renderer.domElement);

    // Garage Studio Lighting
    scene.add(new THREE.HemisphereLight(0x93c5fd, 0x0f172a, 0.85));

    const keySpot = new THREE.SpotLight(0xf8fafc, 52, 18, Math.PI / 4, 0.45, 1.4);
    keySpot.position.set(3.4, 5.2, 3.8);
    keySpot.castShadow = true;
    keySpot.shadow.mapSize.set(1024, 1024);
    scene.add(keySpot);

    const blueRim = new THREE.PointLight(0x38bdf8, 16, 12);
    blueRim.position.set(-3.2, 2.2, -2.8);
    scene.add(blueRim);

    const warmAccent = new THREE.PointLight(0xf97316, 6, 10);
    warmAccent.position.set(2.8, 1.1, -3.2);
    scene.add(warmAccent);

    const { stage, turntable } = buildGarageStage();
    scene.add(stage);

    const { bike } = buildMotorcycle();
    bike.position.y = 0.1;
    turntable.add(bike);

    // Interactive orbit & auto-rotate state
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let autoRotate = !prefersReduced;
    let isDragging = false;
    let lastX = 0;

    const onPointerDown = (e) => {
        isDragging = true;
        lastX = e.clientX;
    };
    const onPointerMove = (e) => {
        if (!isDragging) return;
        const dx = e.clientX - lastX;
        lastX = e.clientX;
        turntable.rotation.y += dx * 0.01;
    };
    const onPointerUp = () => {
        isDragging = false;
    };

    renderer.domElement.addEventListener('pointerdown', onPointerDown);
    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp);

    // Wire HUD control buttons inside component
    const toggleBtn = container.querySelector('[data-garage-toggle]');
    const toggleLabel = container.querySelector('[data-garage-toggle-label]');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            autoRotate = !autoRotate;
            if (toggleLabel) {
                toggleLabel.textContent = autoRotate ? 'Jeda Putar' : 'Putar 360°';
            }
        });
    }

    container.querySelectorAll('[data-garage-view]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const view = btn.dataset.garageView;
            if (view === 'side') {
                cameraState.targetAngleY = 0.0;
                cameraState.targetHeight = 1.25;
                cameraState.targetDistance = 4.4;
            } else if (view === 'front') {
                cameraState.targetAngleY = 1.35;
                cameraState.targetHeight = 1.3;
                cameraState.targetDistance = 4.0;
            } else {
                cameraState.targetAngleY = 0.55;
                cameraState.targetHeight = 1.55;
                cameraState.targetDistance = 4.5;
            }
        });
    });

    const resizeObserver = new ResizeObserver(() => {
        const w = canvasHost.clientWidth;
        const h = canvasHost.clientHeight;
        if (w > 0 && h > 0) {
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
            renderer.setSize(w, h);
        }
    });
    resizeObserver.observe(canvasHost);

    // Render loop (using performance.now() for zero deprecation warnings)
    let animId = 0;
    let lastTime = performance.now();
    const animate = (now) => {
        animId = requestAnimationFrame(animate);
        const dt = Math.min((now - lastTime) / 1000, 0.05);
        lastTime = now;

        if (autoRotate && !isDragging) {
            turntable.rotation.y += dt * 0.48;
        }

        // Smooth camera interpolation
        cameraState.angleY += (cameraState.targetAngleY - cameraState.angleY) * 0.08;
        cameraState.height += (cameraState.targetHeight - cameraState.height) * 0.08;
        cameraState.distance += (cameraState.targetDistance - cameraState.distance) * 0.08;

        camera.position.set(
            Math.sin(cameraState.angleY) * cameraState.distance,
            cameraState.height,
            Math.cos(cameraState.angleY) * cameraState.distance
        );
        camera.lookAt(0, 0.78, 0);

        renderer.render(scene, camera);
    };
    animId = requestAnimationFrame(animate);

    // Cleanup hook if removed
    container._destroyGarage3d = () => {
        cancelAnimationFrame(animId);
        resizeObserver.disconnect();
        window.removeEventListener('pointermove', onPointerMove);
        window.removeEventListener('pointerup', onPointerUp);
        renderer.dispose();
    };
}
