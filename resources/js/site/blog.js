/*
 * Filtrele pe subiecte ale blogului. Stau în pagină de la început, ca să nu împingă articolele; fără
 * JavaScript le ascunde CSS-ul (scripting: none) și se văd toate articolele.
 */
export function initBlogFilters(filters) {
  const posts = [...document.querySelectorAll('.post[data-cat]')];
  const count = document.querySelector('[data-blog-count]');
  if (!posts.length) return;

  filters.addEventListener('change', () => {
    const subject = filters.querySelector('input:checked')?.value ?? '';
    let shown = 0;
    posts.forEach(post => {
      post.hidden = subject !== '' && post.dataset.cat !== subject;
      if (!post.hidden) shown += 1;
    });
    if (count) count.textContent = (shown === 1 ? count.dataset.one : count.dataset.many).replace(':count', shown);
  });
}
