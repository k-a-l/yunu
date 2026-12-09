/**
 * social.js — social cards, real QR codes (pure JS encoder), copy-to-clipboard,
 * QR downloads (PNG) and the combined "scan to connect" sheet.
 */
import { QrCode, ECC } from '../../js/qrcode.js';

/* Brand geometry (generated from the YD monogram) */
const MONO = {
  D: 'M117.37 204.53L117.37 204.53Q112.95 204.53 106.47 204.05Q99.99 203.58 94.46 203.58L94.46 203.58Q89.41 203.58 84.67 203.74Q79.93 203.89 76.14 203.89L76.14 203.89Q75.82 203.89 75.82 202.95Q75.82 202 76.14 202L76.14 202Q82.14 202 85.22 201.21Q88.3 200.42 89.33 198.05Q90.36 195.68 90.36 191.1L90.36 191.1L90.36 117.94Q90.36 113.36 89.33 111.07Q88.3 108.78 85.3 107.91Q82.3 107.04 76.29 107.04L76.29 107.04Q75.98 107.04 75.98 106.09Q75.98 105.14 76.29 105.14L76.29 105.14Q80.09 105.14 84.75 105.38Q89.41 105.62 94.46 105.62L94.46 105.62Q99.52 105.62 105.29 105.22Q111.05 104.83 115.16 104.83L115.16 104.83Q132.07 104.83 144.71 111.15Q157.35 117.47 164.38 128.37Q171.41 139.27 171.41 152.86L171.41 152.86Q171.41 164.71 167.14 174.27Q162.88 183.83 155.37 190.54Q147.87 197.26 138.07 200.89Q128.28 204.53 117.37 204.53M115.79 202.47L115.79 202.47Q129.07 202.47 139.26 197.18Q149.45 191.89 155.29 181.54Q161.14 171.19 161.14 156.34L161.14 156.34Q161.14 142.43 155.69 131.29Q150.24 120.15 140.28 113.52Q130.33 106.88 116.58 106.88L116.58 106.88Q106.95 106.88 102.84 108.86Q98.73 110.83 98.73 118.26L98.73 118.26L98.73 189.36Q98.73 196.15 101.97 199.31Q105.21 202.47 115.79 202.47',
  Y: 'M43.84 211.79L43.84 211.79Q43.12 211.79 43.12 210.72Q43.12 209.65 43.84 209.65L43.84 209.65Q49.55 209.65 52.68 208.76Q55.8 207.87 57.32 205.19Q58.83 202.51 59.55 197.33L59.55 197.33L66.33 158.05L48.12 115.03Q45.27 108.24 42.05 105.29Q38.84 102.35 33.3 102.35L33.3 102.35Q32.59 102.35 32.59 101.28Q32.59 100.21 33.3 100.21L33.3 100.21Q35.8 100.21 38.75 100.47Q41.69 100.74 44.37 100.74L44.37 100.74Q50.26 100.74 55.62 100.47Q60.98 100.21 64.91 100.21L64.91 100.21Q65.08 100.21 65.08 100.21L65.08 100.21Q65.44 100.38 65.26 101.28L65.26 101.28Q65.08 102.35 64.37 102.35L64.37 102.35Q58.3 102.35 56.6 103.96Q54.91 105.56 56.51 109.49L56.51 109.49L74.72 153.41L99.9 118.24Q105.61 110.38 105.08 106.37Q104.54 102.35 97.76 102.35L97.76 102.35Q97.22 102.35 97.22 101.28Q97.22 100.21 97.76 100.21L97.76 100.21Q101.86 100.21 105.43 100.47Q109 100.74 114.72 100.74L114.72 100.74Q118.47 100.74 120.88 100.47Q123.29 100.21 126.68 100.21L126.68 100.21Q127.39 100.21 127.39 101.28Q127.39 102.35 126.68 102.35L126.68 102.35Q121.15 102.35 115.16 106.46Q109.18 110.56 103.47 118.42L103.47 118.42L75.08 156.8L67.94 197.33Q66.69 205.01 68.57 207.33Q70.44 209.65 79.19 209.65L79.19 209.65Q79.9 209.65 79.9 210.72Q79.9 211.79 79.19 211.79L79.19 211.79Q75.62 211.79 71.24 211.62Q66.87 211.44 61.69 211.44L61.69 211.44Q56.34 211.44 51.87 211.62Q47.41 211.79 43.84 211.79',
  box: { x: 32.6, y: 100.2, w: 138.8, h: 111.6 },
};

/* Platform glyphs (Simple Icons, CC0) for canvas exports */
const GLYPHS = {
  facebook: 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z',
  instagram: 'M7.0301.084c-1.2768.0602-2.1487.264-2.911.5634-.7888.3075-1.4575.72-2.1228 1.3877-.6652.6677-1.075 1.3368-1.3802 2.127-.2954.7638-.4956 1.6365-.552 2.914-.0564 1.2775-.0689 1.6882-.0626 4.947.0062 3.2586.0206 3.6671.0825 4.9473.061 1.2765.264 2.1482.5635 2.9107.308.7889.72 1.4573 1.388 2.1228.6679.6655 1.3365 1.0743 2.1285 1.38.7632.295 1.6361.4961 2.9134.552 1.2773.056 1.6884.069 4.9462.0627 3.2578-.0062 3.668-.0207 4.9478-.0814 1.28-.0607 2.147-.2652 2.9098-.5633.7889-.3086 1.4578-.72 2.1228-1.3881.665-.6682 1.0745-1.3378 1.3795-2.1284.2957-.7632.4966-1.636.552-2.9124.056-1.2809.0692-1.6898.063-4.948-.0063-3.2583-.021-3.6668-.0817-4.9465-.0607-1.2797-.264-2.1487-.5633-2.9117-.3084-.7889-.72-1.4568-1.3876-2.1228C21.2982 1.33 20.628.9208 19.8378.6165 19.074.321 18.2017.1197 16.9244.0645 15.6471.0093 15.236-.005 11.977.0014 8.718.0076 8.31.0215 7.0301.0839m.1402 21.6932c-1.17-.0509-1.8053-.2453-2.2287-.408-.5606-.216-.96-.4771-1.3819-.895-.422-.4178-.6811-.8186-.9-1.378-.1644-.4234-.3624-1.058-.4171-2.228-.0595-1.2645-.072-1.6442-.079-4.848-.007-3.2037.0053-3.583.0607-4.848.05-1.169.2456-1.805.408-2.2282.216-.5613.4762-.96.895-1.3816.4188-.4217.8184-.6814 1.3783-.9003.423-.1651 1.0575-.3614 2.227-.4171 1.2655-.06 1.6447-.072 4.848-.079 3.2033-.007 3.5835.005 4.8495.0608 1.169.0508 1.8053.2445 2.228.408.5608.216.96.4754 1.3816.895.4217.4194.6816.8176.9005 1.3787.1653.4217.3617 1.056.4169 2.2263.0602 1.2655.0739 1.645.0796 4.848.0058 3.203-.0055 3.5834-.061 4.848-.051 1.17-.245 1.8055-.408 2.2294-.216.5604-.4763.96-.8954 1.3814-.419.4215-.8181.6811-1.3783.9-.4224.1649-1.0577.3617-2.2262.4174-1.2656.0595-1.6448.072-4.8493.079-3.2045.007-3.5825-.006-4.848-.0608M16.953 5.5864A1.44 1.44 0 1 0 18.39 4.144a1.44 1.44 0 0 0-1.437 1.4424M5.8385 12.012c.0067 3.4032 2.7706 6.1557 6.173 6.1493 3.4026-.0065 6.157-2.7701 6.1506-6.1733-.0065-3.4032-2.771-6.1565-6.174-6.1498-3.403.0067-6.156 2.771-6.1496 6.1738M8 12.0077a4 4 0 1 1 4.008 3.9921A3.9996 3.9996 0 0 1 8 12.0077',
  tiktok: 'M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z',
};


const COLOR = {
  ivory: '#F7F3ED',
  champagne: '#E9DFD2',
  espresso: '#241D1B',
  burgundy: '#763C49',
  rose: '#C49A9B',
  muted: '#5E5450',
};

const QUIET = 4; // standard quiet zone, in modules

const escapeHtml = (s = '') =>
  String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

export function initSocial(config, { toast = () => {} } = {}) {
  const profiles = Array.isArray(config.social) ? config.social : [];
  const codes = new Map();
  profiles.forEach((p) => codes.set(p.id, QrCode.encodeText(p.url, ECC.H)));

  renderCards(profiles, codes, toast);
  renderConnect(config, profiles, codes, toast);
  renderLists(profiles);

  return { codes };
}

/* ======================================================================== */
/* QR helpers                                                               */
/* ======================================================================== */

function finderOrigins(qr) {
  return [
    [0, 0],
    [qr.size - 7, 0],
    [0, qr.size - 7],
  ];
}

function logoSpan(qr) {
  let k = Math.round(qr.size * 0.24);
  if (k % 2 !== qr.size % 2) k += 1; // keep it centred on whole modules
  return k;
}

function qrGeometry(qr, logo) {
  const finders = finderOrigins(qr);
  const inFinder = (x, y) => finders.some(([fx, fy]) => x >= fx && x < fx + 7 && y >= fy && y < fy + 7);
  const k = logo ? logoSpan(qr) : 0;
  const c0 = (qr.size - k) / 2;
  const inLogo = (x, y) => logo && x >= c0 && x < c0 + k && y >= c0 && y < c0 + k;
  return { finders, inFinder, inLogo, k, c0 };
}

/** SVG markup for a QR code. Modules use currentColor; the centre carries the YD monogram. */
export function qrSvg(qr, { label = 'QR code', logo = true } = {}) {
  const { finders, inFinder, inLogo, k, c0 } = qrGeometry(qr, logo);
  const n = qr.size + QUIET * 2;
  const d = qr.toPathData(QUIET, (x, y) => inFinder(x, y) || inLogo(x, y));

  const eyes = finders
    .map(([fx, fy]) => {
      const x = fx + QUIET;
      const y = fy + QUIET;
      return `<rect x="${x + 0.5}" y="${y + 0.5}" width="6" height="6" rx="1.4" fill="none" stroke="currentColor" stroke-width="1"/><rect x="${x + 2}" y="${y + 2}" width="3" height="3" rx="0.7" fill="currentColor"/>`;
    })
    .join('');

  let mark = '';
  if (logo) {
    const lx = c0 + QUIET;
    const ly = c0 + QUIET;
    const inset = k * 0.17;
    const s = (k - inset * 2) / MONO.box.w;
    const tx = lx + inset - MONO.box.x * s;
    const ty = ly + k / 2 - (MONO.box.y + MONO.box.h / 2) * s;
    mark =
      `<rect x="${lx}" y="${ly}" width="${k}" height="${k}" rx="${(k * 0.24).toFixed(2)}" fill="#fff"/>` +
      `<g transform="translate(${tx.toFixed(3)} ${ty.toFixed(3)}) scale(${s.toFixed(5)})">` +
      `<path d="${MONO.D}" fill="${COLOR.burgundy}"/>` +
      `<path d="${MONO.Y}" fill="none" stroke="#fff" stroke-width="7" stroke-linejoin="round"/>` +
      `<path d="${MONO.Y}" fill="${COLOR.burgundy}"/></g>`;
  }

  return (
    `<svg class="qr" viewBox="0 0 ${n} ${n}" role="img" aria-label="${escapeHtml(label)}" xmlns="http://www.w3.org/2000/svg">` +
    `<rect width="${n}" height="${n}" fill="#fff"/>` +
    `<path d="${d}" fill="currentColor" shape-rendering="crispEdges"/>` +
    eyes +
    mark +
    `</svg>`
  );
}

/** Paint a QR code into a 2D canvas context at (ox, oy) with module size m (quiet zone included). */
function paintQr(ctx, qr, ox, oy, m, { logo = true, color = COLOR.espresso } = {}) {
  const { finders, inFinder, inLogo, k, c0 } = qrGeometry(qr, logo);
  const n = qr.size + QUIET * 2;
  ctx.fillStyle = '#FFFFFF';
  ctx.fillRect(Math.round(ox), Math.round(oy), Math.round(n * m), Math.round(n * m));
  ctx.fillStyle = color;
  for (let y = 0; y < qr.size; y++) {
    for (let x = 0; x < qr.size; x++) {
      if (!qr.get(x, y) || inFinder(x, y) || inLogo(x, y)) continue;
      const x0 = Math.round(ox + (x + QUIET) * m);
      const y0 = Math.round(oy + (y + QUIET) * m);
      const x1 = Math.round(ox + (x + QUIET + 1) * m);
      const y1 = Math.round(oy + (y + QUIET + 1) * m);
      ctx.fillRect(x0, y0, x1 - x0, y1 - y0);
    }
  }
  finders.forEach(([fx, fy]) => {
    const x = ox + (fx + QUIET) * m;
    const y = oy + (fy + QUIET) * m;
    ctx.fillStyle = color;
    roundRect(ctx, x, y, 7 * m, 7 * m, 1.9 * m);
    ctx.fill();
    ctx.fillStyle = '#FFFFFF';
    roundRect(ctx, x + m, y + m, 5 * m, 5 * m, 1.1 * m);
    ctx.fill();
    ctx.fillStyle = color;
    roundRect(ctx, x + 2 * m, y + 2 * m, 3 * m, 3 * m, 0.7 * m);
    ctx.fill();
  });
  if (logo) {
    const lx = ox + (c0 + QUIET) * m;
    const ly = oy + (c0 + QUIET) * m;
    const size = k * m;
    ctx.fillStyle = '#FFFFFF';
    roundRect(ctx, lx, ly, size, size, size * 0.24);
    ctx.fill();
    const inset = size * 0.17;
    const s = (size - inset * 2) / MONO.box.w;
    ctx.save();
    ctx.translate(lx + inset - MONO.box.x * s, ly + size / 2 - (MONO.box.y + MONO.box.h / 2) * s);
    ctx.scale(s, s);
    ctx.fillStyle = COLOR.burgundy;
    ctx.fill(new Path2D(MONO.D));
    ctx.strokeStyle = '#FFFFFF';
    ctx.lineWidth = 7;
    ctx.lineJoin = 'round';
    ctx.stroke(new Path2D(MONO.Y));
    ctx.fill(new Path2D(MONO.Y));
    ctx.restore();
  }
}

function roundRect(ctx, x, y, w, h, r) {
  const rr = Math.min(r, w / 2, h / 2);
  ctx.beginPath();
  ctx.moveTo(x + rr, y);
  ctx.arcTo(x + w, y, x + w, y + h, rr);
  ctx.arcTo(x + w, y + h, x, y + h, rr);
  ctx.arcTo(x, y + h, x, y, rr);
  ctx.arcTo(x, y, x + w, y, rr);
  ctx.closePath();
}

function drawGlyph(ctx, id, cx, cy, size, color) {
  if (!GLYPHS[id]) return;
  ctx.save();
  ctx.translate(cx - size / 2, cy - size / 2);
  ctx.scale(size / 24, size / 24);
  ctx.fillStyle = color;
  ctx.fill(new Path2D(GLYPHS[id]));
  ctx.restore();
}

function drawMonogramMark(ctx, cx, cy, height, color) {
  // arch + letters, scaled from the 200 × 250 artboard
  const s = height / 250;
  ctx.save();
  ctx.translate(cx - 100 * s, cy - 125 * s);
  ctx.scale(s, s);
  ctx.strokeStyle = color;
  ctx.lineWidth = 2.6;
  ctx.stroke(new Path2D('M2.5,247.5V100A97.5,97.5 0 0 1 197.5,100V247.5Z'));
  ctx.lineWidth = 1.1;
  ctx.stroke(new Path2D('M10.5,239.5V100A89.5,89.5 0 0 1 189.5,100V239.5Z'));
  ctx.fillStyle = color;
  ctx.fill(new Path2D(MONO.D));
  ctx.strokeStyle = COLOR.ivory;
  ctx.lineWidth = 7;
  ctx.lineJoin = 'round';
  ctx.stroke(new Path2D(MONO.Y));
  ctx.fillStyle = color;
  ctx.fill(new Path2D(MONO.Y));
  ctx.restore();
}

function setSpacing(ctx, px) {
  if ('letterSpacing' in ctx) ctx.letterSpacing = `${px}px`;
}

async function ensureFonts() {
  if (!document.fonts) return;
  try {
    await Promise.all([
      document.fonts.load('italic 300 80px "Cormorant Garamond"'),
      document.fonts.load('400 40px "Cormorant Garamond"'),
      document.fonts.load('500 24px "Jost"'),
      document.fonts.load('400 24px "Jost"'),
    ]);
  } catch (e) {
    /* fall back to system fonts */
  }
}

function saveCanvas(canvas, filename) {
  return new Promise((resolve) => {
    const fallback = () => {
      const a = document.createElement('a');
      a.href = canvas.toDataURL('image/png');
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      resolve(true);
    };
    if (!canvas.toBlob) return fallback();
    canvas.toBlob((blob) => {
      if (!blob) return fallback();
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(() => URL.revokeObjectURL(url), 4000);
      resolve(true);
    }, 'image/png');
  });
}

/** A single high-resolution QR card (1200 × 1560 PNG). */
async function downloadProfileQr(profile, qr) {
  await ensureFonts();
  const W = 1200;
  const H = 1560;
  const c = document.createElement('canvas');
  c.width = W;
  c.height = H;
  const ctx = c.getContext('2d');

  ctx.fillStyle = COLOR.ivory;
  ctx.fillRect(0, 0, W, H);
  ctx.strokeStyle = 'rgba(36,29,27,0.14)';
  ctx.lineWidth = 2;
  roundRect(ctx, 40, 40, W - 80, H - 80, 36);
  ctx.stroke();

  drawMonogramMark(ctx, W / 2, 150, 120, COLOR.burgundy);

  ctx.textAlign = 'center';
  ctx.textBaseline = 'alphabetic';
  ctx.fillStyle = COLOR.espresso;
  setSpacing(ctx, 10);
  ctx.font = '500 22px Jost, "Helvetica Neue", Arial, sans-serif';
  ctx.fillText('YUNEESHA DHUNGANA', W / 2 + 5, 262);
  setSpacing(ctx, 0);

  const n = qr.size + QUIET * 2;
  const m = Math.floor(820 / n);
  const qrPx = m * n;
  const ox = Math.round((W - qrPx) / 2);
  const oy = 320;
  ctx.save();
  ctx.shadowColor = 'rgba(36,29,27,0.18)';
  ctx.shadowBlur = 50;
  ctx.shadowOffsetY = 24;
  ctx.fillStyle = '#FFFFFF';
  roundRect(ctx, ox - 36, oy - 36, qrPx + 72, qrPx + 72, 44);
  ctx.fill();
  ctx.restore();
  paintQr(ctx, qr, ox, oy, m, { logo: true });

  const ty = oy + qrPx + 120;
  drawGlyph(ctx, profile.id, W / 2, ty - 26, 40, COLOR.burgundy);
  ctx.fillStyle = COLOR.espresso;
  ctx.font = 'italic 300 86px "Cormorant Garamond", Garamond, serif';
  ctx.fillText(profile.platform, W / 2, ty + 70);
  setSpacing(ctx, 4);
  ctx.font = '500 28px Jost, "Helvetica Neue", Arial, sans-serif';
  ctx.fillStyle = COLOR.burgundy;
  ctx.fillText(profile.handle, W / 2, ty + 122);
  setSpacing(ctx, 0);
  ctx.font = '400 22px Jost, "Helvetica Neue", Arial, sans-serif';
  ctx.fillStyle = COLOR.muted;
  ctx.fillText(profile.url.replace(/^https?:\/\//, ''), W / 2, ty + 166);

  return saveCanvas(c, `yuneesha-dhungana-${profile.id}-qr.png`);
}

/** All profiles on one sheet (2400 × 1500 PNG). */
async function downloadSheet(profiles, codes) {
  await ensureFonts();
  const W = 2400;
  const H = 1500;
  const c = document.createElement('canvas');
  c.width = W;
  c.height = H;
  const ctx = c.getContext('2d');
  ctx.fillStyle = COLOR.ivory;
  ctx.fillRect(0, 0, W, H);
  ctx.strokeStyle = 'rgba(36,29,27,0.14)';
  ctx.lineWidth = 2;
  roundRect(ctx, 48, 48, W - 96, H - 96, 40);
  ctx.stroke();

  drawMonogramMark(ctx, W / 2, 170, 140, COLOR.burgundy);
  ctx.textAlign = 'center';
  ctx.fillStyle = COLOR.espresso;
  ctx.font = 'italic 300 92px "Cormorant Garamond", Garamond, serif';
  ctx.fillText('Find me elsewhere.', W / 2, 360);
  setSpacing(ctx, 10);
  ctx.font = '500 24px Jost, "Helvetica Neue", Arial, sans-serif';
  ctx.fillStyle = COLOR.burgundy;
  ctx.fillText('YUNEESHA DHUNGANA — SCAN TO CONNECT', W / 2 + 5, 420);
  setSpacing(ctx, 0);

  const colW = (W - 240) / profiles.length;
  profiles.forEach((p, i) => {
    const qr = codes.get(p.id);
    const n = qr.size + QUIET * 2;
    const m = Math.floor(560 / n);
    const qrPx = m * n;
    const cx = 120 + colW * i + colW / 2;
    const ox = Math.round(cx - qrPx / 2);
    const oy = 520;
    ctx.save();
    ctx.shadowColor = 'rgba(36,29,27,0.16)';
    ctx.shadowBlur = 40;
    ctx.shadowOffsetY = 18;
    ctx.fillStyle = '#FFFFFF';
    roundRect(ctx, ox - 28, oy - 28, qrPx + 56, qrPx + 56, 36);
    ctx.fill();
    ctx.restore();
    paintQr(ctx, qr, ox, oy, m, { logo: true });
    const ty = oy + qrPx + 110;
    drawGlyph(ctx, p.id, cx, ty - 22, 34, COLOR.burgundy);
    ctx.fillStyle = COLOR.espresso;
    ctx.font = 'italic 300 66px "Cormorant Garamond", Garamond, serif';
    ctx.fillText(p.platform, cx, ty + 56);
    setSpacing(ctx, 3);
    ctx.font = '500 24px Jost, "Helvetica Neue", Arial, sans-serif';
    ctx.fillStyle = COLOR.burgundy;
    ctx.fillText(p.handle, cx, ty + 100);
    setSpacing(ctx, 0);
  });
  return saveCanvas(c, 'yuneesha-dhungana-social-qr-sheet.png');
}

/* ======================================================================== */
/* Clipboard & sharing                                                      */
/* ======================================================================== */

export async function copyText(text) {
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(text);
      return true;
    }
  } catch (e) {
    /* fall through to the legacy path */
  }
  const ta = document.createElement('textarea');
  ta.value = text;
  ta.setAttribute('readonly', '');
  ta.style.position = 'fixed';
  ta.style.top = '-1000px';
  ta.style.opacity = '0';
  document.body.appendChild(ta);
  ta.select();
  ta.setSelectionRange(0, text.length);
  let ok = false;
  try {
    ok = document.execCommand('copy');
  } catch (e) {
    ok = false;
  }
  ta.remove();
  return ok;
}

function flash(button, text) {
  const label = button.querySelector('span');
  const use = button.querySelector('use');
  if (!label) return;
  const prevText = label.textContent;
  const prevIcon = use?.getAttribute('href');
  label.textContent = text;
  use?.setAttribute('href', '#i-check');
  button.classList.add('is-done');
  clearTimeout(button._t);
  button._t = setTimeout(() => {
    label.textContent = prevText;
    if (prevIcon) use?.setAttribute('href', prevIcon);
    button.classList.remove('is-done');
  }, 1800);
}

/* ======================================================================== */
/* Rendering                                                                */
/* ======================================================================== */

function renderCards(profiles, codes, toast) {
  const grid = document.getElementById('social-grid');
  if (!grid) return;
  grid.innerHTML = '';
  profiles.forEach((p, i) => {
    const qr = codes.get(p.id);
    const card = document.createElement('article');
    card.className = 's-card' + (p.featured ? ' s-card--featured' : '');
    card.dataset.reveal = '';
    card.style.setProperty('--delay', `${i * 120}ms`);
    card.setAttribute('aria-labelledby', `s-${p.id}-name`);
    card.innerHTML = `
      <div class="s-card__top">
        <span class="s-card__icon" aria-hidden="true"><svg><use href="#i-${p.id}"/></svg></span>
        <div>
          <h3 class="s-card__name" id="s-${p.id}-name">${escapeHtml(p.platform)}</h3>
          <span class="s-card__handle">${escapeHtml(p.handle)}</span>
        </div>
      </div>
      <p class="s-card__line">${escapeHtml(p.line || '')}</p>
      <a class="qr-plate" href="${escapeHtml(p.url)}" target="_blank" rel="noopener noreferrer" data-cursor="link"
         aria-label="Scan to open ${escapeHtml(p.platform)} — QR code for ${escapeHtml(p.handle)}; select to open the profile in a new tab">
        <span class="qr-plate__glyph" aria-hidden="true"><svg><use href="#i-${p.id}"/></svg></span>
        ${qrSvg(qr, { label: `QR code linking to ${p.url}` })}
        <span class="qr-plate__label" aria-hidden="true">Scan to open ${escapeHtml(p.platform)}</span>
      </a>
      <div class="s-card__actions">
        <a class="btn btn--solid s-card__visit" href="${escapeHtml(p.url)}" target="_blank" rel="noopener noreferrer" data-cursor="link">
          <span>Visit profile</span><svg aria-hidden="true"><use href="#i-arrow-out"/></svg><span class="sr-only"> on ${escapeHtml(p.platform)} (opens in a new tab)</span>
        </a>
        <button class="btn btn--ghost" type="button" data-copy data-cursor="link" aria-label="Copy link — ${escapeHtml(p.platform)} profile">
          <svg aria-hidden="true"><use href="#i-copy"/></svg><span>Copy link</span>
        </button>
        <button class="btn btn--ghost" type="button" data-download data-cursor="link" aria-label="Download QR — ${escapeHtml(p.platform)} (PNG)">
          <svg aria-hidden="true"><use href="#i-download"/></svg><span>Download QR</span>
        </button>
      </div>`;

    card.querySelector('[data-copy]').addEventListener('click', async (e) => {
      const btn = e.currentTarget; // capture before awaiting — currentTarget resets after dispatch
      const ok = await copyText(p.url);
      flash(btn, ok ? 'Copied' : 'Press ⌘/Ctrl+C');
      toast(ok ? `${p.platform} link copied` : 'Copy unavailable — long-press the link instead');
    });
    card.querySelector('[data-download]').addEventListener('click', async (e) => {
      const btn = e.currentTarget;
      await downloadProfileQr(p, qr);
      flash(btn, 'Saved');
      toast(`${p.platform} QR code downloaded`);
    });

    // gentle tilt on fine pointers
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
      card.addEventListener('pointermove', (e) => {
        const r = card.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;
        card.style.setProperty('--ry', `${(x * 5).toFixed(2)}deg`);
        card.style.setProperty('--rx', `${(-y * 4).toFixed(2)}deg`);
      });
      card.addEventListener('pointerleave', () => {
        card.style.setProperty('--ry', '0deg');
        card.style.setProperty('--rx', '0deg');
      });
    }
    grid.appendChild(card);
  });
}

function renderConnect(config, profiles, codes, toast) {
  const box = document.getElementById('connect');
  if (!box || !profiles.length) return;
  box.innerHTML = `
    <div class="connect__brand">
      <svg class="connect__mono" aria-hidden="true"><use href="#i-mono"/></svg>
      <h3 class="connect__title">Scan to <em>connect</em></h3>
      <p class="connect__text">Every profile in one place — point a phone camera at any code, or tap one to open it. Save the sheet to share in print or in stories.</p>
      <div class="connect__actions">
        <button class="btn btn--solid" type="button" data-sheet data-cursor="link"><svg aria-hidden="true"><use href="#i-download"/></svg><span>Download QR sheet</span></button>
        <button class="btn btn--ghost" type="button" data-share data-cursor="link"><svg aria-hidden="true"><use href="#i-share"/></svg><span>Share this page</span></button>
      </div>
    </div>
    <ul class="connect__codes">
      ${profiles
        .map(
          (p) => `
        <li>
          <a class="connect__code" href="${escapeHtml(p.url)}" target="_blank" rel="noopener noreferrer" data-cursor="link">
            ${qrSvg(codes.get(p.id), { label: `${p.platform} QR code linking to ${p.url}` })}
            <span class="connect__code-name"><svg aria-hidden="true"><use href="#i-${p.id}"/></svg>${escapeHtml(p.platform)}</span>
            <span class="connect__code-handle">${escapeHtml(p.handle)}</span>
            <span class="sr-only">(opens in a new tab)</span>
          </a>
        </li>`
        )
        .join('')}
    </ul>`;

  box.querySelector('[data-sheet]').addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    await downloadSheet(profiles, codes);
    flash(btn, 'Saved');
    toast('QR sheet downloaded');
  });

  box.querySelector('[data-share]').addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    const url = /^https?:/.test(location.href) ? location.href.split('#')[0] : config.site?.url || location.href;
    const data = {
      title: document.title,
      text: `${config.person?.displayName || 'Yuneesha Dhungana'} — ${config.content?.introTagline || ''}`.trim(),
      url,
    };
    if (navigator.share) {
      try {
        await navigator.share(data);
        return;
      } catch (err) {
        if (err && err.name === 'AbortError') return;
      }
    }
    const ok = await copyText(url);
    flash(btn, ok ? 'Link copied' : 'Copy failed');
    toast(ok ? 'Page link copied' : 'Copy unavailable on this device');
  });
}

function renderLists(profiles) {
  document.querySelectorAll('[data-social-list]').forEach((list) => {
    list.innerHTML = profiles
      .map(
        (p) => `
      <li><a class="pill" href="${escapeHtml(p.url)}" target="_blank" rel="noopener noreferrer" data-cursor="link">
        <svg aria-hidden="true"><use href="#i-${p.id}"/></svg><span>${escapeHtml(p.platform)}</span>
        <span class="sr-only"> — ${escapeHtml(p.handle)} (opens in a new tab)</span>
      </a></li>`
      )
      .join('');
  });
}
