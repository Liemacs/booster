/*
 * Miniaturile desenelor serviciilor, pentru alegerea „Ilustrația” din admin.
 *
 *   node scripts/admin-visuals.mjs http://127.0.0.1:8000
 *
 * Deschide site-ul (pornit, cu conținutul din seed) într-un Chrome fără fereastră și fotografiază desenul
 * de pe pagina fiecărui serviciu în resources/images/admin/visuals/{desen}.webp. Apoi: npm run build.
 * Se rulează din nou când se schimbă un desen. Fără pachete în plus: Node 22 și Chrome.
 */
import { spawn } from 'node:child_process';
import { mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const base = (process.argv[2] ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
const chrome = process.env.CHROME ?? (process.platform === 'darwin' ? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome' : 'google-chrome');
const WIDTH = 1440;
const PORT = 9361;

const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));
const profile = join(tmpdir(), `booster-previews-${process.pid}`);
const browser = spawn(chrome, ['--headless=new', `--remote-debugging-port=${PORT}`, `--user-data-dir=${profile}`, '--no-first-run', '--hide-scrollbars', 'about:blank'], { stdio: 'ignore' });

let target;
for (let attempt = 0; attempt < 50 && !target; attempt++) {
  await sleep(200);
  try {
    target = (await (await fetch(`http://127.0.0.1:${PORT}/json`)).json()).find(entry => entry.type === 'page');
  } catch {}
}
if (!target) throw new Error(`Chrome nu a pornit (${chrome}). Calea se poate da în variabila CHROME.`);

const socket = new WebSocket(target.webSocketDebuggerUrl);
await new Promise(resolve => (socket.onopen = resolve));
let id = 0;
const waiting = new Map();
socket.onmessage = event => {
  const message = JSON.parse(event.data);
  if (message.id) waiting.get(message.id)?.(message);
};
const send = (method, params = {}) => new Promise(resolve => {
  waiting.set(++id, resolve);
  socket.send(JSON.stringify({ id, method, params }));
});
const evaluate = async expression => (await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true })).result?.result?.value;

await send('Page.enable');
await send('Emulation.setDeviceMetricsOverride', { width: WIDTH, height: 900, deviceScaleFactor: 1, mobile: false });

/** Pagina gata de fotografiat: fără bannerul de cookie-uri, cu tot ce apare la derulare, cu imaginile încărcate. */
async function open(path) {
  await send('Page.navigate', { url: base + path });
  await sleep(2500);
  await evaluate(`(async () => {
    const style = document.createElement('style');
    style.textContent = '.cookie-banner, .wa-float, [class*="whatsapp-float"] { display: none !important } *, *::before, *::after { animation-play-state: paused !important; transition: none !important }';
    document.head.append(style);
    document.querySelectorAll('[data-reveal]').forEach(element => element.classList.add('is-revealed'));
    document.querySelectorAll('img[loading="lazy"]').forEach(image => (image.loading = 'eager'));
    for (let y = 0; y < document.documentElement.scrollHeight; y += 600) { scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); }
    scrollTo(0, 0);
    await document.fonts.ready;
    await Promise.all([...document.images].map(image => image.complete ? null : new Promise(r => { image.onload = image.onerror = r; })));
  })()`);
  await sleep(600);
}

/** Dreptunghiul care cuprinde toate elementele găsite, în coordonatele paginii. */
const box = (selector, pad = 0) => evaluate(`(() => {
  const rects = [...document.querySelectorAll(${JSON.stringify(selector)})].map(element => element.getBoundingClientRect()).filter(rect => rect.height > 1);
  if (!rects.length) return null;
  const top = Math.min(...rects.map(rect => rect.top)) + scrollY - ${pad};
  const left = Math.max(0, Math.min(...rects.map(rect => rect.left)) - ${pad});
  return { x: left, y: Math.max(0, top), width: Math.min(${WIDTH}, Math.max(...rects.map(rect => rect.right)) + ${pad}) - left, height: Math.max(...rects.map(rect => rect.bottom)) + scrollY + ${pad} - Math.max(0, top) };
})()`);

async function capture(clip, file, scale) {
  const result = await send('Page.captureScreenshot', { format: 'webp', quality: 72, captureBeyondViewport: true, clip: { ...clip, scale } });
  mkdirSync(dirname(file), { recursive: true });
  writeFileSync(file, Buffer.from(result.result.data, 'base64'));
}

// Desenul fiecărui serviciu, de pe pagina lui (data-visual spune care desen este).
await open('/ro/servicii');
const services = await evaluate(`[...new Set([...document.querySelectorAll('a[href*="/ro/servicii/"]')].map(link => new URL(link.href).pathname))]`);
for (const path of services) {
  await open(path);
  const visual = await evaluate(`document.querySelector('[data-visual]')?.dataset.visual`);
  const clip = visual ? await box('[data-visual] .sp-ui', 16) : null;
  if (!clip) continue;
  await capture(clip, join(root, 'resources/images/admin/visuals', `${visual}.webp`), 0.6);
  console.log('desen', visual);
}

socket.close();
const exited = new Promise(resolve => browser.once('exit', resolve));
browser.kill();
await exited;
rmSync(profile, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 });

