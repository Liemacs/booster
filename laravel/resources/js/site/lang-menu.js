/* =============================================================================
 * Selectorul de limbă din antet
 *
 * <details> se deschide și se închide singur la clic; aici doar îl închidem
 * când clicul cade în afara lui, când focusul pleacă din el și la Escape.
 * ========================================================================== */

export function initLangMenu(menu) {
  const toggle = menu.querySelector('summary');
  const close = () => {
    menu.open = false;
  };

  document.addEventListener('click', event => {
    if (menu.open && !menu.contains(event.target)) close();
  });

  menu.addEventListener('focusout', event => {
    if (menu.open && event.relatedTarget && !menu.contains(event.relatedTarget)) close();
  });

  menu.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || !menu.open) return;
    event.preventDefault();
    close();
    toggle?.focus();
  });
}
