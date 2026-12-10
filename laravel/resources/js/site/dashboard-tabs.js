/* =============================================================================
 * „Tot marketingul tău, într-un singur loc" — taburile și cele trei carduri
 *
 * Datele fiecărui tab vin din pagină (data-dashboard). Taburile urmează
 * tiparul ARIA: săgețile mută selecția, Home / End sar la capete.
 * ========================================================================== */

export function initDashboardTabs(section) {
  const tablist = section.querySelector('[data-tabs]');
  if (!tablist) return;
  const tabs = [...tablist.querySelectorAll('[role="tab"]')];
  const TABS = JSON.parse(section.dataset.dashboard || '[]');
  const field = name => section.querySelector(`[data-tab-${name}]`);
  const aTitle = field('a-title');
  const aRows = field('a-rows');
  const bTitle = field('b-title');
  const bBig = field('b-big');
  const bNote = field('b-note');
  const bBar = field('b-bar');
  const next = field('next');
  const when = field('when');

  const row = ({ label: key, value, badge: highlighted }) => {
    const wrapper = document.createElement('div');
    const term = document.createElement('dt');
    const detail = document.createElement('dd');
    term.textContent = key;
    if (highlighted) {
      const badge = document.createElement('span');
      badge.className = 'badge';
      badge.textContent = value;
      detail.append(badge);
    } else {
      detail.textContent = value;
    }
    wrapper.append(term, detail);
    return wrapper;
  };

  const select = (index, focus = false) => {
    const data = TABS[index];
    tabs.forEach((tab, i) => {
      const on = i === index;
      tab.setAttribute('aria-selected', String(on));
      tab.tabIndex = on ? 0 : -1;
      if (on && focus) tab.focus();
    });
    aTitle.textContent = data.aTitle;
    aRows.replaceChildren(...data.aRows.map(row));
    bTitle.textContent = data.bTitle;
    bBig.textContent = data.bBig;
    bNote.textContent = data.bNote;
    bBar.style.width = `${data.bw}%`;
    next.textContent = data.next;
    when.textContent = data.when;
  };

  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => select(index));
  });

  tablist.addEventListener('keydown', event => {
    const current = tabs.findIndex(tab => tab.getAttribute('aria-selected') === 'true');
    const last = tabs.length - 1;
    const target =
      event.key === 'ArrowRight' ? (current + 1) % tabs.length
        : event.key === 'ArrowLeft' ? (current - 1 + tabs.length) % tabs.length
          : event.key === 'Home' ? 0
            : event.key === 'End' ? last
              : -1;
    if (target < 0) return;
    event.preventDefault();
    select(target, true);
  });
}
