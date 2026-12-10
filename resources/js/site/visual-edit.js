/*
 * Editarea pe pagină (App\Site\VisualEdit): în modul de editare, textele care vin din admin au la capete
 * câte un semn invizibil cu numărul lor, iar imaginile și pictogramele au data-ve-slot. Scriptul rulează
 * înaintea celorlalte: găsește semnele, leagă elementul dintre ele de câmpul lui, apoi șterge semnele din
 * toată pagina. Un clic pe ceva conturat deschide panoul din dreapta (un text de scris, o pictogramă de
 * ales, o imagine de încărcat sau de luat din bibliotecă); „Salvează” trimite schimbarea în admin și
 * reîncarcă pagina în același loc.
 */
import '../../css/site/visual-edit.css';

const source = document.getElementById('visual-edit-data');
const data = source ? JSON.parse(source.textContent) : null;

if (data) {
  const { start, end, digits } = data.signs;
  const signs = new RegExp(`[${start}${end}${digits.join('')}]`, 'g');
  const digitValue = new Map(digits.map((digit, index) => [digit, index]));
  const entries = data.entries;
  const texts = data.texts;

  // ----- 1. Semnele: unde începe și unde se termină fiecare text --------------------------------------

  const found = new Map(); // număr → { start: [nod, poziție], end: [nod, poziție, lungime] }
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
    acceptNode: node => (node.parentElement?.closest('script, style, template') ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT),
  });
  for (let node = walker.nextNode(); node; node = walker.nextNode()) {
    const text = node.data;
    if (!text.includes(start) && !text.includes(end)) continue;
    for (let i = 0; i < text.length; i++) {
      if (text[i] !== start && text[i] !== end) continue;
      let number = 0;
      let j = i + 1;
      for (; j < text.length && digitValue.has(text[j]); j++) number = number * 4 + digitValue.get(text[j]);
      const mark = found.get(number) ?? {};
      if (text[i] === start) mark.start ??= [node, i];
      else mark.end ??= [node, j];
      found.set(number, mark);
      i = j - 1;
    }
  }

  // ----- 2. Elementul fiecărui text -------------------------------------------------------------------

  const tooBig = new Set(['BODY', 'MAIN', 'SECTION', 'ARTICLE', 'HEADER', 'FOOTER', 'NAV', 'UL', 'OL', 'DL', 'FORM']);
  const targets = new Map(); // element → numere

  // Textele din același nod se învelesc de la coadă spre cap, ca pozițiile de dinainte să rămână bune.
  const marks = [...found.entries()].filter(([number, mark]) => mark.start && mark.end && entries[number])
    .sort((a, b) => (a[1].start[0] === b[1].start[0] ? b[1].start[1] - a[1].start[1] : 0));

  for (const [number, mark] of marks) {
    const [startNode, startOffset] = mark.start;
    const [endNode, endOffset] = mark.end;
    let element;
    if (startNode === endNode) {
      const before = startNode.data.slice(0, startOffset).replace(signs, '').trim();
      const after = startNode.data.slice(endOffset).replace(signs, '').trim();
      if (before === '' && after === '' && startNode.parentElement && !targets.has(startNode.parentElement)) {
        element = startNode.parentElement;
      } else {
        // Textul stă lângă alt text în același nod: primește un <span> al lui.
        const range = document.createRange();
        range.setStart(startNode, startOffset);
        range.setEnd(endNode, endOffset);
        element = document.createElement('span');
        range.surroundContents(element);
      }
    } else {
      const range = document.createRange();
      range.setStart(startNode, startOffset);
      range.setEnd(endNode, endOffset);
      element = range.commonAncestorContainer;
      if (element.nodeType !== Node.ELEMENT_NODE) element = element.parentElement;
    }
    if (!element || tooBig.has(element.tagName) || element.closest('script, style, title, template')) continue;
    if (!targets.has(element)) targets.set(element, []);
    targets.get(element).unshift(number);
  }

  // ----- 3. Pagina fără semne ---------------------------------------------------------------------------

  const clean = value => value.replace(signs, '');
  const cleaner = document.createTreeWalker(document.documentElement, NodeFilter.SHOW_TEXT);
  for (let node = cleaner.nextNode(); node; node = cleaner.nextNode()) {
    if (signs.test(node.data)) node.data = clean(node.data);
    signs.lastIndex = 0;
  }
  for (const element of document.querySelectorAll('*')) {
    for (const attribute of [...element.attributes]) {
      if (signs.test(attribute.value)) element.setAttribute(attribute.name, clean(attribute.value));
      signs.lastIndex = 0;
    }
  }
  document.title = clean(document.title);

  for (const [element, numbers] of targets) element.dataset.ve = numbers.join(' ');
  const editable = '[data-ve], [data-ve-slot]';
  const numbersOf = element => (element.dataset.ve ?? element.dataset.veSlot ?? '').split(' ').filter(Boolean).map(Number).filter(number => entries[number]);
  const labelOf = element => numbersOf(element).map(number => entries[number].label).join(' · ');

  // Întrebările frecvente stau deschise: răspunsurile se văd și se pot schimba.
  document.querySelectorAll('details').forEach(details => (details.open = true));

  // Linkurile spre alte pagini ale site-ului rămân în modul de editare.
  for (const link of document.querySelectorAll('a[href]')) {
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !/^\/(ro|en)(\/|$)/.test(url.pathname)) continue;
    url.searchParams.set(data.query, '');
    link.href = url.pathname + url.search.replace(/=(&|$)/, '$1') + url.hash;
  }

  // ----- 4. Piese de interfață ----------------------------------------------------------------------------

  const html = (tag, attributes = {}, ...children) => {
    const element = document.createElement(tag);
    for (const [name, value] of Object.entries(attributes)) {
      if (value === null || value === undefined || value === false) continue;
      if (name === 'class') element.className = value;
      else if (name.startsWith('on')) element.addEventListener(name.slice(2), value);
      else element.setAttribute(name, value === true ? '' : value);
    }
    element.append(...children.flat().filter(child => child !== null && child !== undefined && child !== false));
    return element;
  };

  const svg = name => {
    const ns = 'http://www.w3.org/2000/svg';
    const root = document.createElementNS(ns, 'svg');
    const use = document.createElementNS(ns, 'use');
    use.setAttribute('href', `#site-icon-${name}`);
    root.setAttribute('aria-hidden', 'true');
    root.append(use);
    return root;
  };

  // Imaginea unei opțiuni: o culoare, o imagine sau o pictogramă a site-ului pe fond închis.
  const swatch = (option, wide) => {
    const box = html('span', { class: `ve-swatch${wide ? ' ve-swatch--wide' : ''}${option?.swatch?.dark || option?.swatch?.kind === 'icon' ? ' ve-swatch--dark' : ''}`, 'aria-hidden': 'true' });
    const look = option?.swatch;
    if (!look) box.append('–');
    else if (look.kind === 'color') box.style.background = look.value;
    else if (look.kind === 'icon') box.append(svg(look.value));
    else box.append(html('img', { src: look.value, alt: '', loading: 'lazy' }));
    return box;
  };

  const bar = html('div', { class: 've-bar', role: 'region', 'aria-label': texts.mode },
    html('span', { class: 've-bar__dot', 'aria-hidden': 'true' }),
    html('span', { class: 've-bar__text' }, html('strong', {}, texts.mode), ' ', texts.hint.replace(':count', document.querySelectorAll(editable).length)),
    html('a', { class: 've-bar__exit', href: data.exit }, texts.exit),
  );
  const tag = html('span', { class: 've-tag', 'aria-hidden': 'true', hidden: true });
  document.body.append(bar, tag);

  // ----- 5. Ce e sub mouse: și imaginile acoperite de alte straturi (umbre, etichete) --------------------

  const editableAt = (x, y, target) => target?.closest?.(editable)
    ?? document.elementsFromPoint(x, y).find(element => element.matches(editable) && !element.closest('.ve-panel, .ve-bar'));

  let hovered = null;
  let frame = 0;
  document.addEventListener('mousemove', event => {
    if (frame) return;
    frame = requestAnimationFrame(() => {
      frame = 0;
      const element = panel?.contains(event.target) || bar.contains(event.target) ? null : editableAt(event.clientX, event.clientY, event.target);
      if (element === hovered) return;
      hovered?.classList.remove('ve-hover');
      hovered = element ?? null;
      tag.hidden = !hovered;
      if (!hovered) return;
      hovered.classList.add('ve-hover');
      const rect = hovered.getBoundingClientRect();
      tag.textContent = (hovered.dataset.veSlot ? '✎ ' : '') + labelOf(hovered);
      tag.style.left = `${Math.max(8, rect.left)}px`;
      tag.style.top = `${Math.max(8, rect.top - 30)}px`;
    });
  });

  // ----- 6. Panoul -------------------------------------------------------------------------------------------

  let panel = null;
  let active = null;

  const close = () => {
    if (!active) return;
    if (active.original !== null) active.element.innerHTML = active.original;
    active.element.classList.remove('is-editing');
    panel?.remove();
    panel = null;
    active = null;
  };

  // Un text de scris.
  const textField = (number, element, plain) => {
    const entry = entries[number];
    const control = html(entry.multiline ? 'textarea' : 'input', {
      class: 've-panel__control',
      id: `ve-field-${number}`,
      maxlength: String(entry.max),
      ...(entry.multiline ? { rows: String(Math.min(8, Math.max(3, Math.ceil(entry.value.length / 38)))) } : { type: 'text' }),
    });
    control.value = entry.value;
    const counter = html('span', { class: 've-panel__count' }, `${entry.value.length} / ${entry.max}`);
    control.addEventListener('input', () => {
      counter.textContent = `${control.value.length} / ${entry.max}`;
      if (plain) element.textContent = control.value.replace(/\*/g, '');
    });
    return {
      node: html('div', { class: 've-panel__field' },
        html('label', { class: 've-panel__label', for: control.id }, entry.label, entry.required ? html('span', { class: 've-panel__required', 'aria-hidden': 'true' }, ' *') : null),
        control,
        html('div', { class: 've-panel__meta' }, entry.value.includes('*') || /titl|title/i.test(entry.label) ? html('span', {}, texts.stars) : html('span'), counter),
      ),
      focus: control,
      changed: () => control.value !== entry.value,
      send: () => post(data.endpoint, { model: entry.model, id: entry.id, path: entry.path, locale: entry.locale, value: control.value }),
    };
  };

  // O alegere cu imagini: pictograme, memoji, logo-uri.
  const pickField = number => {
    const entry = entries[number];
    const options = [...(entry.required ? [] : [{ value: '', label: texts.none, swatch: null }]), ...(data.choices[entry.options] ?? [])];
    let chosen = entry.value === null ? '' : String(entry.value);
    const buttons = options.map(option => {
      const button = html('button', { type: 'button', class: 've-option', 'aria-pressed': String(option.value === chosen), title: option.label },
        swatch(option, entry.wide), html('span', { class: 've-option__label' }, option.label));
      button.addEventListener('click', () => {
        chosen = option.value;
        buttons.forEach(other => other.setAttribute('aria-pressed', String(other === button)));
      });
      return button;
    });
    return {
      node: html('div', { class: 've-panel__field', role: 'group', 'aria-label': entry.label },
        html('p', { class: 've-panel__label' }, entry.label),
        html('div', { class: `ve-options${entry.wide ? ' ve-options--wide' : ''}` }, buttons),
      ),
      focus: buttons.find(button => button.getAttribute('aria-pressed') === 'true') ?? buttons[0],
      changed: () => chosen !== (entry.value === null ? '' : String(entry.value)),
      send: () => post(data.endpoints.pick, { model: entry.model, id: entry.id, path: entry.path, value: chosen || null }),
    };
  };

  // O imagine: una nouă de încărcat, una din bibliotecă sau niciuna; textul alternativ, pe limbi.
  const imageField = number => {
    const entry = entries[number];
    const state = { file: null, media: null, remove: false };
    const preview = html('img', { class: 've-image__preview', alt: '', src: entry.image?.url ?? '', hidden: !entry.image });
    const empty = html('p', { class: 've-image__empty', hidden: !!entry.image }, texts.no_image);
    const alts = Object.entries(data.locales).map(([locale, name]) => {
      const input = html('input', { class: 've-panel__control', type: 'text', maxlength: '200', id: `ve-alt-${number}-${locale}` });
      input.value = entry.image?.alt?.[locale] ?? '';
      return { locale, input, node: html('div', { class: 've-panel__field' }, html('label', { class: 've-panel__label', for: input.id }, texts.alt.replace(':locale', name), locale === data.primary ? html('span', { class: 've-panel__required', 'aria-hidden': 'true' }, ' *') : null), input) };
    });
    const show = (url, alt) => {
      preview.src = url;
      preview.hidden = false;
      empty.hidden = true;
      if (alt) alts.forEach(({ locale, input }) => (input.value = alt[locale] ?? input.value));
    };

    const file = html('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp', hidden: true });
    file.addEventListener('change', () => {
      const chosen = file.files?.[0];
      if (!chosen) return;
      Object.assign(state, { file: chosen, media: null, remove: false });
      show(URL.createObjectURL(chosen));
    });

    const grid = html('div', { class: 've-library', hidden: true });
    const more = html('button', { type: 'button', class: 've-button ve-button--small', hidden: true }, texts.more);
    let next = 1;
    const loadLibrary = async () => {
      more.hidden = true;
      grid.hidden = false;
      grid.append(html('p', { class: 've-library__loading' }, texts.loading));
      const response = await fetch(`${data.endpoints.media}?page=${next}`, { headers: { Accept: 'application/json' } });
      grid.querySelector('.ve-library__loading')?.remove();
      if (!response.ok) return;
      const page = await response.json();
      for (const item of page.items) {
        const button = html('button', { type: 'button', class: 've-library__item', title: item.alt?.[data.primary] || item.name, 'aria-pressed': 'false' }, html('img', { src: item.url, alt: '', loading: 'lazy' }));
        button.addEventListener('click', () => {
          Object.assign(state, { file: null, media: item.id, remove: false });
          grid.querySelectorAll('.ve-library__item').forEach(other => other.setAttribute('aria-pressed', String(other === button)));
          show(item.url, item.alt);
        });
        grid.append(button);
      }
      next = page.next;
      more.hidden = !next;
    };
    more.addEventListener('click', loadLibrary);

    const upload = html('button', { type: 'button', class: 've-button ve-button--small', onclick: () => file.click() }, texts.upload);
    const library = html('button', { type: 'button', class: 've-button ve-button--small', onclick: () => grid.childElementCount || !next ? (grid.hidden = !grid.hidden) : loadLibrary() }, texts.library);
    const remove = entry.required ? null : html('button', { type: 'button', class: 've-button ve-button--small ve-button--quiet', onclick: () => {
      Object.assign(state, { file: null, media: null, remove: true });
      preview.hidden = true;
      empty.hidden = false;
    } }, texts.remove);

    return {
      node: html('div', { class: 've-panel__field' },
        html('p', { class: 've-panel__label' }, entry.label),
        html('div', { class: 've-image' }, preview, empty),
        html('div', { class: 've-panel__row' }, upload, library, remove, file),
        grid, more,
        ...alts.map(alt => alt.node),
        html('p', { class: 've-panel__hint' }, texts.alt_hint),
      ),
      focus: upload,
      changed: () => state.file !== null || state.media !== null || state.remove || alts.some(({ locale, input }) => input.value !== (entry.image?.alt?.[locale] ?? '')),
      send: () => {
        const body = new FormData();
        body.append('model', entry.model);
        body.append('id', entry.id);
        entry.path.forEach(part => body.append('path[]', part));
        if (state.remove) body.append('remove', '1');
        if (state.file) body.append('file', state.file);
        // Doar textul alternativ schimbat: imaginea rămâne aceeași.
        const media = state.media ?? (state.file || state.remove ? null : entry.value);
        if (media) body.append('media', media);
        alts.forEach(({ locale, input }) => body.append(`alt[${locale}]`, input.value));
        return post(data.endpoints.image, body, state.file ? texts.uploading : null);
      },
    };
  };

  let statusLine = null;
  const post = async (url, body, message = null) => {
    if (message && statusLine) statusLine.textContent = message;
    const response = await fetch(url, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': data.csrf, ...(body instanceof FormData ? {} : { 'Content-Type': 'application/json' }) },
      body: body instanceof FormData ? body : JSON.stringify(body),
    });
    if (!response.ok) {
      const answer = await response.json().catch(() => ({}));
      throw new Error(Object.values(answer.errors ?? {})[0]?.[0] ?? answer.message ?? texts.failed);
    }
  };

  const open = element => {
    close();
    const numbers = numbersOf(element);
    if (!numbers.length) return;
    // Previzualizarea pe loc merge doar pentru un text fără alte elemente înăuntru (fără cuvinte colorate).
    const plain = !element.dataset.veSlot && numbers.length === 1 && element.children.length === 0;
    active = { element, original: plain ? element.innerHTML : null };
    element.classList.add('is-editing');

    const fields = numbers.map(number => {
      const kind = entries[number].kind;
      if (kind === 'pick') return pickField(number);
      if (kind === 'image') return imageField(number);
      return textField(number, element, plain);
    });

    const status = html('p', { class: 've-panel__status', role: 'status', 'aria-live': 'polite' });
    statusLine = status;
    const save = html('button', { class: 've-button ve-button--primary', type: 'submit' }, texts.save);
    const admin = entries[numbers[0]].admin;
    const title = element.dataset.veSlot ? (entries[numbers[0]].kind === 'image' ? texts.image_title : texts.pick_title) : texts.panel;

    const form = html('form', { class: 've-panel', 'aria-label': title },
      html('div', { class: 've-panel__head' },
        html('p', { class: 've-panel__title' }, title),
        html('button', { class: 've-panel__close', type: 'button', 'aria-label': texts.cancel, onclick: close }, '×'),
      ),
      fields.map(field => field.node),
      status,
      html('div', { class: 've-panel__actions' }, save, html('button', { class: 've-button', type: 'button', onclick: close }, texts.cancel)),
      admin ? html('a', { class: 've-panel__admin', href: admin, target: '_blank', rel: 'noopener' }, texts.admin, ' ↗') : null,
    );

    form.addEventListener('keydown', event => {
      if (event.key === 'Escape') close();
      if (event.key === 'Enter' && (event.metaKey || event.ctrlKey)) form.requestSubmit();
    });

    form.addEventListener('submit', async event => {
      event.preventDefault();
      const changed = fields.filter(field => field.changed());
      if (!changed.length) return close();
      save.disabled = true;
      status.textContent = texts.saving;
      status.dataset.state = '';
      try {
        for (const field of changed) await field.send();
        status.textContent = texts.saved;
        sessionStorage.setItem('ve-scroll', String(scrollY));
        location.reload();
      } catch (error) {
        status.textContent = error.message || texts.failed;
        status.dataset.state = 'error';
        save.disabled = false;
      }
    });

    panel = form;
    document.body.append(form);
    fields[0].focus?.focus();
    if (fields[0].focus?.setSelectionRange) fields[0].focus.setSelectionRange(fields[0].focus.value.length, fields[0].focus.value.length);
  };

  // Clicul pe ceva conturat îl deschide, chiar dacă e într-un link, într-un buton sau sub un strat decorativ.
  document.addEventListener('click', event => {
    if (panel?.contains(event.target) || bar.contains(event.target)) return;
    const element = editableAt(event.clientX, event.clientY, event.target);
    if (!element) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    open(element);
  }, true);

  const scroll = sessionStorage.getItem('ve-scroll');
  if (scroll !== null) {
    sessionStorage.removeItem('ve-scroll');
    addEventListener('load', () => scrollTo({ top: Number(scroll), behavior: 'instant' }), { once: true });
  }
}
