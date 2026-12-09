/**
 * three-scene.js — the ETHEREAL stage.
 *
 * A glass pearl wrapped in a glass halo and two hairline gold orbits, a few
 * floating glass droplets and drifting motes of light, set against a softly
 * breathing ivory backdrop. The same scene re-lights itself for "night" in
 * the footer. One renderer, one camera, one animation step driven by the
 * page's shared requestAnimationFrame loop (see main.js).
 */
import * as THREE from '../../js/vendor/three.module.min.js';

const PALETTE = {
  ivory: '#F7F3ED',
  champagne: '#E9DFD2',
  rose: '#C49A9B',
  burgundy: '#763C49',
  charcoal: '#171719',
  gold: '#CDA680',
};

const FOV = 30;
const CAM_Z = 12;

/* Droplet layout: normalised screen position (-1..1), depth, radius */
const DROPLETS = [
  { x: -0.86, y: 0.52, z: 1.6, r: 0.13 },
  { x: -0.38, y: -0.66, z: -1.2, r: 0.24 },
  { x: 0.12, y: 0.8, z: -2.4, r: 0.11 },
  { x: 0.94, y: 0.12, z: 0.6, r: 0.19 },
  { x: 0.66, y: -0.78, z: 2.2, r: 0.085 },
  { x: -0.12, y: 0.2, z: -4.2, r: 0.32 },
  { x: 0.42, y: 0.5, z: -5.2, r: 0.14 },
];

export function createStage(canvas, { mobile = false, reducedMotion = false, onContextLost = null } = {}) {
  /* ---------------- renderer ---------------- */
  const renderer = new THREE.WebGLRenderer({
    canvas,
    antialias: true,
    alpha: false,
    stencil: false,
    powerPreference: 'high-performance',
  });
  const maxDpr = mobile ? 1.25 : 1.75;
  let dpr = Math.min(window.devicePixelRatio || 1, maxDpr);
  renderer.setPixelRatio(dpr);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.NeutralToneMapping ?? THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.0;
  if ('transmissionResolutionScale' in renderer) renderer.transmissionResolutionScale = mobile ? 0.5 : 0.75;

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(PALETTE.ivory);
  const camera = new THREE.PerspectiveCamera(FOV, 1, 0.1, 80);
  camera.position.set(0, 0, CAM_Z);

  /* ---------------- environment (procedural studio, brand-tinted) ---------------- */
  const pmrem = new THREE.PMREMGenerator(renderer);
  const envScene = buildStudio();
  const envRT = pmrem.fromScene(envScene, 0.035);
  scene.environment = envRT.texture;
  disposeObject(envScene);
  pmrem.dispose();

  /* ---------------- backdrop ---------------- */
  const backdrop = createBackdrop();
  scene.add(backdrop.mesh);

  /* ---------------- materials ---------------- */
  const canTransmit = !mobile && renderer.capabilities.isWebGL2;
  const glassRich = canTransmit
    ? new THREE.MeshPhysicalMaterial({
        color: 0xffffff,
        metalness: 0,
        roughness: 0.07,
        transmission: 1,
        thickness: 1.35,
        ior: 1.42,
        dispersion: 0.22,
        iridescence: 0.85,
        iridescenceIOR: 1.25,
        iridescenceThicknessMinimum: 180,
        iridescenceThicknessMaximum: 560,
        clearcoat: 1,
        clearcoatRoughness: 0.07,
        specularIntensity: 1,
        envMapIntensity: 1.1,
        attenuationColor: new THREE.Color('#E8C9CB'),
        attenuationDistance: 2.6,
      })
    : null;
  // Lighter "pearl" finish for phones / slower GPUs: no transmission pass.
  const glassLite = new THREE.MeshPhysicalMaterial({
    color: new THREE.Color('#EBD3D2'),
    metalness: 0.06,
    roughness: 0.15,
    transparent: true,
    opacity: 0.88,
    iridescence: 1,
    iridescenceIOR: 1.35,
    iridescenceThicknessMinimum: 220,
    iridescenceThicknessMaximum: 640,
    clearcoat: 1,
    clearcoatRoughness: 0.06,
    sheen: 0.7,
    sheenColor: new THREE.Color('#C49A9B'),
    sheenRoughness: 0.45,
    envMapIntensity: 1.5,
  });
  let glass = glassRich || glassLite;

  const gold = new THREE.MeshStandardMaterial({
    color: new THREE.Color(PALETTE.gold),
    metalness: 1,
    roughness: 0.26,
    envMapIntensity: 1.15,
  });

  /* ---------------- the jewel ---------------- */
  const jewel = new THREE.Group();
  scene.add(jewel);

  const seg = mobile ? 48 : 96;
  const pearl = new THREE.Mesh(new THREE.SphereGeometry(1, seg, Math.round(seg * 0.66)), glass);
  jewel.add(pearl);

  const halo = new THREE.Mesh(new THREE.TorusGeometry(1.42, 0.05, mobile ? 20 : 32, mobile ? 120 : 220), glass);
  halo.rotation.set(1.32, 0.22, 0);
  jewel.add(halo);

  const tube = mobile ? 1.8 : 1; // thicker hairlines on small, low-DPR screens
  const orbitA = new THREE.Mesh(new THREE.TorusGeometry(1.72, 0.0085 * tube, 10, 260), gold);
  const orbitB = new THREE.Mesh(new THREE.TorusGeometry(2.02, 0.0055 * tube, 10, 300), gold);
  orbitA.rotation.set(1.05, -0.35, 0.2);
  orbitB.rotation.set(-0.82, 0.62, 0.4);
  jewel.add(orbitA, orbitB);

  // a single tiny gold bead travelling on the outer orbit
  const beadMat = new THREE.MeshBasicMaterial({ color: new THREE.Color('#D9B48C') });
  const bead = new THREE.Mesh(new THREE.SphereGeometry(0.035 * (mobile ? 1.4 : 1), 20, 14), beadMat);
  orbitB.add(bead);

  /* ---------------- droplets ---------------- */
  const dropGeo = new THREE.SphereGeometry(1, mobile ? 32 : 48, mobile ? 20 : 32);
  const droplets = (mobile ? DROPLETS.slice(0, 4) : DROPLETS).map((d, i) => {
    const mesh = new THREE.Mesh(dropGeo, glass);
    mesh.scale.setScalar(d.r);
    mesh.userData = { ...d, phase: i * 1.7, speed: 0.35 + (i % 3) * 0.12 };
    scene.add(mesh);
    return mesh;
  });

  /* ---------------- motes of light ---------------- */
  const motes = createMotes(mobile ? 110 : 280);
  scene.add(motes.points);

  /* ---------------- state ---------------- */
  const size = { w: 1, h: 1, halfW: 1, halfH: 1 };
  const target = { x: 0, y: 0, r: 1, night: 0 };
  const current = { x: 0, y: 0, r: 0.0001, night: 0 };
  const pointer = { x: 0, y: 0, tx: 0, ty: 0 };
  let spin = 0;
  let scrollBoost = 0;
  let active = true;
  let dirty = true;
  let time = reducedMotion ? 6.5 : 0;
  let disposed = false;
  let lost = false;
  const perf = { frames: 0, acc: 0, stage: 0 };
  const dayColor = new THREE.Color(PALETTE.ivory);
  const nightColor = new THREE.Color(PALETTE.charcoal);

  canvas.addEventListener('webglcontextlost', (e) => {
    e.preventDefault();
    lost = true;
    if (typeof onContextLost === 'function') onContextLost();
  });

  function resize() {
    const w = canvas.clientWidth || window.innerWidth;
    const h = canvas.clientHeight || window.innerHeight;
    if (w === size.w && h === size.h) return;
    size.w = w;
    size.h = h;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    size.halfH = Math.tan(THREE.MathUtils.degToRad(FOV / 2)) * CAM_Z;
    size.halfW = size.halfH * camera.aspect;
    // backdrop covers the frustum at its depth with margin for parallax
    const d = CAM_Z - backdrop.mesh.position.z;
    const bh = Math.tan(THREE.MathUtils.degToRad(FOV / 2)) * d * 2 * 1.25;
    backdrop.mesh.scale.set(bh * camera.aspect, bh, 1);
    backdrop.uniforms.uAspect.value = camera.aspect;
    motes.uniforms.uPixelRatio.value = renderer.getPixelRatio();
    motes.uniforms.uSpread.value.set(size.halfW * 1.35, size.halfH * 1.5);
    dirty = true;
  }
  resize();

  /** Target in CSS pixels: centre (x, y), radius r. night: 0 = ivory, 1 = night. */
  function setTarget({ x, y, r, night = 0 }, immediate = false) {
    target.x = (x / size.w) * 2 - 1;
    target.y = -((y / size.h) * 2 - 1);
    target.r = (r / size.h) * size.halfH * 2;
    target.night = night;
    if (immediate) {
      current.x = target.x;
      current.y = target.y;
      current.r = target.r;
      current.night = target.night;
    }
    dirty = true;
  }

  function setPointer(nx, ny) {
    pointer.tx = nx;
    pointer.ty = ny;
  }

  function setScrollVelocity(v) {
    scrollBoost = Math.min(Math.abs(v) / 2500, 1.2);
  }

  function setActive(on) {
    active = on;
  }

  function adaptQuality(dt) {
    if (reducedMotion || perf.stage > 2) return;
    perf.frames++;
    if (perf.frames < 30) return; // warm-up
    perf.acc += dt;
    if (perf.frames < 120) return;
    const avg = perf.acc / 90;
    perf.frames = 0;
    perf.acc = 0;
    if (avg > 1 / 32) {
      perf.stage++;
      if (perf.stage === 1 && dpr > 1) {
        dpr = 1;
        renderer.setPixelRatio(dpr);
        renderer.setSize(size.w, size.h, false);
        motes.uniforms.uPixelRatio.value = dpr;
      } else if (glass !== glassLite) {
        glass = glassLite;
        pearl.material = halo.material = glassLite;
        droplets.forEach((m) => (m.material = glassLite));
      }
    } else {
      perf.stage = 3; // performing well — stop measuring
    }
  }

  function update(_t, dt) {
    if (disposed || lost) return;
    if (!active) return;
    if (reducedMotion && !dirty) return;

    const step = reducedMotion ? 0 : Math.min(dt, 0.05);
    time += step;

    // ease towards targets (snap in reduced motion)
    const kPos = reducedMotion ? 1 : 1 - Math.exp(-step * 2.4);
    const kNight = reducedMotion ? 1 : 1 - Math.exp(-step * 3.5);
    current.x += (target.x - current.x) * kPos;
    current.y += (target.y - current.y) * kPos;
    current.r += (target.r - current.r) * kPos;
    current.night += (target.night - current.night) * kNight;

    const kPtr = reducedMotion ? 0 : 1 - Math.exp(-step * 2.2);
    pointer.x += (pointer.tx - pointer.x) * kPtr;
    pointer.y += (pointer.ty - pointer.y) * kPtr;

    camera.position.x = pointer.x * 0.55;
    camera.position.y = pointer.y * 0.32;
    camera.lookAt(0, 0, 0);

    // jewel
    const bob = Math.sin(time * 0.7) * 0.05 * current.r;
    jewel.position.set(current.x * size.halfW, current.y * size.halfH + bob, 0);
    jewel.scale.setScalar(Math.max(current.r, 0.0001));
    jewel.rotation.y = pointer.x * 0.25;
    jewel.rotation.x = -pointer.y * 0.18;

    spin += step * (1 + scrollBoost * 3);
    scrollBoost *= 0.94;
    orbitA.rotation.z = spin * 0.16;
    orbitB.rotation.z = -spin * 0.11;
    orbitA.rotation.x = 1.05 + Math.sin(time * 0.3) * 0.08;
    halo.rotation.z = spin * 0.05;
    halo.rotation.x = 1.32 + Math.sin(time * 0.25) * 0.06;
    const a = spin * 0.6;
    bead.position.set(Math.cos(a) * 2.02, Math.sin(a) * 2.02, 0);

    // droplets float in screen-relative space
    const tanHalf = Math.tan(THREE.MathUtils.degToRad(FOV / 2));
    for (const m of droplets) {
      const u = m.userData;
      const halfH = tanHalf * (CAM_Z - u.z);
      const halfW = halfH * camera.aspect;
      m.position.set(
        u.x * halfW + Math.sin(time * u.speed * 0.7 + u.phase) * 0.12,
        u.y * halfH + Math.sin(time * u.speed + u.phase) * 0.18,
        u.z
      );
    }

    // backdrop + motes
    const focusU = 0.5 + (current.x * 0.5) / 1.25;
    const focusV = 0.5 + (current.y * 0.5) / 1.25;
    backdrop.uniforms.uFocus.value.set(focusU, focusV);
    backdrop.uniforms.uTime.value = time;
    backdrop.uniforms.uNight.value = current.night;
    motes.uniforms.uTime.value = time;
    motes.uniforms.uNight.value = current.night;
    scene.background.copy(dayColor).lerp(nightColor, current.night);
    renderer.toneMappingExposure = 1 + current.night * 0.25;

    renderer.render(scene, camera);
    dirty = false;
    adaptQuality(dt);
  }

  function dispose() {
    if (disposed) return;
    disposed = true;
    disposeObject(scene);
    envRT.dispose();
    glassLite.dispose();
    if (glassRich) glassRich.dispose();
    renderer.dispose();
  }

  return {
    renderer,
    scene,
    camera,
    resize,
    setTarget,
    setPointer,
    setScrollVelocity,
    setActive,
    update,
    dispose,
    get isRich() {
      return glass === glassRich;
    },
  };
}

/* ======================================================================== */

function buildStudio() {
  const env = new THREE.Scene();
  const room = new THREE.Mesh(
    new THREE.SphereGeometry(30, 32, 16),
    new THREE.MeshBasicMaterial({ color: new THREE.Color('#D8CCC2'), side: THREE.BackSide })
  );
  env.add(room);
  const panel = (w, h, color, intensity, pos) => {
    const mesh = new THREE.Mesh(
      new THREE.PlaneGeometry(w, h),
      new THREE.MeshBasicMaterial({ color: new THREE.Color(color).multiplyScalar(intensity), side: THREE.DoubleSide })
    );
    mesh.position.set(pos[0], pos[1], pos[2]);
    mesh.lookAt(0, 0, 0);
    env.add(mesh);
  };
  panel(18, 6, '#FFFFFF', 5.5, [0, 15, 3]); // overhead softbox
  panel(5, 14, '#FFE3E0', 3.4, [-15, 3, 6]); // rose key
  panel(4, 12, '#FFEBD2', 2.8, [15, 1, 3]); // warm fill
  panel(12, 10, '#763C49', 1.4, [5, -1, -15]); // burgundy back wall
  panel(26, 26, '#2B211E', 1, [0, -15, 0]); // dark floor — gives glass its edges
  return env;
}

function createBackdrop() {
  const uniforms = {
    uTime: { value: 0 },
    uNight: { value: 0 },
    uAspect: { value: 1 },
    uFocus: { value: new THREE.Vector2(0.5, 0.5) },
    uIvory: { value: new THREE.Color(PALETTE.ivory) },
    uCharcoal: { value: new THREE.Color(PALETTE.charcoal) },
    uRose: { value: new THREE.Color(PALETTE.rose) },
    uChampagne: { value: new THREE.Color(PALETTE.champagne) },
    uBurgundy: { value: new THREE.Color(PALETTE.burgundy) },
  };
  const material = new THREE.ShaderMaterial({
    uniforms,
    depthWrite: false,
    toneMapped: false,
    vertexShader: /* glsl */ `
      varying vec2 vUv;
      void main() {
        vUv = uv;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
      }`,
    fragmentShader: /* glsl */ `
      uniform float uTime;
      uniform float uNight;
      uniform float uAspect;
      uniform vec2 uFocus;
      uniform vec3 uIvory, uCharcoal, uRose, uChampagne, uBurgundy;
      varying vec2 vUv;

      float glow(vec2 p, vec2 c, float r) {
        vec2 d = p - c;
        d.x *= uAspect;
        return exp(-dot(d, d) / (r * r));
      }

      void main() {
        vec2 f = uFocus + vec2(sin(uTime * 0.11), cos(uTime * 0.09)) * 0.012;
        float g1 = glow(vUv, f, 0.16);
        float g2 = glow(vUv, f + vec2(0.11 + 0.02 * sin(uTime * 0.07), -0.1), 0.22);
        float g3 = glow(vUv, vec2(0.82, 0.86) + 0.03 * vec2(cos(uTime * 0.05), sin(uTime * 0.06)), 0.3);

        vec3 col = mix(uIvory, uCharcoal, uNight);
        col = mix(col, mix(uRose, uBurgundy, uNight), g1 * mix(0.3, 0.7, uNight));
        col = mix(col, mix(uChampagne, uRose * 0.42, uNight), g2 * mix(0.55, 0.32, uNight));
        col = mix(col, mix(uChampagne, uBurgundy * 0.7, uNight), g3 * mix(0.35, 0.4, uNight));

        float n = fract(sin(dot(gl_FragCoord.xy, vec2(12.9898, 78.233))) * 43758.5453);
        col += (n - 0.5) / 512.0;
        gl_FragColor = vec4(col, 1.0);
        #include <colorspace_fragment>
      }`,
  });
  const mesh = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), material);
  mesh.position.z = -9;
  mesh.renderOrder = -1;
  mesh.frustumCulled = false;
  return { mesh, uniforms };
}

function createMotes(count) {
  const geometry = new THREE.BufferGeometry();
  const positions = new Float32Array(count * 3);
  const seeds = new Float32Array(count);
  const scales = new Float32Array(count);
  for (let i = 0; i < count; i++) {
    positions[i * 3] = Math.random() * 2 - 1; // normalised, scaled in the shader
    positions[i * 3 + 1] = Math.random() * 2 - 1;
    positions[i * 3 + 2] = -6 + Math.random() * 9;
    seeds[i] = Math.random();
    scales[i] = 0.35 + Math.pow(Math.random(), 2.2) * 1.6;
  }
  geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
  geometry.setAttribute('aSeed', new THREE.BufferAttribute(seeds, 1));
  geometry.setAttribute('aScale', new THREE.BufferAttribute(scales, 1));

  const uniforms = {
    uTime: { value: 0 },
    uNight: { value: 0 },
    uPixelRatio: { value: 1 },
    uSize: { value: 58 },
    uSpread: { value: new THREE.Vector2(8, 5) },
    uDayA: { value: new THREE.Color('#A9805F') },
    uDayB: { value: new THREE.Color('#9C5D69') },
    uNightA: { value: new THREE.Color('#F1E2CF') },
    uNightB: { value: new THREE.Color('#E3B9BB') },
  };
  const material = new THREE.ShaderMaterial({
    uniforms,
    transparent: true,
    depthWrite: false,
    toneMapped: false,
    vertexShader: /* glsl */ `
      uniform float uTime;
      uniform float uPixelRatio;
      uniform float uSize;
      uniform vec2 uSpread;
      attribute float aSeed;
      attribute float aScale;
      varying float vSeed;
      varying float vTwinkle;
      void main() {
        vec3 p = position;
        float speed = 0.025 + aSeed * 0.05;
        float y = fract(p.y * 0.5 + 0.5 + uTime * speed) * 2.0 - 1.0;
        p.x = p.x * uSpread.x + sin(uTime * (0.18 + aSeed * 0.25) + aSeed * 40.0) * 0.25;
        p.y = y * uSpread.y;
        vec4 mv = modelViewMatrix * vec4(p, 1.0);
        gl_Position = projectionMatrix * mv;
        gl_PointSize = uSize * aScale * uPixelRatio / -mv.z;
        vSeed = aSeed;
        vTwinkle = 0.45 + 0.55 * sin(uTime * (0.6 + aSeed * 1.2) + aSeed * 30.0);
        // fade near the wrap edges
        vTwinkle *= smoothstep(1.0, 0.82, abs(y));
      }`,
    fragmentShader: /* glsl */ `
      uniform float uNight;
      uniform vec3 uDayA, uDayB, uNightA, uNightB;
      varying float vSeed;
      varying float vTwinkle;
      void main() {
        float d = length(gl_PointCoord - 0.5);
        float a = smoothstep(0.5, 0.0, d);
        a *= a;
        vec3 day = mix(uDayA, uDayB, step(0.55, vSeed));
        vec3 night = mix(uNightA, uNightB, step(0.55, vSeed));
        vec3 col = mix(day, night, uNight);
        float alpha = a * max(vTwinkle, 0.0) * mix(0.5, 0.85, uNight);
        gl_FragColor = vec4(col, alpha);
        #include <colorspace_fragment>
      }`,
  });
  const points = new THREE.Points(geometry, material);
  points.frustumCulled = false;
  return { points, uniforms };
}

function disposeObject(root) {
  root.traverse((obj) => {
    if (obj.geometry) obj.geometry.dispose();
    if (obj.material) {
      const mats = Array.isArray(obj.material) ? obj.material : [obj.material];
      mats.forEach((m) => m.dispose());
    }
  });
}
