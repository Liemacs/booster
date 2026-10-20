/* =============================================================================
 * Booster · Blog
 *
 * Filtrele pe subiecte. Selectorul de limbă, meniul și apariția la derulare
 * vin din cazuri.js, ca pe celelalte pagini.
 * ========================================================================== */

// Filtrele apar doar cu JavaScript; fără el se văd toate articolele. Articolul
// recomandat e la Google Ads, deci rămâne la „Toate" și la „Google Ads".
const filters = document.querySelector('[data-blog-filters]');
const posts = [...document.querySelectorAll('.post[data-cat]')];
const count = document.querySelector('[data-blog-count]');

if (filters && posts.length) {
  filters.hidden = false;
  filters.addEventListener('change', () => {
    const subject = filters.querySelector('input:checked')?.value ?? 'Toate';
    let shown = 0;
    posts.forEach(post => {
      post.hidden = subject !== 'Toate' && post.dataset.cat !== subject;
      if (!post.hidden) shown += 1;
    });
    if (count) count.textContent = shown === 1 ? '1 articol' : `${shown} articole`;
  });
}
