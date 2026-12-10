/*
 * Formularul de contact și cel scurt de pe paginile de serviciu.
 *
 * Continuă în WhatsApp, cu mesajul compus din câmpurile completate — pe loc, fără să aștepte serverul.
 * În același timp mesajul se păstrează pe server (admin → Mesaje); dacă salvarea nu reușește, vizitatorul
 * află și poate încerca din nou. Câmpurile obligatorii și acordul le verifică browserul.
 */

// Telefonul primește doar cifre, spații, paranteze, cratime și un „+" la început; restul dispare pe loc,
// și când se scrie, și când se lipește.
const phoneText = text => text.replace(/[^\d+\s()-]/g, '').replace(/(?!^)\+/g, '');

const TIMEOUT = 12_000;

/** Scriptul Cloudflare Turnstile, o singură dată pe pagină, după ce pagina s-a încărcat. */
function loadTurnstile(box) {
  if (!box || document.querySelector(`script[src="${box.dataset.script}"]`)) return;
  const script = Object.assign(document.createElement('script'), { src: box.dataset.script, async: true });
  const append = () => document.head.append(script);
  if (document.readyState === 'complete') append();
  else addEventListener('load', append, { once: true });
}

export function initContactForm(form) {
  loadTurnstile(form.querySelector('.cf-turnstile'));

  const status = form.querySelector('[data-form-status]');
  const texts = JSON.parse(form.dataset.texts ?? '{}');
  const phone = form.elements.phone;
  let request = null;

  phone?.addEventListener('input', () => {
    const clean = phoneText(phone.value);
    if (clean === phone.value) return;
    const caret = phoneText(phone.value.slice(0, phone.selectionStart ?? phone.value.length)).length;
    phone.value = clean;
    phone.setSelectionRange(caret, caret);
  });

  // Mesajul browserului pentru acordul nebifat, în limba paginii
  const consent = form.elements.consent;
  consent?.addEventListener('invalid', () => consent.setCustomValidity(texts.consent ?? ''));
  consent?.addEventListener('change', () => consent.setCustomValidity(''));

  const show = (text, state) => {
    if (!status) return;
    status.textContent = text;
    status.dataset.state = state;
  };

  const message = data => {
    const lines = [texts.greeting];
    Object.entries(texts.labels ?? {}).forEach(([name, label]) => {
      const value = data.getAll(name === 'needs' ? 'needs[]' : name).map(item => String(item).trim()).filter(Boolean).join(', ');
      if (value) lines.push(`${label}: ${value}`);
    });
    return lines.join('\n');
  };

  form.addEventListener('submit', async event => {
    event.preventDefault();
    const data = new FormData(form);

    window.open(`${form.dataset.whatsapp}?text=${encodeURIComponent(message(data))}`, '_blank', 'noopener');
    show(texts.sent, 'sent');

    // O trimitere nouă o oprește pe cea dinainte.
    request?.abort();
    request = new AbortController();
    const signal = AbortSignal.any ? AbortSignal.any([request.signal, AbortSignal.timeout(TIMEOUT)]) : request.signal;

    try {
      const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' }, signal });
      if (response.ok) return;
      const body = await response.json().catch(() => ({}));
      show(body.message ?? texts.failed, 'error');
    } catch (error) {
      if (error.name !== 'AbortError') show(texts.failed, 'error');
    } finally {
      // Un răspuns Turnstile este bun o singură dată.
      window.turnstile?.reset();
    }
  });
}
