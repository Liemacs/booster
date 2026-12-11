/*
 * Măsurarea vizitelor, doar după acordul din bannerul de cookie-uri, încărcată după pagină:
 *   - Google Analytics (ID G-… din admin): după acordul pentru analiză;
 *   - Google Tag Manager (ID GTM-… din admin): după acordul pentru analiză sau marketing. Înainte de
 *     container pleacă alegerea vizitatorului (Consent Mode v2), ca etichetele din el s-o respecte;
 *     o alegere schimbată mai târziu se transmite tot așa.
 */
const analyticsId = document.documentElement.dataset.analytics;
const gtmId = document.documentElement.dataset.gtm;

window.dataLayer = window.dataLayer || [];
function gtag() {
  window.dataLayer.push(arguments);
}

const consent = () => window.boosterConsent?.get() ?? {};

/** Alegerea din banner, în termenii Consent Mode. */
const consentState = choice => ({
  analytics_storage: choice.analytics ? 'granted' : 'denied',
  ad_storage: choice.marketing ? 'granted' : 'denied',
  ad_user_data: choice.marketing ? 'granted' : 'denied',
  ad_personalization: choice.marketing ? 'granted' : 'denied',
  functionality_storage: choice.preferences ? 'granted' : 'denied',
  personalization_storage: choice.preferences ? 'granted' : 'denied',
  security_storage: 'granted',
});

let consentSent = false;
let analyticsStarted = false;
let gtmStarted = false;

function load(src) {
  const script = document.createElement('script');
  script.async = true;
  script.src = src;
  document.head.append(script);
}

function start() {
  const choice = consent();

  // Alegerea pleacă înaintea oricărui script Google; după aceea, doar schimbările ei.
  if (!consentSent) {
    gtag('consent', 'default', consentState({}));
    consentSent = true;
  }
  gtag('consent', 'update', consentState(choice));

  if (analyticsId && !analyticsStarted && choice.analytics) {
    analyticsStarted = true;
    window.gtag = gtag;
    gtag('js', new Date());
    gtag('config', analyticsId, { anonymize_ip: true });
    load(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(analyticsId)}`);
  }

  if (gtmId && !gtmStarted && (choice.analytics || choice.marketing)) {
    gtmStarted = true;
    window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
    load(`https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(gtmId)}`);
  }
}

if (analyticsId || gtmId) {
  start();
  document.addEventListener('booster:consent', start);
}
