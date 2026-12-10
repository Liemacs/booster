/* =============================================================================
 * Planificatorul Booster
 *
 * Regulile sunt cele din pagina clientului: tipul afacerii, piața, obiectivul
 * și bugetul aleg canalele, primii trei pași, cifra urmărită și limba
 * campaniilor. Butonul de WhatsApp pleacă cu planul deja scris în mesaj.
 * ========================================================================== */

export function buildPlan({ a, m, g, b }) {
  let channels;
  if (a === 'Magazin online') channels = ['Meta Ads', 'Google Shopping'];
  else if (a === 'B2B / Construcții') channels = ['Google Search', 'Landing dedicat'];
  else channels = ['Google Search', 'Meta Ads'];
  if (b === 'Sub €500') channels = [channels[0]];
  if (b === 'Peste €1.500') channels = channels.concat(['Retargeting']);
  if (g === 'Lansare nouă') channels = channels.concat(['Landing page']);

  const steps = [
    `Audit și tracking corect${m === 'SUA' ? ' (GA4 + apeluri SUA)' : ''}, zilele 1–3`,
    `${g === 'Vânzări online' ? 'Catalog și campanie de conversii' : 'Landing cu WhatsApp și prima campanie'}, zilele 4–10`,
    `${b === 'Sub €500' ? 'Raport lunar și extindere când cifrele cresc' : 'CRM cu follow-up automat și raport lunar'}, luna 1`
  ];

  const kpi =
    g === 'Vânzări online' ? 'ROAS și cost per comandă' : g === 'Lansare nouă' ? 'Cost per lead din prima lună' : 'Cost per cerere';
  const lang = m === 'SUA' ? 'Engleză' : m === 'România / UE' ? 'Română / engleză' : 'Română / rusă';

  return { channels, steps, kpi, lang };
}

const pad = index => String(index + 1).padStart(2, '0');

export function initPlanner(root) {
  const form = root.querySelector('form');
  const channelsList = root.querySelector('[data-plan-channels]');
  const stepsList = root.querySelector('[data-plan-steps]');
  const kpi = root.querySelector('[data-plan-kpi]');
  const lang = root.querySelector('[data-plan-lang]');
  const send = root.querySelector('[data-plan-send]');
  if (!form || !channelsList || !stepsList) return;

  const render = () => {
    const answers = Object.fromEntries(new FormData(form));
    const plan = buildPlan(answers);

    channelsList.replaceChildren(
      ...plan.channels.map(channel => Object.assign(document.createElement('li'), { textContent: channel }))
    );
    stepsList.replaceChildren(
      ...plan.steps.map((text, index) => {
        const item = document.createElement('li');
        const number = document.createElement('b');
        number.textContent = pad(index);
        item.append(number, text);
        return item;
      })
    );
    kpi.textContent = plan.kpi;
    lang.textContent = plan.lang;

    if (send) {
      const message = [
        'Bună! Am făcut planul pe booster.md.',
        `Afacere: ${answers.a} · Piață: ${answers.m} · Obiectiv: ${answers.g} · Buget: ${answers.b}`,
        `Canale: ${plan.channels.join(', ')}`,
        ...plan.steps.map((text, index) => `${pad(index)}. ${text}`),
        `Cifra urmărită: ${plan.kpi}`
      ].join('\n');
      send.href = `${root.dataset.whatsapp}?text=${encodeURIComponent(message)}`;
    }
  };

  form.addEventListener('submit', event => event.preventDefault());
  form.addEventListener('change', render);
  render();
}
