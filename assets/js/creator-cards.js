/* =============================================================================
 * Cardurile creatorilor — desenate în canvas din straturile machetei
 *
 * Galeria primește imagini, așa că fiecare card (nodurile 648:67 … 648:107)
 * se compune o singură dată într-un canvas, în ordinea din Figma:
 *
 *   1. „image 3" — cerul albastru, 1392 × 783 px, rotit diferit pe fiecare card
 *   2. #FF7F02 în hard light — din cer face portocaliul cardului
 *   3. „Noise: dark" — overlay 25 %, plăci de 130,67 px
 *   4. memoji, 350 × 350 px
 *   5. gradient spre jos: rgba(255,190,4,0) la 60,12 % → rgba(245,171,0,.6)
 *   6. pastila (în machetă „Online") și textul de jos (acolo, numele), Poppins
 *   7. chenarul alb de 2 px
 *
 * Un card de studiu de caz are, în locul straturilor 1–5, captura site-ului
 * clientului (`shot`) pe tot cardul: un decupaj pătrat din hero-ul site-ului
 * (assets/img/cases/*-card.webp, 1024 px), cu un gradient închis jos, ca
 * numele alb să se citească și pe site-urile deschise la culoare. Pastila,
 * numele și chenarul rămân ca pe celelalte carduri.
 *
 * Colțurile de 30 px le taie și shaderul galeriei (borderRadius 30/350), deci
 * chenarul desenat aici cade exact pe marginea tăiată.
 * ========================================================================== */

const SIZE = 350;
const RADIUS = 30;
const BORDER = 2;
const TEXTURE = { width: 1392, height: 783 };
const NOISE_TILE = 130.6667938232422;
const PILL = { x: 16, y: 12, height: 28, padX: 12, gap: 4, dot: 6.124, label: 'Online' };
const NAME = { x: 22, top: 307, lineHeight: 28, maxWidth: SIZE - 44 };

const loadImage = src =>
  new Promise((resolve, reject) => {
    const image = new Image();
    image.decoding = 'async';
    image.onload = () => resolve(image);
    image.onerror = () => reject(new Error(`Imaginea nu se încarcă: ${src}`));
    image.src = src;
  });

const roundedRect = (ctx, x, y, width, height, radius) => {
  ctx.beginPath();
  if (ctx.roundRect) {
    ctx.roundRect(x, y, width, height, radius);
    return;
  }
  ctx.moveTo(x + radius, y);
  ctx.arcTo(x + width, y, x + width, y + height, radius);
  ctx.arcTo(x + width, y + height, x, y + height, radius);
  ctx.arcTo(x, y + height, x, y, radius);
  ctx.arcTo(x, y, x + width, y, radius);
  ctx.closePath();
};

// Linia de bază ca în CSS: textul centrat pe înălțimea rândului (line-height).
const baseline = (ctx, top, lineHeight, fontSize) => {
  const metrics = ctx.measureText('Hg');
  const ascent = metrics.fontBoundingBoxAscent ?? fontSize * 1.05;
  const descent = metrics.fontBoundingBoxDescent ?? fontSize * 0.35;
  return top + (lineHeight - (ascent + descent)) / 2 + ascent;
};

// Rânduri care încap în lățime, rupte la spații.
const wrap = (ctx, text, maxWidth) => {
  const lines = [];
  let line = '';
  text.split(' ').forEach(word => {
    const next = line ? `${line} ${word}` : word;
    if (line && ctx.measureText(next).width > maxWidth) {
      lines.push(line);
      line = word;
    } else {
      line = next;
    }
  });
  if (line) lines.push(line);
  return lines;
};

// Captura acoperă tot cardul, ca object-fit: cover (o poză care nu e pătrată
// se decupează pe centru). Gradientul de jos stă sub nume.
function drawShot(ctx, image) {
  const fit = Math.max(SIZE / image.naturalWidth, SIZE / image.naturalHeight);
  const width = image.naturalWidth * fit;
  const height = image.naturalHeight * fit;
  ctx.imageSmoothingQuality = 'high';
  ctx.drawImage(image, (SIZE - width) / 2, (SIZE - height) / 2, width, height);

  const shade = ctx.createLinearGradient(0, 0, 0, SIZE);
  shade.addColorStop(0.5, 'rgba(0, 0, 0, 0)');
  shade.addColorStop(1, 'rgba(0, 0, 0, 0.7)');
  ctx.fillStyle = shade;
  ctx.fillRect(0, 0, SIZE, SIZE);
}

// Straturile 1–5 ale cardului cu memoji.
function drawArt(ctx, assets, creator) {
  ctx.save();
  ctx.translate(SIZE / 2, SIZE / 2);
  ctx.rotate((creator.tilt * Math.PI) / 180);
  ctx.drawImage(assets.texture, -TEXTURE.width / 2, -TEXTURE.height / 2, TEXTURE.width, TEXTURE.height);
  ctx.restore();

  ctx.globalCompositeOperation = 'hard-light';
  ctx.fillStyle = '#ff7f02';
  ctx.fillRect(0, 0, SIZE, SIZE);

  const noise = ctx.createPattern(assets.noise, 'repeat');
  if (noise) {
    noise.setTransform(new DOMMatrix().scaleSelf(NOISE_TILE / assets.noise.naturalWidth));
    ctx.globalCompositeOperation = 'overlay';
    ctx.globalAlpha = 0.25;
    ctx.fillStyle = noise;
    ctx.fillRect(0, 0, SIZE, SIZE);
    ctx.globalAlpha = 1;
  }
  ctx.globalCompositeOperation = 'source-over';

  ctx.drawImage(assets.memoji, 0, 0, SIZE, SIZE);

  const glow = ctx.createLinearGradient(0, 0, 0, SIZE);
  glow.addColorStop(0.60123, 'rgba(255, 190, 4, 0)');
  glow.addColorStop(1, 'rgba(245, 171, 0, 0.6)');
  ctx.fillStyle = glow;
  ctx.fillRect(0, 0, SIZE, SIZE);
}

function drawCard(ctx, scale, assets, creator, family) {
  ctx.save();
  ctx.scale(scale, scale);
  roundedRect(ctx, 0, 0, SIZE, SIZE, RADIUS);
  ctx.clip();

  if (assets.shot) drawShot(ctx, assets.shot);
  else drawArt(ctx, assets, creator);

  ctx.textBaseline = 'alphabetic';
  ctx.font = `400 12px ${family}`;
  const label = creator.label || PILL.label;
  const labelWidth = ctx.measureText(label).width;
  ctx.fillStyle = '#ffffff';
  roundedRect(ctx, PILL.x, PILL.y, PILL.padX * 2 + PILL.dot + PILL.gap + labelWidth, PILL.height, PILL.height / 2);
  ctx.fill();
  const dotX = PILL.x + PILL.padX + (PILL.dot - 5) / 2;
  const dotY = PILL.y + (PILL.height - 5) / 2;
  if (assets.dot) {
    ctx.drawImage(assets.dot, dotX, dotY, 5, 5);
  } else {
    ctx.fillStyle = '#34c759';
    ctx.beginPath();
    ctx.arc(dotX + 2.5, dotY + 2.5, 2.5, 0, Math.PI * 2);
    ctx.fill();
  }
  ctx.fillStyle = '#000000';
  ctx.fillText(label, PILL.x + PILL.padX + PILL.dot + PILL.gap, baseline(ctx, PILL.y, PILL.height, 12));

  // Ultimul rând stă unde stă numele în machetă; cele dinainte urcă deasupra.
  ctx.font = `400 18px ${family}`;
  ctx.fillStyle = '#ffffff';
  const lines = wrap(ctx, creator.name, NAME.maxWidth);
  lines.forEach((line, index) => {
    const top = NAME.top - (lines.length - 1 - index) * NAME.lineHeight;
    ctx.fillText(line, NAME.x, baseline(ctx, top, NAME.lineHeight, 18));
  });

  ctx.lineWidth = BORDER;
  ctx.strokeStyle = '#ffffff';
  roundedRect(ctx, BORDER / 2, BORDER / 2, SIZE - BORDER, SIZE - BORDER, RADIUS - BORDER / 2);
  ctx.stroke();
  ctx.restore();
}

// Un browser poate considera canvasul „pătat" de SVG-ul punctului verde; din
// el WebGL nu mai poate face textură.
const isTainted = canvas => {
  try {
    canvas.getContext('2d').getImageData(0, 0, 1, 1);
    return false;
  } catch {
    return true;
  }
};

/**
 * Compune cardurile; galeria primește canvasurile direct, fără PNG intermediar.
 * Fiecare card are fie `memoji`, fie `shot` (captura site-ului, pătrată).
 * @param {{ name: string, label?: string, memoji?: string, shot?: string, tilt: number }[]} creators
 * @param {{ size: number, texture: string, noise: string, dot: string, family?: string }} options
 * @returns {Promise<{ image: HTMLCanvasElement, text: string }[]>}
 */
export async function composeCreatorCards(creators, { size, texture, noise, dot, family = 'Poppins' }) {
  const [textureImage, noiseImage, dotImage, ...pictures] = await Promise.all([
    loadImage(texture),
    loadImage(noise),
    loadImage(dot).catch(() => null),
    ...creators.map(creator => loadImage(creator.shot || creator.memoji))
  ]);
  const text = PILL.label + creators.map(creator => `${creator.label || ''}${creator.name}`).join('');
  await Promise.all([
    document.fonts.load(`400 12px ${family}`, text),
    document.fonts.load(`400 18px ${family}`, text)
  ]).catch(() => {});

  const fontStack = `${family}, sans-serif`;
  const render = (assets, creator) => {
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    drawCard(canvas.getContext('2d'), size / SIZE, assets, creator, fontStack);
    return canvas;
  };
  return creators.map((creator, index) => {
    const picture = pictures[index];
    const assets = {
      texture: textureImage,
      noise: noiseImage,
      dot: dotImage,
      memoji: creator.shot ? null : picture,
      shot: creator.shot ? picture : null
    };
    let image = render(assets, creator);
    // Un canvas pătat rămâne pătat: punctul se redesenează pe unul nou, cu #34C759.
    if (isTainted(image)) image = render({ ...assets, dot: null }, creator);
    return { image, text: creator.name };
  });
}
