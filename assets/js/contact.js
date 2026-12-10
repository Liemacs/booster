/* =============================================================================
 * Booster · Contact
 *
 * Formularul continuă în WhatsApp, ca planul din planificator: mesajul se
 * compune din câmpurile completate. Câmpurile obligatorii și acordul pentru
 * date le verifică browserul, iar telefonul primește doar caracterele unui
 * număr. Formularul scurt de pe paginile de serviciu merge la fel, cu serviciul
 * și domeniul afacerii în mesaj. Selectorul de limbă, meniul și apariția la derulare vin din
 * cazuri.js, ca pe celelalte pagini.
 * ========================================================================== */

const WHATSAPP = 'https://wa.me/37368383902';
const form = document.querySelector('[data-contact-form]');

// Telefonul primește doar cifre, spații, paranteze, cratime și un „+” la
// început; restul dispare pe loc, și când se scrie, și când se lipește.
const phoneText = text => text.replace(/[^\d+\s()-]/g, '').replace(/(?!^)\+/g, '');

if (form) {
  const phone = form.elements.telefon;
  phone?.addEventListener('input', () => {
    const clean = phoneText(phone.value);
    if (clean === phone.value) return;
    const caret = phoneText(phone.value.slice(0, phone.selectionStart ?? phone.value.length)).length;
    phone.value = clean;
    phone.setSelectionRange(caret, caret);
  });

  // Mesajul browserului pentru acordul nebifat, în română
  const consent = form.elements.acord;
  consent?.addEventListener('invalid', () => consent.setCustomValidity('Bifează acordul ca să putem primi mesajul.'));
  consent?.addEventListener('change', () => consent.setCustomValidity(''));

  form.addEventListener('submit', event => {
    event.preventDefault();
    const data = new FormData(form);
    const value = name => String(data.get(name) ?? '').trim();
    const lines = ['Bună! Vreau să discutăm obiectivul.'];
    const add = (label, text) => {
      if (text) lines.push(`${label}: ${text}`);
    };
    add('Serviciu', value('serviciu'));
    add('Nume', value('nume'));
    add('Telefon', value('telefon'));
    add('Email', value('email'));
    add('Website sau Instagram', value('site'));
    add('Ce vreau să îmbunătățesc', data.getAll('nevoi').join(', '));
    add('Afacerea mea', value('domeniu'));
    add('De ce am nevoie', value('text'));
    add('Buget lunar de marketing', value('buget'));
    window.open(`${WHATSAPP}?text=${encodeURIComponent(lines.join('\n'))}`, '_blank', 'noopener');
  });
}
