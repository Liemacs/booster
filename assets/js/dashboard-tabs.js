/* =============================================================================
 * „Tot marketingul tău, într-un singur loc" — taburile și cele trei carduri
 *
 * Datele fiecărui tab sunt cele din pagina clientului. Taburile urmează
 * tiparul ARIA: săgețile mută selecția, Home / End sar la capete.
 * ========================================================================== */

const TABS = [
  {
    aTitle: 'Campanie',
    aRows: [['Denumire', 'Programări PDR'], ['Status', '● Activă'], ['Perioadă', '01.10 – 31.10']],
    bTitle: 'Buget',
    bBig: '1.200 EUR',
    bNote: 'buget lunar de reclame · rămas 380 EUR',
    bw: 68,
    next: 'Test anunț nou',
    when: '3 zile'
  },
  {
    aTitle: 'Cereri',
    aRows: [['Noi azi', '4'], ['În lucru', '9'], ['Programate', '6']],
    bTitle: 'Cost / cerere',
    bBig: '~$39',
    bNote: 'media pe cerere · iulie 2026',
    bw: 45,
    next: 'Follow-up automat',
    when: 'azi'
  },
  {
    aTitle: 'Conținut',
    aRows: [['Creative active', '6'], ['Aprobate', '4 / 6'], ['Format', 'Video + imagine']],
    bTitle: 'Producție',
    bBig: '4 din 6',
    bNote: 'creative livrate luna aceasta',
    bw: 66,
    next: 'Video nou pentru Reels',
    when: '5 zile'
  },
  {
    aTitle: 'Rezultate',
    aRows: [['Cereri', '25'], ['Apeluri', '79'], ['CPC', '$1.59']],
    bTitle: 'Investiție',
    bBig: '$882',
    bNote: 'Google Ads · luna trecută',
    bw: 80,
    next: 'Raport lunar AI',
    when: '1 a lunii'
  }
];

export function initDashboardTabs(section) {
  const tablist = section.querySelector('[data-tabs]');
  if (!tablist) return;
  const tabs = [...tablist.querySelectorAll('[role="tab"]')];
  const field = name => section.querySelector(`[data-tab-${name}]`);
  const aTitle = field('a-title');
  const aRows = field('a-rows');
  const bTitle = field('b-title');
  const bBig = field('b-big');
  const bNote = field('b-note');
  const bBar = field('b-bar');
  const next = field('next');
  const when = field('when');

  const row = ([key, value]) => {
    const wrapper = document.createElement('div');
    const term = document.createElement('dt');
    const detail = document.createElement('dd');
    term.textContent = key;
    if (key === 'Status') {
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
