/**
 * qrcode.js — a compact, dependency-free QR Code (Model 2) encoder.
 *
 * Implements the ISO/IEC 18004 symbol construction end to end:
 *   • numeric, alphanumeric and byte (UTF-8) segment modes
 *   • versions 1–40 and error-correction levels L, M, Q, H
 *   • Reed–Solomon error correction over GF(2^8) (primitive polynomial 0x11D)
 *   • block splitting + interleaving, function patterns, version / format info
 *   • all eight data masks, chosen with the standard penalty rules (N1–N4)
 *
 * Usage:
 *   import { QrCode, ECC } from './qrcode.js';
 *   const qr = QrCode.encodeText('https://example.com', ECC.H);
 *   qr.size;            // modules per side (without quiet zone)
 *   qr.get(x, y);       // true = dark module
 *   qr.toPathData(4);   // compact SVG path for every dark module (4-module quiet zone)
 *
 * No external libraries. Written for this portfolio, MIT licensed.
 */

/* ------------------------------------------------------------------ */
/* Error-correction levels                                             */
/* ------------------------------------------------------------------ */

export const ECC = Object.freeze({
  L: Object.freeze({ name: 'L', ordinal: 0, formatBits: 1 }), // ~7% recovery
  M: Object.freeze({ name: 'M', ordinal: 1, formatBits: 0 }), // ~15%
  Q: Object.freeze({ name: 'Q', ordinal: 2, formatBits: 3 }), // ~25%
  H: Object.freeze({ name: 'H', ordinal: 3, formatBits: 2 }), // ~30%
});

/* Error-correction codewords per block, indexed [ecl][version]. */
const ECC_CODEWORDS_PER_BLOCK = [
  // 0,  1,  2,  3,  4,  5,  6,  7,  8,  9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40
  [-1, 7, 10, 15, 20, 26, 18, 20, 24, 30, 18, 20, 24, 26, 30, 22, 24, 28, 30, 28, 28, 28, 28, 30, 30, 26, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30], // L
  [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28], // M
  [-1, 13, 22, 18, 26, 18, 24, 18, 22, 20, 24, 28, 26, 24, 20, 30, 24, 28, 28, 26, 30, 28, 30, 30, 30, 30, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30], // Q
  [-1, 17, 28, 22, 16, 22, 28, 26, 26, 24, 28, 24, 28, 22, 24, 24, 30, 28, 28, 26, 28, 30, 24, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30], // H
];

/* Number of error-correction blocks, indexed [ecl][version]. */
const NUM_ERROR_CORRECTION_BLOCKS = [
  // 0, 1, 2, 3, 4, 5, 6, 7, 8, 9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25,26,27,28,29,30,31,32,33,34,35,36,37,38,39,40
  [-1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 4, 4, 4, 4, 4, 6, 6, 6, 6, 7, 8, 8, 9, 9, 10, 12, 12, 12, 13, 14, 15, 16, 17, 18, 19, 19, 20, 21, 22, 24, 25], // L
  [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49], // M
  [-1, 1, 1, 2, 2, 4, 4, 6, 6, 8, 8, 8, 10, 12, 16, 12, 17, 16, 18, 21, 20, 23, 23, 25, 27, 29, 34, 34, 35, 38, 40, 43, 45, 48, 51, 53, 56, 59, 62, 65, 68], // Q
  [-1, 1, 1, 2, 4, 4, 4, 5, 6, 8, 8, 11, 11, 16, 16, 18, 16, 19, 21, 25, 25, 25, 34, 30, 32, 35, 37, 40, 42, 45, 48, 51, 54, 57, 60, 63, 66, 70, 74, 77, 81], // H
];

const PENALTY_N1 = 3;
const PENALTY_N2 = 3;
const PENALTY_N3 = 40;
const PENALTY_N4 = 10;

/* ------------------------------------------------------------------ */
/* Segment modes                                                       */
/* ------------------------------------------------------------------ */

const MODE = Object.freeze({
  NUMERIC: { bits: 0x1, cc: [10, 12, 14] },
  ALPHANUMERIC: { bits: 0x2, cc: [9, 11, 13] },
  BYTE: { bits: 0x4, cc: [8, 16, 16] },
});

const ALPHANUMERIC_CHARSET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';

function charCountBits(mode, version) {
  return mode.cc[Math.floor((version + 7) / 17)]; // 1–9 → 0, 10–26 → 1, 27–40 → 2
}

function appendBits(value, length, out) {
  if (length < 0 || length > 31 || value >>> length !== 0) throw new RangeError('Value out of range');
  for (let i = length - 1; i >= 0; i--) out.push((value >>> i) & 1);
}

function utf8Bytes(text) {
  if (typeof TextEncoder !== 'undefined') return Array.from(new TextEncoder().encode(text));
  const s = unescape(encodeURIComponent(text)); // legacy fallback
  return Array.from(s, (c) => c.charCodeAt(0));
}

/** Build the single most compact segment for the given text. */
function makeSegment(text) {
  const bits = [];
  if (/^[0-9]*$/.test(text)) {
    for (let i = 0; i < text.length; ) {
      const n = Math.min(text.length - i, 3);
      appendBits(parseInt(text.substring(i, i + n), 10), n * 3 + 1, bits);
      i += n;
    }
    return { mode: MODE.NUMERIC, numChars: text.length, bits };
  }
  if ([...text].every((c) => ALPHANUMERIC_CHARSET.includes(c))) {
    let i;
    for (i = 0; i + 2 <= text.length; i += 2) {
      const v = ALPHANUMERIC_CHARSET.indexOf(text.charAt(i)) * 45 + ALPHANUMERIC_CHARSET.indexOf(text.charAt(i + 1));
      appendBits(v, 11, bits);
    }
    if (i < text.length) appendBits(ALPHANUMERIC_CHARSET.indexOf(text.charAt(i)), 6, bits);
    return { mode: MODE.ALPHANUMERIC, numChars: text.length, bits };
  }
  const bytes = utf8Bytes(text);
  for (const b of bytes) appendBits(b, 8, bits);
  return { mode: MODE.BYTE, numChars: bytes.length, bits };
}

function segmentTotalBits(seg, version) {
  const ccBits = charCountBits(seg.mode, version);
  if (seg.numChars >= 1 << ccBits) return Infinity;
  return 4 + ccBits + seg.bits.length;
}

/* ------------------------------------------------------------------ */
/* Capacity helpers                                                    */
/* ------------------------------------------------------------------ */

/** Number of modules available for data + ECC (excludes function patterns). */
function getNumRawDataModules(ver) {
  let result = (16 * ver + 128) * ver + 64;
  if (ver >= 2) {
    const numAlign = Math.floor(ver / 7) + 2;
    result -= (25 * numAlign - 10) * numAlign - 55;
    if (ver >= 7) result -= 36;
  }
  return result;
}

function getNumDataCodewords(ver, ecl) {
  return (
    Math.floor(getNumRawDataModules(ver) / 8) -
    ECC_CODEWORDS_PER_BLOCK[ecl.ordinal][ver] * NUM_ERROR_CORRECTION_BLOCKS[ecl.ordinal][ver]
  );
}

/* ------------------------------------------------------------------ */
/* Reed–Solomon over GF(2^8)                                           */
/* ------------------------------------------------------------------ */

function rsMultiply(x, y) {
  let z = 0;
  for (let i = 7; i >= 0; i--) {
    z = (z << 1) ^ ((z >>> 7) * 0x11d);
    z ^= ((y >>> i) & 1) * x;
  }
  return z & 0xff;
}

/** Generator polynomial of the given degree (coefficients, highest power first, leading 1 omitted). */
function rsComputeDivisor(degree) {
  const result = new Array(degree).fill(0);
  result[degree - 1] = 1;
  let root = 1;
  for (let i = 0; i < degree; i++) {
    for (let j = 0; j < result.length; j++) {
      result[j] = rsMultiply(result[j], root);
      if (j + 1 < result.length) result[j] ^= result[j + 1];
    }
    root = rsMultiply(root, 0x02);
  }
  return result;
}

function rsComputeRemainder(data, divisor) {
  const result = divisor.map(() => 0);
  for (const b of data) {
    const factor = b ^ result.shift();
    result.push(0);
    divisor.forEach((coef, i) => {
      result[i] ^= rsMultiply(coef, factor);
    });
  }
  return result;
}

/* ------------------------------------------------------------------ */
/* QR symbol                                                           */
/* ------------------------------------------------------------------ */

export class QrCode {
  /**
   * Encode text into a QR Code.
   * @param {string} text
   * @param {object} ecl  One of ECC.L / ECC.M / ECC.Q / ECC.H
   * @param {object} [opts]
   * @param {number} [opts.minVersion=1]
   * @param {number} [opts.maxVersion=40]
   * @param {number} [opts.mask=-1]     -1 chooses the best mask automatically
   * @param {boolean} [opts.boostEcl=false]  raise the ECC level if it fits in the same version
   */
  static encodeText(text, ecl = ECC.M, { minVersion = 1, maxVersion = 40, mask = -1, boostEcl = false } = {}) {
    if (!(minVersion >= 1 && minVersion <= maxVersion && maxVersion <= 40) || mask < -1 || mask > 7) {
      throw new RangeError('Invalid QR options');
    }
    const seg = makeSegment(String(text));

    let version;
    let dataUsedBits;
    for (version = minVersion; ; version++) {
      const capacityBits = getNumDataCodewords(version, ecl) * 8;
      const usedBits = segmentTotalBits(seg, version);
      if (usedBits <= capacityBits) {
        dataUsedBits = usedBits;
        break;
      }
      if (version >= maxVersion) throw new RangeError('Data too long for a QR Code');
    }

    if (boostEcl) {
      for (const candidate of [ECC.M, ECC.Q, ECC.H]) {
        if (candidate.ordinal > ecl.ordinal && dataUsedBits <= getNumDataCodewords(version, candidate) * 8) {
          ecl = candidate;
        }
      }
    }

    // Assemble the bit stream: mode, character count, data, terminator, padding.
    const bb = [];
    appendBits(seg.mode.bits, 4, bb);
    appendBits(seg.numChars, charCountBits(seg.mode, version), bb);
    for (const bit of seg.bits) bb.push(bit);

    const capacityBits = getNumDataCodewords(version, ecl) * 8;
    appendBits(0, Math.min(4, capacityBits - bb.length), bb);
    appendBits(0, (8 - (bb.length % 8)) % 8, bb);
    for (let pad = 0xec; bb.length < capacityBits; pad ^= 0xec ^ 0x11) appendBits(pad, 8, bb);

    const dataCodewords = new Array(bb.length / 8).fill(0);
    bb.forEach((bit, i) => {
      dataCodewords[i >>> 3] |= bit << (7 - (i & 7));
    });

    return new QrCode(version, ecl, dataCodewords, mask);
  }

  constructor(version, ecl, dataCodewords, msk) {
    this.version = version;
    this.ecl = ecl;
    this.size = version * 4 + 17;
    this.modules = Array.from({ length: this.size }, () => new Array(this.size).fill(false));
    this.isFunction = Array.from({ length: this.size }, () => new Array(this.size).fill(false));

    this._drawFunctionPatterns();
    const allCodewords = this._addEccAndInterleave(dataCodewords);
    this._drawCodewords(allCodewords);

    if (msk === -1) {
      let minPenalty = Infinity;
      for (let i = 0; i < 8; i++) {
        this._applyMask(i);
        this._drawFormatBits(i);
        const penalty = this._getPenaltyScore();
        if (penalty < minPenalty) {
          msk = i;
          minPenalty = penalty;
        }
        this._applyMask(i); // XOR again to undo
      }
    }
    this.mask = msk;
    this._applyMask(msk);
    this._drawFormatBits(msk);
    this.isFunction = null; // no longer needed
  }

  /** @returns {boolean} true for a dark module; false outside the symbol. */
  get(x, y) {
    return x >= 0 && x < this.size && y >= 0 && y < this.size && this.modules[y][x];
  }

  /**
   * Compact SVG path covering every dark module (horizontal runs merged).
   * Coordinates are in modules, offset by `border` (the quiet zone).
   * @param {number} border quiet-zone width in modules (4 per the standard)
   * @param {(x:number, y:number) => boolean} [skip] return true to omit a module
   */
  toPathData(border = 4, skip = null) {
    const parts = [];
    for (let y = 0; y < this.size; y++) {
      let runStart = -1;
      for (let x = 0; x <= this.size; x++) {
        const dark = x < this.size && this.modules[y][x] && !(skip && skip(x, y));
        if (dark && runStart < 0) runStart = x;
        if (!dark && runStart >= 0) {
          parts.push(`M${runStart + border} ${y + border}h${x - runStart}v1h${runStart - x}z`);
          runStart = -1;
        }
      }
    }
    return parts.join('');
  }

  /* ---------------- function patterns ---------------- */

  _drawFunctionPatterns() {
    for (let i = 0; i < this.size; i++) {
      this._setFunctionModule(6, i, i % 2 === 0);
      this._setFunctionModule(i, 6, i % 2 === 0);
    }
    this._drawFinderPattern(3, 3);
    this._drawFinderPattern(this.size - 4, 3);
    this._drawFinderPattern(3, this.size - 4);

    const alignPos = this.getAlignmentPatternPositions();
    const n = alignPos.length;
    for (let i = 0; i < n; i++) {
      for (let j = 0; j < n; j++) {
        const overlapsFinder = (i === 0 && j === 0) || (i === 0 && j === n - 1) || (i === n - 1 && j === 0);
        if (!overlapsFinder) this._drawAlignmentPattern(alignPos[i], alignPos[j]);
      }
    }
    this._drawFormatBits(0); // placeholder, overwritten after masking
    this._drawVersion();
  }

  _drawFormatBits(mask) {
    const data = (this.ecl.formatBits << 3) | mask;
    let rem = data;
    for (let i = 0; i < 10; i++) rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
    const bits = ((data << 10) | rem) ^ 0x5412;

    // First copy, around the top-left finder
    for (let i = 0; i <= 5; i++) this._setFunctionModule(8, i, getBit(bits, i));
    this._setFunctionModule(8, 7, getBit(bits, 6));
    this._setFunctionModule(8, 8, getBit(bits, 7));
    this._setFunctionModule(7, 8, getBit(bits, 8));
    for (let i = 9; i < 15; i++) this._setFunctionModule(14 - i, 8, getBit(bits, i));

    // Second copy, split between the other two finders
    for (let i = 0; i < 8; i++) this._setFunctionModule(this.size - 1 - i, 8, getBit(bits, i));
    for (let i = 8; i < 15; i++) this._setFunctionModule(8, this.size - 15 + i, getBit(bits, i));
    this._setFunctionModule(8, this.size - 8, true); // the dark module
  }

  _drawVersion() {
    if (this.version < 7) return;
    let rem = this.version;
    for (let i = 0; i < 12; i++) rem = (rem << 1) ^ ((rem >>> 11) * 0x1f25);
    const bits = (this.version << 12) | rem;
    for (let i = 0; i < 18; i++) {
      const color = getBit(bits, i);
      const a = this.size - 11 + (i % 3);
      const b = Math.floor(i / 3);
      this._setFunctionModule(a, b, color);
      this._setFunctionModule(b, a, color);
    }
  }

  _drawFinderPattern(x, y) {
    for (let dy = -4; dy <= 4; dy++) {
      for (let dx = -4; dx <= 4; dx++) {
        const dist = Math.max(Math.abs(dx), Math.abs(dy));
        const xx = x + dx;
        const yy = y + dy;
        if (xx >= 0 && xx < this.size && yy >= 0 && yy < this.size) {
          this._setFunctionModule(xx, yy, dist !== 2 && dist !== 4);
        }
      }
    }
  }

  _drawAlignmentPattern(x, y) {
    for (let dy = -2; dy <= 2; dy++) {
      for (let dx = -2; dx <= 2; dx++) {
        this._setFunctionModule(x + dx, y + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
      }
    }
  }

  _setFunctionModule(x, y, isDark) {
    this.modules[y][x] = isDark;
    this.isFunction[y][x] = true;
  }

  /** Ascending centre coordinates of alignment patterns for this version. */
  getAlignmentPatternPositions() {
    if (this.version === 1) return [];
    const numAlign = Math.floor(this.version / 7) + 2;
    const step = Math.floor((this.version * 8 + numAlign * 3 + 5) / (numAlign * 4 - 4)) * 2;
    const result = [6];
    for (let pos = this.size - 7; result.length < numAlign; pos -= step) result.splice(1, 0, pos);
    return result;
  }

  /* ---------------- codewords ---------------- */

  _addEccAndInterleave(data) {
    const ver = this.version;
    const ecl = this.ecl;
    if (data.length !== getNumDataCodewords(ver, ecl)) throw new RangeError('Invalid argument');

    const numBlocks = NUM_ERROR_CORRECTION_BLOCKS[ecl.ordinal][ver];
    const blockEccLen = ECC_CODEWORDS_PER_BLOCK[ecl.ordinal][ver];
    const rawCodewords = Math.floor(getNumRawDataModules(ver) / 8);
    const numShortBlocks = numBlocks - (rawCodewords % numBlocks);
    const shortBlockLen = Math.floor(rawCodewords / numBlocks);

    const blocks = [];
    const rsDiv = rsComputeDivisor(blockEccLen);
    for (let i = 0, k = 0; i < numBlocks; i++) {
      const dat = data.slice(k, k + shortBlockLen - blockEccLen + (i < numShortBlocks ? 0 : 1));
      k += dat.length;
      const ecc = rsComputeRemainder(dat, rsDiv);
      if (i < numShortBlocks) dat.push(0); // placeholder keeps columns aligned
      blocks.push(dat.concat(ecc));
    }

    const result = [];
    for (let i = 0; i < blocks[0].length; i++) {
      blocks.forEach((block, j) => {
        if (i !== shortBlockLen - blockEccLen || j >= numShortBlocks) result.push(block[i]);
      });
    }
    return result;
  }

  _drawCodewords(data) {
    let i = 0;
    for (let right = this.size - 1; right >= 1; right -= 2) {
      if (right === 6) right = 5; // skip the vertical timing column
      for (let vert = 0; vert < this.size; vert++) {
        for (let j = 0; j < 2; j++) {
          const x = right - j;
          const upward = ((right + 1) & 2) === 0;
          const y = upward ? this.size - 1 - vert : vert;
          if (!this.isFunction[y][x] && i < data.length * 8) {
            this.modules[y][x] = getBit(data[i >>> 3], 7 - (i & 7));
            i++;
          }
        }
      }
    }
  }

  _applyMask(mask) {
    for (let y = 0; y < this.size; y++) {
      for (let x = 0; x < this.size; x++) {
        let invert;
        switch (mask) {
          case 0: invert = (x + y) % 2 === 0; break;
          case 1: invert = y % 2 === 0; break;
          case 2: invert = x % 3 === 0; break;
          case 3: invert = (x + y) % 3 === 0; break;
          case 4: invert = (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0; break;
          case 5: invert = ((x * y) % 2) + ((x * y) % 3) === 0; break;
          case 6: invert = (((x * y) % 2) + ((x * y) % 3)) % 2 === 0; break;
          case 7: invert = (((x + y) % 2) + ((x * y) % 3)) % 2 === 0; break;
          default: throw new RangeError('Invalid mask');
        }
        if (!this.isFunction[y][x] && invert) this.modules[y][x] = !this.modules[y][x];
      }
    }
  }

  /* ---------------- penalty scoring ---------------- */

  _getPenaltyScore() {
    let result = 0;
    const size = this.size;
    const m = this.modules;

    // N1 + N3 on rows
    for (let y = 0; y < size; y++) {
      let runColor = false;
      let runX = 0;
      const runHistory = [0, 0, 0, 0, 0, 0, 0];
      for (let x = 0; x < size; x++) {
        if (m[y][x] === runColor) {
          runX++;
          if (runX === 5) result += PENALTY_N1;
          else if (runX > 5) result++;
        } else {
          this._finderPenaltyAddHistory(runX, runHistory);
          if (!runColor) result += this._finderPenaltyCountPatterns(runHistory) * PENALTY_N3;
          runColor = m[y][x];
          runX = 1;
        }
      }
      result += this._finderPenaltyTerminateAndCount(runColor, runX, runHistory) * PENALTY_N3;
    }

    // N1 + N3 on columns
    for (let x = 0; x < size; x++) {
      let runColor = false;
      let runY = 0;
      const runHistory = [0, 0, 0, 0, 0, 0, 0];
      for (let y = 0; y < size; y++) {
        if (m[y][x] === runColor) {
          runY++;
          if (runY === 5) result += PENALTY_N1;
          else if (runY > 5) result++;
        } else {
          this._finderPenaltyAddHistory(runY, runHistory);
          if (!runColor) result += this._finderPenaltyCountPatterns(runHistory) * PENALTY_N3;
          runColor = m[y][x];
          runY = 1;
        }
      }
      result += this._finderPenaltyTerminateAndCount(runColor, runY, runHistory) * PENALTY_N3;
    }

    // N2: 2×2 blocks of one colour
    for (let y = 0; y < size - 1; y++) {
      for (let x = 0; x < size - 1; x++) {
        const c = m[y][x];
        if (c === m[y][x + 1] && c === m[y + 1][x] && c === m[y + 1][x + 1]) result += PENALTY_N2;
      }
    }

    // N4: dark/light balance
    let dark = 0;
    for (const row of m) for (const c of row) if (c) dark++;
    const total = size * size;
    const k = Math.ceil(Math.abs(dark * 20 - total * 10) / total) - 1;
    result += k * PENALTY_N4;
    return result;
  }

  _finderPenaltyCountPatterns(h) {
    const n = h[1];
    const core = n > 0 && h[2] === n && h[3] === n * 3 && h[4] === n && h[5] === n;
    return (core && h[0] >= n * 4 && h[6] >= n ? 1 : 0) + (core && h[6] >= n * 4 && h[0] >= n ? 1 : 0);
  }

  _finderPenaltyTerminateAndCount(currentRunColor, currentRunLength, runHistory) {
    if (currentRunColor) {
      this._finderPenaltyAddHistory(currentRunLength, runHistory);
      currentRunLength = 0;
    }
    currentRunLength += this.size; // light border after the final run
    this._finderPenaltyAddHistory(currentRunLength, runHistory);
    return this._finderPenaltyCountPatterns(runHistory);
  }

  _finderPenaltyAddHistory(currentRunLength, runHistory) {
    if (runHistory[0] === 0) currentRunLength += this.size; // light border before the first run
    runHistory.pop();
    runHistory.unshift(currentRunLength);
  }
}

function getBit(x, i) {
  return ((x >>> i) & 1) !== 0;
}

export default QrCode;
