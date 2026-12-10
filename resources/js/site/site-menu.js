/* =============================================================================
 * Meniul burger din antet (sub 1200 px)
 *
 * Butonul deschide învelișul navigației (#site-menu) și își ține starea în
 * aria-expanded. Lista se închide la un link din ea, la clic în afară, când
 * focusul pleacă din meniu, la Escape și când ecranul trece la desktop.
 * ========================================================================== */

export function initSiteMenu(header) {
  const toggle = header.querySelector('.nav-toggle');
  const menu = toggle && document.getElementById(toggle.getAttribute('aria-controls'));
  if (!menu) return;

  const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';
  const setOpen = open => {
    toggle.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('is-open', open);
  };
  const inside = target => menu.contains(target) || toggle.contains(target);

  toggle.addEventListener('click', () => setOpen(!isOpen()));

  menu.addEventListener('click', event => {
    if (event.target.closest('a')) setOpen(false);
  });

  document.addEventListener('click', event => {
    if (isOpen() && !inside(event.target)) setOpen(false);
  });

  document.addEventListener('focusin', event => {
    if (isOpen() && !inside(event.target)) setOpen(false);
  });

  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || !isOpen()) return;
    setOpen(false);
    toggle.focus();
  });

  window.matchMedia('(min-width: 1200px)').addEventListener('change', () => setOpen(false));
}
