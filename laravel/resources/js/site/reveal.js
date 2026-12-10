/*
 * Apariția la derulare: elementele urcă 18 px și cresc de la 98,5 % când intră în ecran. Fără JavaScript,
 * totul e vizibil de la început.
 */
export function initReveal() {
  const elements = document.querySelectorAll('[data-reveal]');
  if (!elements.length || !('IntersectionObserver' in window)) return;

  document.documentElement.classList.add('js-reveal');
  const observer = new IntersectionObserver(
    entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-revealed');
        observer.unobserve(entry.target);
      });
    },
    { threshold: 0.15, rootMargin: '0px 0px -40px 0px' }
  );
  elements.forEach(element => observer.observe(element));
}
