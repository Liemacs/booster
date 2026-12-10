/* =============================================================================
 * Logo-urile din titlul hero
 *
 * Literele care seamănă cu o rețea socială (span.logo-swap cu data-logo) devin
 * la hover logo-ul ei: litera se stinge și logo-ul sare în locul ei, cu baza
 * pe linia de bază. Fiecare logo e un <img> așezat peste literă după poziția
 * ei de pe ecran; doar din CSS (::after pe un span inline), la o literă de la
 * capăt de rând Chrome socotea cutia peste două rânduri și logo-ul cădea pe
 * rândul de dedesubt.
 * ========================================================================== */

// Poppins coboară 0,35 em sub linia de bază; logo-ul are 66 % din font.
const DESCENT = 0.35;
const SIZE = 0.66;

/**
 * @param {HTMLElement} title titlul cu span-urile .logo-swap
 * @param {Record<string, string>} logos numele rețelei (data-logo) → adresa logo-ului
 */
export function initLogoSwap(title, logos) {
  const host = title.offsetParent;
  if (!host) return;

  title.querySelectorAll('.logo-swap').forEach(letter => {
    const src = logos[letter.dataset.logo];
    if (!src) return;
    const logo = document.createElement('img');
    logo.className = 'logo-swap__logo';
    logo.src = src;
    logo.alt = '';
    logo.setAttribute('aria-hidden', 'true');
    logo.decoding = 'async';
    host.append(logo);

    letter.addEventListener('pointerenter', () => {
      const box = letter.getBoundingClientRect();
      const frame = host.getBoundingClientRect();
      const font = parseFloat(getComputedStyle(letter).fontSize);
      const size = font * SIZE;
      logo.style.width = `${size}px`;
      logo.style.height = `${size}px`;
      logo.style.left = `${box.left + box.width / 2 - size / 2 - frame.left - host.clientLeft}px`;
      logo.style.top = `${box.bottom - font * DESCENT - size - frame.top - host.clientTop}px`;
      letter.classList.add('is-swapped');
      logo.classList.add('is-on');
    });
    letter.addEventListener('pointerleave', () => {
      letter.classList.remove('is-swapped');
      logo.classList.remove('is-on');
    });
  });
}
