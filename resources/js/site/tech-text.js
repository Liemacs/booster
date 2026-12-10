/* =============================================================================
 * Tech Text — componenta ReactBits, fără React
 * https://www.reactbits.dev/c/text-animations/tech-text
 *
 * Desenul (litera plină sau cu contur punctat), cadrul de selecție cu colțuri,
 * eticheta cu dimensiunile, punctele care sclipesc în jurul cadrului, lupa care
 * mătură singură cuvântul, tragerea literelor cu arc și „lovitura" la clic sunt
 * cele din sursa ReactBits (src/content/TextAnimations/TechText).
 *
 * O adăugire: opțiunea `inline`. Fără ea, textul se potrivește și se
 * centrează în container, ca în original. Cu ea, containerul este chiar
 * cuvântul din pagină: literele se desenează exact peste textul real, cu
 * fontul, mărimea și linia de bază ale acestuia, iar canvasul iese din cuvânt
 * cu `inline.pad` px în fiecare parte, cât să încapă cadrul și etichetele.
 * Cât timp o literă e trasă sau sare, desenul se mută pe un strat fix peste
 * tot ecranul (`.tech-text-layer`), ca litera să poată ajunge oriunde.
 * Textul real rămâne pentru cititoare și devine transparent abia după primul
 * cadru desenat (clasa `tech-text--ready`).
 *
 * A doua adăugire: `swaps` — { indexul literei: { src, label } }. Cât timp
 * cursorul stă pe o astfel de literă, ea se stinge și în locul ei sare
 * imaginea dată (aici, logo-ul unei rețele), iar eticheta cadrului arată
 * `label`. Mătura automată nu le schimbă.
 *
 * O abatere: etichetele au spațiile (și cifrele, puțin) mai strânse.
 * ========================================================================== */

const LABEL_FONT = '10px ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
// În monospace un spațiu e lat cât o cifră și eticheta „e  38 × 40” iese prea
// aerisită: strângem spațiile, iar cifrele doar puțin, cât să nu se atingă.
const LABEL_LETTER_SPACING = '-0.4px';
const LABEL_WORD_SPACING = '-3px';
const FALLOFF_STEPS = 8;
const SPRING = 320;
const INHERIT = /^(currentcolor|inherit)$/i;
const INTRO_DELAY = 0.15;
const KICK_DECAY = 0.62;

const approach = (current, target, dt, seconds) => current + (target - current) * (1 - Math.exp(-dt / seconds));

const clamp01 = value => Math.min(1, Math.max(0, Number(value) || 0));

const smoothstep = (edge0, edge1, value) => {
  const t = clamp01((value - edge0) / (edge1 - edge0));
  return t * t * (3 - 2 * t);
};

const noise = (...values) => {
  let h = 2166136261;
  for (const value of values) {
    h = Math.imul(h ^ (value | 0), 16777619);
    h ^= h >>> 13;
    h = Math.imul(h, 0x5bd1e995);
    h ^= h >>> 15;
  }
  return (h >>> 0) / 4294967296;
};

const signed = value => (value > 0 ? `+${value}` : value < 0 ? `−${-value}` : '0');

const setLabelFont = target => {
  target.font = LABEL_FONT;
  if ('letterSpacing' in target) target.letterSpacing = LABEL_LETTER_SPACING;
  if ('wordSpacing' in target) target.wordSpacing = LABEL_WORD_SPACING;
};

const DEFAULTS = {
  text: 'React Bits',
  fontFamily: '',
  fontWeight: 600,
  fontSize: 150,
  letterSpacing: -0.05,
  color: 'currentColor',
  accentColor: 'currentColor',
  align: 'center',
  reach: 200,
  softness: 0.7,
  dashLength: 4,
  dashGap: 2,
  strokeWidth: 1.5,
  lineStyle: 'dashed',
  reveal: 'letter',
  specks: 15,
  selection: true,
  labels: true,
  draggable: true,
  bounce: 0.4,
  sweep: true,
  speed: 1,
  clickKick: true,
  intro: 'none',
  introDuration: 2,
  guides: false,
  inline: null,
  swaps: null
};

/**
 * Pornește Tech Text în `container`.
 * @returns {{ update: (props: object) => void, destroy: () => void } | null}
 */
export function createTechText(container, options = {}) {
  let props = { ...options };
  let settings = { ...DEFAULTS, ...props };

  const home = document.createElement('canvas');
  home.className = 'tech-text-canvas';
  home.setAttribute('aria-hidden', 'true');
  const homeCtx = home.getContext('2d');
  const scratch = document.createElement('canvas');
  const scratchCtx = scratch.getContext('2d');
  if (!container || !homeCtx || !scratchCtx) return null;
  // Modul și marginea canvasului se aleg o dată, la pornire.
  const inline = Boolean(settings.inline);
  const pad = inline ? settings.inline.pad ?? 40 : 0;
  // Un inline-block gol stă cu marginea de jos pe linia de bază a textului:
  // de la el citim unde vin literele, fără să ghicim din metricile fontului.
  const marker = inline ? document.createElement('span') : null;
  container.classList.add('tech-text');
  if (inline) {
    container.classList.add('tech-text--inline');
    container.style.setProperty('--tech-text-pad', `${pad}px`);
    marker.setAttribute('aria-hidden', 'true');
    marker.style.cssText = 'display:inline-block;width:0;height:0;vertical-align:baseline';
    container.append(marker);
  } else {
    container.setAttribute('role', 'img');
    container.setAttribute('aria-label', settings.text);
  }
  container.append(home);

  // Suprafața pe care desenăm: canvasul din cuvânt sau, în modul `inline`, cât
  // timp literele sunt trase ori sar, un strat fix peste tot ecranul (lift).
  // Literele au coordonatele lor față de cuvânt; (tx, ty) e locul cuvântului
  // pe suprafață, în pixeli de ecran.
  let canvas = home;
  let ctx = homeCtx;
  let layer = null;
  let layerCtx = null;
  let lifted = false;
  let surfaceWidth = 1;
  let ox = 0;
  let tx = 0;
  let ty = 0;

  const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
  let width = 1;
  let height = 1;
  let dpr = 1;
  let raf = 0;
  let last = performance.now();
  let visible = false;
  let alive = true;
  let layoutKey = '';
  let requestedFont = '';
  let word = null;
  let glyphs = [];
  let presence = 0;
  let clock = 0;
  let pulse = 0;
  let placed = false;
  let dragging = -1;
  let cursor = '';
  let introClock = 0;
  let introKind = '';
  let introducing = false;
  let fontsReady = !document.fonts;
  let guideAlpha = 0;
  let drawn = false;
  const kicks = [];
  const press = { x: 0, y: 0, time: 0, index: -1 };
  const pointer = { x: 0, y: 0, inside: false };
  const grab = { x: 0, y: 0 };
  const lens = { x: 0, y: 0 };
  const frame = { x1: 0, y1: 0, x2: 0, y2: 0, alpha: 0, index: -1 };

  // În modul `inline`, fontul vine de la cuvântul din pagină.
  const resolved = s => {
    if (!inline) return s;
    const cs = getComputedStyle(container);
    const size = parseFloat(cs.fontSize) || s.fontSize;
    return {
      ...s,
      fontFamily: s.fontFamily || cs.fontFamily,
      fontWeight: cs.fontWeight || s.fontWeight,
      fontSize: size,
      letterSpacing: (parseFloat(cs.letterSpacing) || 0) / size
    };
  };

  // Logo-urile din `swaps`, încărcate o dată; când sosesc, literele își refac
  // imaginile.
  const logos = new Map();
  const logoFor = src => {
    if (!logos.has(src)) {
      const image = new Image();
      image.decoding = 'async';
      image.onload = () => {
        layoutKey = '';
        wake();
      };
      image.src = src;
      logos.set(src, image);
    }
    const image = logos.get(src);
    return image.complete && image.naturalWidth ? image : null;
  };

  // Logo-ul are 66 % din mărimea fontului, stă pe linia de bază și e centrat
  // pe literă.
  const swapArt = (glyph, view, image) => {
    const size = Math.round(view.size * 0.66);
    const cx = (glyph.box.x1 + glyph.box.x2) / 2;
    const art = document.createElement('canvas');
    art.width = Math.max(1, Math.round(size * dpr));
    art.height = art.width;
    const c = art.getContext('2d');
    if (c) {
      const ratio = image.naturalWidth / image.naturalHeight || 1;
      const w = ratio >= 1 ? art.width : art.width * ratio;
      const h = ratio >= 1 ? art.height / ratio : art.height;
      c.drawImage(image, (art.width - w) / 2, (art.height - h) / 2, w, h);
    }
    return { image: art, size, box: { x1: cx - size / 2, y1: view.baseline - size, x2: cx + size / 2, y2: view.baseline } };
  };

  const baselineOffset = () =>
    marker.getBoundingClientRect().top - container.getBoundingClientRect().top - container.clientTop;

  const refreshFonts = () => {
    layoutKey = '';
    wake();
  };

  const fontsLoaded = () => {
    fontsReady = true;
    refreshFonts();
  };

  const family = s => s.fontFamily || getComputedStyle(container).fontFamily || 'sans-serif';
  const fontFor = (s, size) => `${s.fontWeight} ${size}px ${family(s)}`;

  const palette = s => {
    const current = getComputedStyle(container).color || '#000000';
    const pick = value => (!value || INHERIT.test(String(value).trim()) ? current : value);
    return { ink: pick(s.color), accent: pick(s.accentColor) };
  };

  const setFont = (target, s, size) => {
    target.font = fontFor(s, size);
    if ('letterSpacing' in target) target.letterSpacing = `${s.letterSpacing * size}px`;
    target.textAlign = 'left';
    target.textBaseline = 'alphabetic';
  };

  const sprite = (s, view, glyph, stroke, ink) => {
    const spritePad = Math.ceil(s.strokeWidth * 2 + 4);
    const left = glyph.box.x1 - spritePad;
    const top = glyph.box.y1 - spritePad;
    const w = glyph.box.x2 - glyph.box.x1 + spritePad * 2;
    const h = glyph.box.y2 - glyph.box.y1 + spritePad * 2;
    const image = document.createElement('canvas');
    image.width = Math.max(1, Math.ceil(w * dpr));
    image.height = Math.max(1, Math.ceil(h * dpr));
    const c = image.getContext('2d');
    if (!c) return { image, left, top };
    c.setTransform(dpr, 0, 0, dpr, -left * dpr, -top * dpr);
    setFont(c, s, view.size);
    if (stroke) {
      c.lineJoin = 'round';
      c.lineWidth = s.strokeWidth * 2;
      c.lineCap = 'butt';
      c.strokeStyle = ink;
      if (s.lineStyle !== 'solid') c.setLineDash([Math.max(1, s.dashLength), Math.max(1, s.dashGap)]);
      c.strokeText(glyph.char, glyph.x, view.baseline);
      c.setLineDash([]);
      c.globalCompositeOperation = 'destination-out';
      c.fillStyle = '#000000';
      c.fillText(glyph.char, glyph.x, view.baseline);
      c.globalCompositeOperation = 'source-over';
    } else {
      c.fillStyle = ink;
      c.fillText(glyph.char, glyph.x, view.baseline);
    }
    return { image, left, top };
  };

  const ensureLayout = (s, ink) => {
    const key = [
      s.text,
      family(s),
      s.fontWeight,
      s.fontSize,
      s.letterSpacing,
      s.align,
      ink,
      s.dashLength,
      s.dashGap,
      s.strokeWidth,
      s.lineStyle,
      width,
      height,
      dpr
    ].join('|');
    if (key === layoutKey && word) return word;
    layoutKey = key;
    const wanted = fontFor(s, 64);
    if (document.fonts && wanted !== requestedFont) {
      requestedFont = wanted;
      document.fonts.load(wanted, s.text).then(refreshFonts, refreshFonts);
    }

    const probe = scratchCtx;
    let size;
    let x;
    let baseline;
    let m;
    if (inline) {
      // Literele stau unde stă textul real: de la marginea cuvântului, pe
      // linia lui de bază, la mărimea lui.
      size = s.fontSize;
      setFont(probe, s, size);
      m = probe.measureText(s.text);
      x = 0;
      baseline = baselineOffset();
    } else {
      setFont(probe, s, s.fontSize);
      m = probe.measureText(s.text);
      const fit = Math.min(
        1,
        (width * 0.9) / Math.max(m.actualBoundingBoxLeft + m.actualBoundingBoxRight, 1),
        (height * 0.66) / Math.max(m.actualBoundingBoxAscent + m.actualBoundingBoxDescent, 1)
      );
      size = s.fontSize * fit;
      setFont(probe, s, size);
      m = probe.measureText(s.text);
      const inkWidth = m.actualBoundingBoxLeft + m.actualBoundingBoxRight;
      const inkHeight = m.actualBoundingBoxAscent + m.actualBoundingBoxDescent;
      const margin = width * 0.05;
      const start =
        s.align === 'left' ? margin : s.align === 'right' ? width - margin - inkWidth : (width - inkWidth) / 2;
      x = start + m.actualBoundingBoxLeft;
      baseline = (height - inkHeight) / 2 + m.actualBoundingBoxAscent;
    }
    const xHeight = baseline - probe.measureText('x').actualBoundingBoxAscent;
    const capHeight = baseline - probe.measureText('H').actualBoundingBoxAscent;
    const ascender = baseline - probe.measureText('d').actualBoundingBoxAscent;
    const descender = baseline + probe.measureText('p').actualBoundingBoxDescent;
    const top = baseline - m.actualBoundingBoxAscent;
    const bottom = baseline + m.actualBoundingBoxDescent;
    const inkTop = Math.min(top, capHeight) - 2;
    const inkBottom = Math.max(bottom, baseline) + 2;
    const next = {
      size,
      baseline,
      left: x - m.actualBoundingBoxLeft,
      right: x + m.actualBoundingBoxRight,
      top,
      bottom,
      lines: [
        { y: baseline, label: 'baseline' },
        { y: xHeight, label: 'x-height' },
        { y: capHeight, label: 'cap height' },
        ...(capHeight - ascender > Math.max(11, size * 0.06) ? [{ y: ascender, label: 'ascender' }] : []),
        { y: descender, label: 'descender' }
      ],
      bands: [
        { y0: xHeight, y1: baseline, up: true, order: 0 },
        { y0: capHeight, y1: xHeight, up: true, order: 1 },
        { y0: inkTop, y1: capHeight, up: true, order: 2 },
        { y0: baseline, y1: inkBottom, up: false, order: 1 }
      ].filter(band => band.y1 - band.y0 > 0.5)
    };
    word = next;

    const chars = Array.from(s.text);
    const previous = glyphs;
    glyphs = [];
    let prefix = '';
    chars.forEach((char, i) => {
      prefix += char;
      const own = probe.measureText(char);
      const gx = x + probe.measureText(prefix).width - own.width;
      if (!char.trim()) return;
      const base = {
        char,
        x: gx,
        box: {
          x1: gx - own.actualBoundingBoxLeft,
          y1: baseline - own.actualBoundingBoxAscent,
          x2: gx + own.actualBoundingBoxRight,
          y2: baseline + own.actualBoundingBoxDescent
        }
      };
      const kept = previous[glyphs.length];
      const swap = s.swaps?.[i];
      const logo = swap?.src ? logoFor(swap.src) : null;
      glyphs.push({
        ...base,
        offset: kept?.char === char ? kept.offset : { x: 0, y: 0 },
        velocity: { x: 0, y: 0 },
        outline: 0,
        swap: logo ? { label: swap.label || char, ...swapArt(base, next, logo) } : null,
        swapT: kept?.char === char ? kept.swapT ?? 0 : 0,
        shown: 1,
        cells: null,
        assembled: 0,
        index: i,
        fill: sprite(s, next, base, false, ink),
        dashes: sprite(s, next, base, true, ink)
      });
    });
    dragging = -1;
    frame.index = -1;
    return next;
  };

  const glyphAt = (x, y) => {
    if (!word || y < word.top - 24 || y > word.bottom + 24) return -1;
    let best = -1;
    let bestDistance = Infinity;
    glyphs.forEach((glyph, i) => {
      const box = glyph.swap && glyph.swapT > 0.5 ? glyph.swap.box : glyph.box;
      const x1 = box.x1 + glyph.offset.x;
      const x2 = box.x2 + glyph.offset.x;
      const d = x < x1 ? x1 - x : x > x2 ? x - x2 : 0;
      if (d < bestDistance) {
        bestDistance = d;
        best = i;
      }
    });
    return bestDistance < 28 ? best : -1;
  };

  const falloff = (target, cx, cy, radius, strength, softness) => {
    const inner = Math.min(1, Math.max(0, 1 - softness));
    const gradient = target.createRadialGradient(cx, cy, 0, cx, cy, radius);
    gradient.addColorStop(0, `rgba(0, 0, 0, ${strength})`);
    if (inner > 0.995) {
      gradient.addColorStop(0.995, `rgba(0, 0, 0, ${strength})`);
      gradient.addColorStop(1, 'rgba(0, 0, 0, 0)');
      return gradient;
    }
    for (let i = 0; i <= FALLOFF_STEPS; i++) {
      const t = i / FALLOFF_STEPS;
      const eased = t * t * (3 - 2 * t);
      gradient.addColorStop(inner + (1 - inner) * t, `rgba(0, 0, 0, ${strength * (1 - eased)})`);
    }
    return gradient;
  };

  const blit = (target, art, dx, dy, originX, originY) => {
    target.drawImage(
      art.image,
      Math.round((art.left + dx) * dpr - originX),
      Math.round((art.top + dy) * dpr - originY)
    );
  };

  const drawReveal = s => {
    const radius = s.reach * dpr;
    const cx = lens.x * dpr;
    const cy = lens.y * dpr;
    ctx.globalCompositeOperation = 'destination-out';
    ctx.fillStyle = falloff(ctx, cx, cy, radius, presence, s.softness);
    ctx.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
    ctx.globalCompositeOperation = 'source-over';

    const x0 = Math.max(-tx, Math.floor(cx - radius));
    const y0 = Math.max(-ty, Math.floor(cy - radius));
    const x1 = Math.min(canvas.width - tx, Math.ceil(cx + radius));
    const y1 = Math.min(canvas.height - ty, Math.ceil(cy + radius));
    if (x1 <= x0 || y1 <= y0) return;
    const w = x1 - x0;
    const h = y1 - y0;
    if (scratch.width < w || scratch.height < h) {
      scratch.width = Math.max(scratch.width, w);
      scratch.height = Math.max(scratch.height, h);
    }
    scratchCtx.setTransform(1, 0, 0, 1, 0, 0);
    scratchCtx.globalCompositeOperation = 'source-over';
    scratchCtx.clearRect(0, 0, w, h);
    for (const glyph of glyphs) blit(scratchCtx, glyph.dashes, glyph.offset.x, glyph.offset.y, x0, y0);
    scratchCtx.globalCompositeOperation = 'destination-in';
    scratchCtx.fillStyle = falloff(scratchCtx, cx - x0, cy - y0, radius, 1, s.softness);
    scratchCtx.fillRect(0, 0, w, h);
    scratchCtx.globalCompositeOperation = 'source-over';
    ctx.globalAlpha = presence;
    ctx.drawImage(scratch, 0, 0, w, h, x0, y0, w, h);
    ctx.globalAlpha = 1;
  };

  const crisp = value => (Math.round(value * dpr) + 0.5) / dpr;

  const perimeterPoint = (distance, w, h) => {
    let d = ((distance % (2 * (w + h))) + 2 * (w + h)) % (2 * (w + h));
    if (d < w) return [frame.x1 + d, frame.y1, 0, -1];
    d -= w;
    if (d < h) return [frame.x2, frame.y1 + d, 1, 0];
    d -= h;
    if (d < w) return [frame.x2 - d, frame.y2, 0, 1];
    d -= w;
    return [frame.x1, frame.y2 - d, -1, 0];
  };

  const drawSpecks = (s, a, accent) => {
    const w = frame.x2 - frame.x1;
    const h = frame.y2 - frame.y1;
    if (w < 2 || h < 2) return;
    const perimeter = 2 * (w + h);
    const seed = frame.index + 1;
    const grid = 3;
    ctx.fillStyle = accent;
    ctx.strokeStyle = accent;

    for (let k = 0; k < s.specks; k++) {
      const period = 0.5 + noise(seed, k, 11) * 1.2;
      const t = pulse / period + noise(seed, k, 17);
      const cycle = Math.floor(t);
      const life = t - cycle;
      if (life > 0.7) continue;
      const [px, py, nx, ny] = perimeterPoint(noise(seed, k, cycle) * perimeter, w, h);
      const pick = noise(seed, k, cycle, 2);
      const size = pick < 0.46 ? 2 : pick < 0.7 ? 3 : pick < 0.84 ? 5 : pick < 0.94 ? 8 : 11;
      const large = size >= 8;
      const out = (large ? 9 : 4) + Math.floor(noise(seed, k, cycle, 1) * 5) * grid;
      const x = frame.x1 + Math.round((px + nx * out - frame.x1) / grid) * grid;
      const y = frame.y1 + Math.round((py + ny * out - frame.y1) / grid) * grid;
      const tone = noise(seed, k, cycle, 3);
      const blink = life < 0.06 || (life > 0.32 && life < 0.36) ? 0.35 : 1;
      const alpha = a * (large ? 0.3 + 0.4 * tone : 0.3 + 0.6 * tone) * blink;
      const left = Math.round(x - size / 2);
      const top = Math.round(y - size / 2);
      ctx.globalAlpha = alpha;
      if (tone < 0.26 || (large && tone < 0.78)) {
        ctx.strokeRect(left + 0.5, top + 0.5, size, size);
        if (large && tone > 0.5) ctx.fillRect(Math.round(x) - 1, Math.round(y) - 1, 2, 2);
      } else {
        ctx.fillRect(left, top, size, size);
      }
    }

    for (let j = 0; j < 2; j++) {
      const head = (pulse * 0.42 * s.speed + j * 0.5) * perimeter;
      for (let i = 0; i < 4; i++) {
        const [x, y] = perimeterPoint(head - i * 6, w, h);
        const size = i === 0 ? 3 : 2;
        ctx.globalAlpha = a * [0.95, 0.55, 0.32, 0.16][i];
        ctx.fillRect(Math.round(x - size / 2), Math.round(y - size / 2), size, size);
      }
    }
    ctx.globalAlpha = 1;
  };

  const drawFrame = (s, accent) => {
    const glyph = glyphs[frame.index];
    if (!glyph || frame.alpha < 0.01) return;
    const a = frame.alpha;
    const x1 = crisp(frame.x1);
    const y1 = crisp(frame.y1);
    const x2 = crisp(frame.x2);
    const y2 = crisp(frame.y2);
    ctx.setTransform(dpr, 0, 0, dpr, tx, ty);
    ctx.fillStyle = accent;
    ctx.strokeStyle = accent;
    ctx.lineWidth = 1;

    const moved = Math.hypot(glyph.offset.x, glyph.offset.y);
    if (moved > 1) {
      const hx = (glyph.box.x1 + glyph.box.x2) / 2;
      const hy = (glyph.box.y1 + glyph.box.y2) / 2;
      ctx.beginPath();
      ctx.moveTo(hx, hy);
      ctx.lineTo(hx + glyph.offset.x, hy + glyph.offset.y);
      ctx.setLineDash([3, 4]);
      ctx.globalAlpha = 0.45 * a;
      ctx.stroke();
      ctx.setLineDash([]);
      ctx.beginPath();
      ctx.rect(Math.round(hx) - 2, Math.round(hy) - 2, 4, 4);
      ctx.globalAlpha = 0.7 * a;
      ctx.fill();
    }

    ctx.beginPath();
    ctx.rect(x1, y1, x2 - x1, y2 - y1);
    ctx.globalAlpha = 0.5 * a;
    ctx.stroke();

    ctx.beginPath();
    for (const [cx, cy] of [
      [x1, y1],
      [x2, y1],
      [x2, y2],
      [x1, y2]
    ]) {
      ctx.rect(Math.round(cx) - 2, Math.round(cy) - 2, 5, 5);
    }
    ctx.globalAlpha = 0.95 * a;
    ctx.fill();
    ctx.globalAlpha = 1;

    if (s.specks > 0) drawSpecks(s, a, accent);

    if (!s.labels) return;
    setLabelFont(ctx);
    ctx.textAlign = 'left';
    ctx.textBaseline = 'bottom';
    ctx.fillStyle = accent;
    ctx.globalAlpha = 0.62 * a;
    const label =
      moved > 1
        ? `${signed(Math.round(glyph.offset.x))}, ${signed(Math.round(-glyph.offset.y))}`
        : glyph.swap && glyph.swapT > 0.5
          ? `${glyph.swap.label}  ${glyph.swap.size} × ${glyph.swap.size}`
          : `${glyph.char}  ${Math.round(glyph.box.x2 - glyph.box.x1)} × ${Math.round(glyph.box.y2 - glyph.box.y1)}`;
    ctx.fillText(label, Math.round(frame.x1), Math.round(frame.y1) - 7);
    ctx.globalAlpha = 1;
  };

  const drawLines = (s, view, accent, alpha, growth) => {
    const linePad = Math.max(12, view.size * 0.12);
    const x1 = Math.round(view.left - linePad);
    const x2 = Math.round(view.right + linePad);
    const room = surfaceWidth - ox - x2 > x1 + ox;
    ctx.setTransform(dpr, 0, 0, dpr, tx, ty);
    ctx.strokeStyle = accent;
    ctx.fillStyle = accent;
    ctx.lineWidth = 1;
    setLabelFont(ctx);
    ctx.textBaseline = 'middle';
    ctx.textAlign = room ? 'left' : 'right';
    view.lines.forEach((line, k) => {
      const grow = growth(k);
      if (grow <= 0.001) return;
      const y = crisp(line.y);
      const end = x1 + (x2 - x1) * grow;
      ctx.globalAlpha = alpha * 0.4;
      ctx.beginPath();
      ctx.moveTo(x1, y);
      ctx.lineTo(end, y);
      ctx.stroke();
      ctx.globalAlpha = alpha * 0.9;
      ctx.fillRect(x1 - 1, Math.round(line.y) - 1, 3, 3);
      ctx.fillRect(Math.round(end) - 1, Math.round(line.y) - 1, 3, 3);
      if (s.labels) {
        ctx.globalAlpha = alpha * 0.62 * smoothstep(0.7, 1, grow);
        ctx.fillText(line.label, room ? x2 + 8 : x1 - 8, Math.round(line.y));
      }
    });
    ctx.textAlign = 'left';
    ctx.setTransform(1, 0, 0, 1, tx, ty);
    ctx.globalAlpha = 1;
  };

  const ensureCells = (glyph, view) => {
    if (glyph.cells) return glyph.cells;
    const art = glyph.fill;
    const size = Math.max(3, Math.round(view.size / 26));
    const w = art.image.width;
    const h = art.image.height;
    const source = art.image.getContext('2d');
    const cells = [];
    glyph.cells = cells;
    glyph.assembled = 0;
    if (!source || w < 2 || h < 2) return cells;
    const data = source.getImageData(0, 0, w, h).data;
    const gx = Math.floor(art.left / size) * size;
    const gy = Math.floor(art.top / size) * size;
    const cols = Math.ceil((art.left + w / dpr - gx) / size) + 1;
    const rows = Math.ceil((art.top + h / dpr - gy) / size) + 1;
    const hit = new Uint8Array(cols * rows);
    for (let py = 0; py < h; py++) {
      for (let px = 0; px < w; px++) {
        if (data[(py * w + px) * 4 + 3] < 24) continue;
        const cx = Math.floor((art.left + px / dpr - gx) / size);
        const cy = Math.floor((art.top + py / dpr - gy) / size);
        hit[cy * cols + cx] = 1;
      }
    }
    const center = (glyph.box.x1 + glyph.box.x2) / 2;
    const along = clamp01((center - view.left) / Math.max(1, view.right - view.left));
    for (let k = 0; k < hit.length; k++) {
      if (!hit[k]) continue;
      const angle = noise(glyph.index, k, 1) * Math.PI * 2;
      const distance = view.size * (0.25 + 0.6 * noise(glyph.index, k, 2));
      const start = 0.03 + 0.36 * along + 0.12 * noise(glyph.index, k, 3);
      const land = start + 0.3 + 0.14 * noise(glyph.index, k, 4);
      cells.push({
        x: gx + (k % cols) * size,
        y: gy + Math.floor(k / cols) * size,
        size,
        dx: Math.cos(angle) * distance,
        dy: Math.sin(angle) * distance * 0.7,
        start,
        land
      });
      glyph.assembled = Math.max(glyph.assembled, land);
    }
    return cells;
  };

  const cellRect = (x, y, size) => {
    const left = Math.round(x * dpr);
    const top = Math.round(y * dpr);
    return [left, top, Math.round((x + size) * dpr) - left, Math.round((y + size) * dpr) - top];
  };

  const drawAssembling = (glyph, progress, accent) => {
    const cells = glyph.cells || [];
    ctx.save();
    ctx.beginPath();
    let landed = 0;
    for (const cell of cells) {
      if (progress < cell.land) continue;
      const [x, y, w, h] = cellRect(cell.x, cell.y, cell.size);
      ctx.rect(x, y, w, h);
      landed++;
    }
    if (landed) {
      ctx.clip();
      blit(ctx, glyph.fill, 0, 0, 0, 0);
    }
    ctx.restore();
    ctx.fillStyle = accent;
    for (const cell of cells) {
      if (progress < cell.start || progress >= cell.land) continue;
      const u = (progress - cell.start) / (cell.land - cell.start);
      const eased = 1 - Math.pow(1 - u, 4);
      const size = cell.size * (0.4 + 0.6 * eased);
      const x = cell.x + (cell.size - size) / 2 + cell.dx * (1 - eased);
      const y = cell.y + (cell.size - size) / 2 + cell.dy * (1 - eased);
      const [left, top, w, h] = cellRect(x, y, size);
      ctx.globalAlpha = Math.min(1, u * 4) * (0.55 + 0.45 * eased);
      ctx.fillRect(left, top, Math.max(1, w), Math.max(1, h));
    }
    ctx.globalAlpha = 1;
  };

  const drawFilling = (glyph, lead, progress, view) => {
    const art = glyph.fill;
    const left = Math.floor(art.left * dpr);
    const top = Math.floor(art.top * dpr);
    const w = art.image.width + 2;
    const h = art.image.height + 2;
    const fill = clamp01((progress - 0.24 - 0.28 * lead) / 0.48);
    const rects = [];
    for (const band of view.bands) {
      const amount = smoothstep(0.3 * band.order, 0.3 * band.order + 0.4, fill);
      if (amount <= 0) continue;
      const span = (band.y1 - band.y0) * amount;
      const y0 = Math.round((band.up ? band.y1 - span : band.y0) * dpr);
      const y1 = Math.round((band.up ? band.y1 : band.y0 + span) * dpr);
      if (y1 > y0) rects.push([y0, y1 - y0]);
    }
    const outline = smoothstep(0.08 + 0.2 * lead, 0.22 + 0.2 * lead, progress);
    if (outline > 0.001) {
      ctx.save();
      ctx.beginPath();
      ctx.rect(left - 2, top - 2, w + 2, h + 2);
      for (const [y, span] of rects) ctx.rect(left - 2, y, w + 2, span);
      ctx.clip('evenodd');
      ctx.globalAlpha = outline;
      blit(ctx, glyph.dashes, 0, 0, 0, 0);
      ctx.restore();
    }
    if (rects.length) {
      ctx.save();
      ctx.beginPath();
      for (const [y, span] of rects) ctx.rect(left - 2, y, w + 2, span);
      ctx.clip();
      blit(ctx, glyph.fill, 0, 0, 0, 0);
      ctx.restore();
    }
    ctx.globalAlpha = 1;
  };

  // Literele trase sau lovite pot ajunge oriunde pe ecran, așa că, cât se
  // mișcă, desenăm pe un strat fix peste pagină. Acasă, desenul revine în
  // canvasul din cuvânt, care se derulează odată cu textul.
  const sizeLayer = () => {
    surfaceWidth = Math.max(1, layer.clientWidth);
    layer.width = Math.round(surfaceWidth * dpr);
    layer.height = Math.round(Math.max(1, layer.clientHeight) * dpr);
  };

  const lift = () => {
    if (!inline || lifted) return;
    if (!layer) {
      layer = document.createElement('canvas');
      layer.className = 'tech-text-layer';
      layer.setAttribute('aria-hidden', 'true');
      layerCtx = layer.getContext('2d');
    }
    if (!layerCtx) return;
    document.body.append(layer);
    sizeLayer();
    homeCtx.setTransform(1, 0, 0, 1, 0, 0);
    homeCtx.clearRect(0, 0, home.width, home.height);
    canvas = layer;
    ctx = layerCtx;
    lifted = true;
  };

  const land = () => {
    lifted = false;
    layer.width = 1;
    layer.height = 1;
    layer.remove();
    canvas = home;
    ctx = homeCtx;
    surfaceWidth = width;
  };

  // Unde stă cuvântul pe suprafață: în canvasul lui, la `pad`; pe strat, unde
  // îl arată ecranul acum.
  const place = () => {
    let oy = pad;
    ox = pad;
    if (lifted) {
      const rect = container.getBoundingClientRect();
      ox = rect.left + container.clientLeft;
      oy = rect.top + container.clientTop;
    }
    tx = Math.round(ox * dpr);
    ty = Math.round(oy * dpr);
  };

  // Logo-ul sare din literă: crește de la 40 %, trece puțin peste mărime și se
  // așază, cu baza pe linia de bază.
  const drawSwap = (glyph, t) => {
    const art = glyph.swap;
    const pop = 1 + 2.70158 * Math.pow(t - 1, 3) + 1.70158 * Math.pow(t - 1, 2);
    const scale = 0.4 + 0.6 * pop;
    const w = art.image.width * scale;
    const h = art.image.height * scale;
    const cx = ((art.box.x1 + art.box.x2) / 2 + glyph.offset.x) * dpr;
    const bottom = (art.box.y2 + glyph.offset.y) * dpr;
    ctx.globalAlpha = Math.min(1, t * 1.6);
    ctx.drawImage(art.image, Math.round(cx - w / 2), Math.round(bottom - h), Math.round(w), Math.round(h));
    ctx.globalAlpha = 1;
  };

  const kick = index => {
    lift();
    const strength = (word ? word.size : 120) * 11;
    kicks.push({ index, at: pulse, velocity: strength });
    for (let d = 1; d < glyphs.length; d++) {
      const velocity = strength * Math.pow(KICK_DECAY, d);
      if (velocity < 30) break;
      for (const j of [index - d, index + d]) {
        if (j >= 0 && j < glyphs.length) kicks.push({ index: j, at: pulse + d * 0.055, velocity });
      }
    }
    wake();
  };

  const tick = now => {
    raf = 0;
    const s = resolved(settings);
    const dt = Math.min(0.05, Math.max(0.001, (now - last) / 1000));
    last = now;
    const { ink, accent } = palette(s);
    const view = ensureLayout(s, ink);
    const damping = 2 * Math.sqrt(SPRING) * (1 - clamp01(s.bounce) * 0.96);

    if (s.intro !== introKind) {
      introKind = s.intro;
      introClock = 0;
    }
    const introOn = introKind !== 'none' && !reducedMotion && glyphs.length > 0;
    if (introOn && fontsReady) introClock += dt;
    const progress = introOn ? clamp01((introClock - INTRO_DELAY) / Math.max(0.3, s.introDuration)) : 1;
    introducing = introOn && progress < 1;

    const sweeping = !introducing && s.sweep && !reducedMotion && !pointer.inside && dragging < 0;
    if (sweeping) clock += dt * s.speed;
    pulse += dt;
    let targetX = pointer.x;
    let targetY = pointer.y;
    if (sweeping) {
      targetX = view.left + (view.right - view.left) * (0.5 - 0.5 * Math.cos(clock * 0.45));
      targetY = view.top + (view.bottom - view.top) * (0.45 + 0.1 * Math.sin(clock * 0.8));
    }
    const active = !introducing && (pointer.inside || sweeping || dragging >= 0);
    if (active && !placed) {
      lens.x = targetX;
      lens.y = targetY;
    }
    if (active) {
      const lag = pointer.inside ? 0.05 : 0.22;
      lens.x = approach(lens.x, targetX, dt, lag);
      lens.y = approach(lens.y, targetY, dt, lag);
    }
    placed = active;
    presence = approach(presence, s.reveal === 'area' && active && dragging < 0 ? 1 : 0, dt, 0.16);

    for (let k = kicks.length - 1; k >= 0; k--) {
      if (kicks[k].at > pulse) continue;
      const glyph = glyphs[kicks[k].index];
      if (glyph) glyph.velocity.y -= kicks[k].velocity;
      kicks.splice(k, 1);
    }

    let moving = false;
    glyphs.forEach((glyph, i) => {
      if (i === dragging) {
        glyph.offset.x = approach(glyph.offset.x, pointer.x - grab.x, dt, 0.03);
        glyph.offset.y = approach(glyph.offset.y, pointer.y - grab.y, dt, 0.03);
        glyph.velocity.x = 0;
        glyph.velocity.y = 0;
        moving = true;
        return;
      }
      const { offset, velocity } = glyph;
      if (Math.abs(offset.x) < 0.05 && Math.abs(offset.y) < 0.05 && Math.hypot(velocity.x, velocity.y) < 0.5) {
        offset.x = 0;
        offset.y = 0;
        velocity.x = 0;
        velocity.y = 0;
        return;
      }
      velocity.x += (-SPRING * offset.x - damping * velocity.x) * dt;
      velocity.y += (-SPRING * offset.y - damping * velocity.y) * dt;
      offset.x += velocity.x * dt;
      offset.y += velocity.y * dt;
      moving = true;
    });
    if (lifted && dragging < 0 && !kicks.length && glyphs.every(g => !g.offset.x && !g.offset.y)) land();

    let typing = -1;
    if (introducing && introKind === 'type') {
      const step = 0.86 / glyphs.length;
      const cursorAt = Math.min(glyphs.length - 1, Math.floor(progress / step));
      typing = progress < 0.93 ? cursorAt : -1;
      glyphs.forEach((glyph, i) => {
        glyph.shown = i < cursorAt ? 1 : i === cursorAt ? smoothstep(0, step * 0.3, progress - i * step) : 0;
      });
    } else {
      glyphs.forEach(glyph => {
        glyph.shown = 1;
      });
    }

    const focus = introducing ? typing : dragging >= 0 ? dragging : active ? glyphAt(lens.x, lens.y) : -1;
    const swapping = !introducing && pointer.inside && dragging < 0 && focus >= 0 && glyphs[focus].swap ? focus : -1;
    if (focus >= 0 && s.selection) {
      const glyph = glyphs[focus];
      const box = focus === swapping ? glyph.swap.box : glyph.box;
      const bx1 = box.x1 + glyph.offset.x - 6;
      const by1 = box.y1 + glyph.offset.y - 6;
      const bx2 = box.x2 + glyph.offset.x + 6;
      const by2 = box.y2 + glyph.offset.y + 6;
      if (frame.index < 0 || frame.alpha < 0.02) {
        frame.x1 = bx1;
        frame.y1 = by1;
        frame.x2 = bx2;
        frame.y2 = by2;
      }
      const glide = focus === dragging ? 0.02 : 0.08;
      frame.x1 = approach(frame.x1, bx1, dt, glide);
      frame.y1 = approach(frame.y1, by1, dt, glide);
      frame.x2 = approach(frame.x2, bx2, dt, glide);
      frame.y2 = approach(frame.y2, by2, dt, glide);
      frame.index = focus;
    }
    frame.alpha = approach(frame.alpha, focus >= 0 && s.selection ? 1 : 0, dt, 0.1);

    glyphs.forEach((glyph, i) => {
      const target = introducing
        ? introKind === 'type' && (i === typing || (typing >= 0 && i > typing))
          ? 1
          : 0
        : s.reveal === 'letter' && i === focus && i !== dragging && i !== swapping
          ? 1
          : 0;
      if (introducing && glyph.shown === 0) glyph.outline = target;
      glyph.outline = approach(glyph.outline, target, dt, 0.09);
      if (Math.abs(glyph.outline - target) > 0.002) moving = true;
      else glyph.outline = target;
      const swapTarget = i === swapping ? 1 : 0;
      glyph.swapT = approach(glyph.swapT, swapTarget, dt, 0.1);
      if (Math.abs(glyph.swapT - swapTarget) > 0.002) moving = true;
      else glyph.swapT = swapTarget;
    });

    guideAlpha = approach(guideAlpha, s.guides && !introducing && (focus >= 0 || presence > 0.4) ? 1 : 0, dt, 0.14);

    const hovering = !introducing && focus >= 0 && pointer.inside;
    const nextCursor =
      dragging >= 0 ? 'grabbing' : hovering && s.draggable ? 'grab' : hovering && s.clickKick ? 'pointer' : '';
    if (nextCursor !== cursor) {
      cursor = nextCursor;
      container.style.cursor = nextCursor;
    }

    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.globalCompositeOperation = 'source-over';
    ctx.globalAlpha = 1;
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    place();
    ctx.setTransform(1, 0, 0, 1, tx, ty);
    for (const glyph of glyphs) {
      const moved = Math.hypot(glyph.offset.x, glyph.offset.y);
      if (moved > 1) {
        ctx.globalAlpha = Math.min(1, moved / 24) * 0.55;
        blit(ctx, glyph.dashes, 0, 0, 0, 0);
        ctx.globalAlpha = 1;
      }
    }
    if (introducing && introKind === 'metrics') {
      drawLines(s, view, accent, 1 - smoothstep(0.84, 1, progress), k =>
        smoothstep(0.02 + 0.04 * k, 0.2 + 0.04 * k, progress)
      );
    } else if (guideAlpha > 0.005) {
      drawLines(s, view, accent, guideAlpha * 0.6, () => 1);
    }
    glyphs.forEach((glyph, i) => {
      if (introducing && introKind === 'assemble') {
        ensureCells(glyph, view);
        if (progress < glyph.assembled) {
          drawAssembling(glyph, progress, accent);
          return;
        }
      }
      if (introducing && introKind === 'metrics') {
        const lead = glyphs.length > 1 ? i / (glyphs.length - 1) : 0;
        if (progress < 0.72 + 0.28 * lead) {
          drawFilling(glyph, lead, progress, view);
          return;
        }
      }
      if (glyph.shown < 0.001) return;
      const swapT = glyph.swap ? glyph.swapT : 0;
      const letter = glyph.shown * (1 - swapT);
      if (letter > 0.001 && glyph.outline < 0.999) {
        ctx.globalAlpha = (1 - glyph.outline) * letter;
        blit(ctx, glyph.fill, glyph.offset.x, glyph.offset.y, 0, 0);
      }
      if (letter > 0.001 && glyph.outline > 0.001) {
        ctx.globalAlpha = glyph.outline * letter;
        blit(ctx, glyph.dashes, glyph.offset.x, glyph.offset.y, 0, 0);
      }
      if (swapT > 0.001) drawSwap(glyph, swapT);
      ctx.globalAlpha = 1;
    });
    if (presence > 0.001) drawReveal(s);
    drawFrame(s, accent);
    if (!drawn) {
      drawn = true;
      container.classList.add('tech-text--ready');
    }

    const settling =
      moving ||
      introducing ||
      kicks.length > 0 ||
      (guideAlpha > 0.005 && guideAlpha < 0.995) ||
      Math.abs(presence - (s.reveal === 'area' && active && dragging < 0 ? 1 : 0)) > 0.002 ||
      (frame.alpha > 0.01 && frame.alpha < 0.99);
    if ((active || settling) && (visible || lifted) && alive) raf = requestAnimationFrame(tick);
  };

  function wake() {
    if (raf || !(visible || lifted) || !alive) return;
    last = performance.now();
    raf = requestAnimationFrame(tick);
  }

  const resize = () => {
    const extra = pad * 2;
    width = Math.max(1, container.clientWidth + extra);
    height = Math.max(1, container.clientHeight + extra);
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    home.width = Math.round(width * dpr);
    home.height = Math.round(height * dpr);
    if (lifted) sizeLayer();
    else surfaceWidth = width;
    layoutKey = '';
    wake();
  };

  const onWindowResize = () => {
    if (!lifted) return;
    sizeLayer();
    wake();
  };

  const locate = e => {
    const rect = container.getBoundingClientRect();
    pointer.x = e.clientX - rect.left;
    pointer.y = e.clientY - rect.top;
  };
  const onMove = e => {
    locate(e);
    pointer.inside = true;
    wake();
  };
  const onLeave = () => {
    if (dragging >= 0) return;
    pointer.inside = false;
    wake();
  };
  const onDown = e => {
    locate(e);
    pointer.inside = true;
    const s = settings;
    const primary = e.pointerType !== 'mouse' || e.button === 0;
    const index = introducing || !primary ? -1 : glyphAt(pointer.x, pointer.y);
    press.x = pointer.x;
    press.y = pointer.y;
    press.time = performance.now();
    press.index = index;
    if (s.draggable && index >= 0) {
      dragging = index;
      grab.x = pointer.x - glyphs[index].offset.x;
      grab.y = pointer.y - glyphs[index].offset.y;
      container.setPointerCapture?.(e.pointerId);
      lift();
    }
    wake();
  };
  const onUp = e => {
    if (dragging >= 0) {
      dragging = -1;
      container.releasePointerCapture?.(e.pointerId);
      const rect = container.getBoundingClientRect();
      pointer.inside =
        e.clientX >= rect.left && e.clientX <= rect.right && e.clientY >= rect.top && e.clientY <= rect.bottom;
    }
    if (
      e.type === 'pointerup' &&
      press.index >= 0 &&
      settings.clickKick &&
      !reducedMotion &&
      performance.now() - press.time < 450
    ) {
      const rect = container.getBoundingClientRect();
      if (Math.hypot(e.clientX - rect.left - press.x, e.clientY - rect.top - press.y) < 6) kick(press.index);
    }
    press.index = -1;
    wake();
  };
  // Prinderea pierdută fără pointerup: litera nu rămâne lipită de cursor și
  // stratul nu rămâne peste pagină.
  const onLost = () => {
    if (dragging < 0) return;
    dragging = -1;
    press.index = -1;
    wake();
  };

  container.addEventListener('pointermove', onMove, { passive: true });
  container.addEventListener('pointerenter', onMove, { passive: true });
  container.addEventListener('pointerdown', onDown, { passive: true });
  container.addEventListener('pointerup', onUp, { passive: true });
  container.addEventListener('pointercancel', onUp, { passive: true });
  container.addEventListener('pointerleave', onLeave, { passive: true });
  container.addEventListener('lostpointercapture', onLost, { passive: true });
  window.addEventListener('resize', onWindowResize, { passive: true });

  const resizeObserver = new ResizeObserver(resize);
  resizeObserver.observe(container);
  const intersectionObserver = new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    wake();
  });
  intersectionObserver.observe(container);
  const themeObserver = new MutationObserver(wake);
  for (const node of [document.documentElement, document.body]) {
    if (node) themeObserver.observe(node, { attributes: true, attributeFilter: ['class', 'style', 'data-theme'] });
  }
  const schemeQuery = window.matchMedia?.('(prefers-color-scheme: dark)');
  schemeQuery?.addEventListener?.('change', wake);
  if (document.fonts) document.fonts.ready.then(fontsLoaded, fontsLoaded);

  resize();

  return {
    update(next = {}) {
      props = { ...props, ...next };
      settings = { ...DEFAULTS, ...props };
      if (!inline) container.setAttribute('aria-label', settings.text);
      layoutKey = '';
      wake();
    },
    destroy() {
      alive = false;
      cancelAnimationFrame(raf);
      resizeObserver.disconnect();
      intersectionObserver.disconnect();
      themeObserver.disconnect();
      schemeQuery?.removeEventListener?.('change', wake);
      container.style.cursor = '';
      container.removeEventListener('pointermove', onMove);
      container.removeEventListener('pointerenter', onMove);
      container.removeEventListener('pointerdown', onDown);
      container.removeEventListener('pointerup', onUp);
      container.removeEventListener('pointercancel', onUp);
      container.removeEventListener('pointerleave', onLeave);
      container.removeEventListener('lostpointercapture', onLost);
      window.removeEventListener('resize', onWindowResize);
      home.remove();
      layer?.remove();
      marker?.remove();
      container.classList.remove('tech-text', 'tech-text--inline', 'tech-text--ready');
      container.style.removeProperty('--tech-text-pad');
      if (!inline) {
        container.removeAttribute('role');
        container.removeAttribute('aria-label');
      }
    }
  };
}
