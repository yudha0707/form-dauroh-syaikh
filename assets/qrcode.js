/* Pure ISO/IEC 18004 QR Code Generator (Byte mode, EC Level M, Versions 1-6) */
(function (global) {
  'use strict';

  // GF(256) tables with primitive polynomial 0x11d
  const EXP = new Uint8Array(512);
  const LOG = new Uint8Array(256);
  (function initGF() {
    let x = 1;
    for (let i = 0; i < 255; i++) {
      EXP[i] = x;
      LOG[x] = i;
      x <<= 1;
      if (x & 0x100) x ^= 0x11d;
    }
    for (let i = 255; i < 512; i++) EXP[i] = EXP[i - 255];
  })();

  function gfMul(a, b) {
    if (a === 0 || b === 0) return 0;
    return EXP[LOG[a] + LOG[b]];
  }

  function rsGenerator(degree) {
    let poly = [1];
    for (let i = 0; i < degree; i++) {
      const next = new Array(poly.length + 1).fill(0);
      const factor = EXP[i];
      for (let j = 0; j < poly.length; j++) {
        next[j] ^= poly[j];
        next[j + 1] ^= gfMul(poly[j], factor);
      }
      poly = next;
    }
    return poly;
  }

  function rsEncode(data, ecLen) {
    const gen = rsGenerator(ecLen);
    const out = new Uint8Array(data.length + ecLen);
    out.set(data, 0);
    for (let i = 0; i < data.length; i++) {
      const coef = out[i];
      if (coef !== 0) {
        for (let j = 1; j < gen.length; j++) {
          out[i + j] ^= gfMul(gen[j], coef);
        }
      }
    }
    return out.slice(data.length);
  }

  // Version specs for EC Level M (00)
  // [version, size, totalDataBytes, ecBytesPerBlock, blocks, alignmentCenters]
  const VERSIONS_M = [
    null,
    [1, 21, 16, 10, 1, []],
    [2, 25, 28, 16, 1, [6, 18]],
    [3, 29, 44, 26, 1, [6, 22]],
    [4, 33, 64, 18, 2, [6, 26]],
    [5, 37, 86, 24, 2, [6, 30]],
    [6, 41, 108, 16, 4, [6, 34]],
  ];

  function encodeUTF8(str) {
    if (typeof TextEncoder !== 'undefined') {
      return Array.from(new TextEncoder().encode(str));
    }
    const bytes = [];
    for (let i = 0; i < str.length; i++) {
      const c = str.charCodeAt(i);
      if (c < 0x80) bytes.push(c);
      else if (c < 0x800) bytes.push(0xc0 | (c >> 6), 0x80 | (c & 0x3f));
      else bytes.push(0xe0 | (c >> 12), 0x80 | ((c >> 6) & 0x3f), 0x80 | (c & 0x3f));
    }
    return bytes;
  }

  function makeBitBuffer() {
    const bits = [];
    return {
      put(val, len) {
        for (let i = len - 1; i >= 0; i--) bits.push((val >>> i) & 1);
      },
      bits,
    };
  }

  function buildCodewords(text) {
    const data = encodeUTF8(text);
    let spec = null;
    for (let v = 1; v < VERSIONS_M.length; v++) {
      // Byte mode header: 4 bits mode + 8 bits len = 12 bits + 4 bits terminator <= 2 bytes overhead
      if (data.length + 2 <= VERSIONS_M[v][2]) {
        spec = VERSIONS_M[v];
        break;
      }
    }
    if (!spec) {
      throw new Error('Teks terlalu panjang untuk QR Code.');
    }

    const [version, size, totalDataBytes, ecPerBlock, numBlocks, align] = spec;
    const bb = makeBitBuffer();
    bb.put(0b0100, 4); // Byte mode
    bb.put(data.length, 8);
    for (let i = 0; i < data.length; i++) bb.put(data[i], 8);

    const maxBits = totalDataBytes * 8;
    const termLen = Math.min(4, maxBits - bb.bits.length);
    bb.put(0, termLen);
    while (bb.bits.length % 8 !== 0) bb.put(0, 1);

    const dataBytes = [];
    for (let i = 0; i < bb.bits.length; i += 8) {
      let b = 0;
      for (let j = 0; j < 8; j++) b = (b << 1) | bb.bits[i + j];
      dataBytes.push(b);
    }

    let padIdx = 0;
    const pads = [0xec, 0x11];
    while (dataBytes.length < totalDataBytes) {
      dataBytes.push(pads[padIdx % 2]);
      padIdx++;
    }

    // Split into blocks (all versions 1..6 level M have equal block sizes)
    const blockDataLen = totalDataBytes / numBlocks;
    const dataBlocks = [];
    const ecBlocks = [];
    for (let b = 0; b < numBlocks; b++) {
      const slice = dataBytes.slice(b * blockDataLen, (b + 1) * blockDataLen);
      dataBlocks.push(slice);
      ecBlocks.push(rsEncode(slice, ecPerBlock));
    }

    const interleaved = [];
    for (let i = 0; i < blockDataLen; i++) {
      for (let b = 0; b < numBlocks; b++) interleaved.push(dataBlocks[b][i]);
    }
    for (let i = 0; i < ecPerBlock; i++) {
      for (let b = 0; b < numBlocks; b++) interleaved.push(ecBlocks[b][i]);
    }

    return { version, size, align, codewords: interleaved };
  }

  function createMatrix(size) {
    const m = new Array(size);
    const isFunc = new Array(size);
    for (let r = 0; r < size; r++) {
      m[r] = new Uint8Array(size);
      isFunc[r] = new Uint8Array(size);
    }
    return { m, isFunc, size };
  }

  function setFunc(grid, r, c, dark) {
    if (r < 0 || r >= grid.size || c < 0 || c >= grid.size) return;
    grid.m[r][c] = dark ? 1 : 0;
    grid.isFunc[r][c] = 1;
  }

  function drawFinder(grid, row, col) {
    for (let dr = -1; dr <= 7; dr++) {
      for (let dc = -1; dc <= 7; dc++) {
        const r = row + dr;
        const c = col + dc;
        if (r < 0 || r >= grid.size || c < 0 || c >= grid.size) continue;
        const inOuter = dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6;
        const onBorder = dr === 0 || dr === 6 || dc === 0 || dc === 6;
        const inCenter = dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4;
        setFunc(grid, r, c, inOuter && (onBorder || inCenter));
      }
    }
  }

  function drawAlignment(grid, row, col) {
    for (let dr = -2; dr <= 2; dr++) {
      for (let dc = -2; dc <= 2; dc++) {
        const dist = Math.max(Math.abs(dr), Math.abs(dc));
        setFunc(grid, row + dr, col + dc, dist !== 1);
      }
    }
  }

  function drawFunctionPatterns(grid, align) {
    const s = grid.size;
    drawFinder(grid, 0, 0);
    drawFinder(grid, 0, s - 7);
    drawFinder(grid, s - 7, 0);

    // Timing patterns
    for (let i = 8; i < s - 8; i++) {
      setFunc(grid, 6, i, i % 2 === 0);
      setFunc(grid, i, 6, i % 2 === 0);
    }

    // Alignment patterns
    for (let i = 0; i < align.length; i++) {
      for (let j = 0; j < align.length; j++) {
        const r = align[i];
        const c = align[j];
        if (grid.isFunc[r][c]) continue;
        drawAlignment(grid, r, c);
      }
    }

    // Reserve format info areas
    for (let i = 0; i < 9; i++) {
      if (i !== 6) {
        setFunc(grid, 8, i, false);
        setFunc(grid, i, 8, false);
      }
    }
    for (let i = s - 8; i < s; i++) {
      setFunc(grid, 8, i, false);
      setFunc(grid, i, 8, false);
    }
    // Dark module
    setFunc(grid, s - 8, 8, true);
  }

  function formatBits(mask) {
    // EC Level M = 00
    const data = (0b00 << 3) | mask;
    let rem = data << 10;
    const poly = 0b10100110111;
    for (let i = 14; i >= 10; i--) {
      if ((rem >>> i) & 1) rem ^= poly << (i - 10);
    }
    return ((data << 10) | rem) ^ 0b101010000010010;
  }

  function drawFormatInfo(grid, mask) {
    const bits = formatBits(mask);
    const s = grid.size;
    const coords1 = [
      [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
      [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
    ];
    for (let i = 0; i < 15; i++) {
      const bit = (bits >>> (14 - i)) & 1;
      grid.m[coords1[i][0]][coords1[i][1]] = bit;
    }
    for (let i = 0; i < 8; i++) {
      const bit = (bits >>> i) & 1;
      grid.m[8][s - 1 - i] = bit;
    }
    for (let i = 0; i < 7; i++) {
      const bit = (bits >>> (14 - i)) & 1;
      grid.m[s - 1 - i][8] = bit;
    }
  }

  function maskFn(mask, r, c) {
    switch (mask) {
      case 0: return (r + c) % 2 === 0;
      case 1: return r % 2 === 0;
      case 2: return c % 3 === 0;
      case 3: return (r + c) % 3 === 0;
      case 4: return (Math.floor(r / 2) + Math.floor(c / 3)) % 2 === 0;
      case 5: return ((r * c) % 2) + ((r * c) % 3) === 0;
      case 6: return (((r * c) % 2) + ((r * c) % 3)) % 2 === 0;
      case 7: return (((r + c) % 2) + ((r * c) % 3)) % 2 === 0;
      default: return false;
    }
  }

  function placeData(grid, codewords, mask) {
    const s = grid.size;
    let bitIdx = 0;
    const totalBits = codewords.length * 8;
    let upward = true;

    for (let right = s - 1; right >= 1; right -= 2) {
      if (right === 6) right = 5;
      for (let vert = 0; vert < s; vert++) {
        const r = upward ? s - 1 - vert : vert;
        for (let j = 0; j < 2; j++) {
          const c = right - j;
          if (grid.isFunc[r][c]) continue;
          let bit = 0;
          if (bitIdx < totalBits) {
            bit = (codewords[bitIdx >>> 3] >>> (7 - (bitIdx & 7))) & 1;
            bitIdx++;
          }
          if (maskFn(mask, r, c)) bit ^= 1;
          grid.m[r][c] = bit;
        }
      }
      upward = !upward;
    }
  }

  function penaltyScore(grid) {
    const s = grid.size;
    const m = grid.m;
    let score = 0;

    // Rule 1: adjacent modules
    for (let r = 0; r < s; r++) {
      let run = 1;
      for (let c = 1; c < s; c++) {
        if (m[r][c] === m[r][c - 1]) {
          run++;
          if (run === 5) score += 3;
          else if (run > 5) score += 1;
        } else {
          run = 1;
        }
      }
    }
    for (let c = 0; c < s; c++) {
      let run = 1;
      for (let r = 1; r < s; r++) {
        if (m[r][c] === m[r - 1][c]) {
          run++;
          if (run === 5) score += 3;
          else if (run > 5) score += 1;
        } else {
          run = 1;
        }
      }
    }

    // Rule 2: 2x2 blocks
    for (let r = 0; r < s - 1; r++) {
      for (let c = 0; c < s - 1; c++) {
        const v = m[r][c];
        if (v === m[r][c + 1] && v === m[r + 1][c] && v === m[r + 1][c + 1]) score += 3;
      }
    }

    // Rule 4: balance
    let dark = 0;
    for (let r = 0; r < s; r++) {
      for (let c = 0; c < s; c++) if (m[r][c]) dark++;
    }
    const pct = Math.abs((dark * 100) / (s * s) - 50);
    score += Math.floor(pct / 5) * 10;

    return score;
  }

  function generateMatrix(text) {
    const { size, align, codewords } = buildCodewords(text);
    let bestGrid = null;
    let bestScore = Infinity;

    for (let mask = 0; mask < 8; mask++) {
      const grid = createMatrix(size);
      drawFunctionPatterns(grid, align);
      placeData(grid, codewords, mask);
      drawFormatInfo(grid, mask);
      const sc = penaltyScore(grid);
      if (sc < bestScore) {
        bestScore = sc;
        bestGrid = grid;
      }
    }
    return bestGrid.m;
  }

  function drawToCanvas(canvas, text, options) {
    const opts = Object.assign({ size: 220, margin: 4, dark: '#144532', light: '#FFFDF8' }, options);
    const matrix = generateMatrix(text);
    const count = matrix.length;
    const total = count + opts.margin * 2;
    const scale = Math.max(2, Math.floor(opts.size / total));
    const px = total * scale;

    canvas.width = px;
    canvas.height = px;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = opts.light;
    ctx.fillRect(0, 0, px, px);
    ctx.fillStyle = opts.dark;

    for (let r = 0; r < count; r++) {
      for (let c = 0; c < count; c++) {
        if (matrix[r][c]) {
          ctx.fillRect((c + opts.margin) * scale, (r + opts.margin) * scale, scale, scale);
        }
      }
    }
    return canvas;
  }

  global.DaurohQR = {
    generateMatrix,
    drawToCanvas,
  };
})(window);
