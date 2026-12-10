/*
 * Măsurarea vizitelor (Google Analytics): doar dacă în admin e trecut un ID și doar după acordul pentru
 * cookie-urile de analiză. Se încarcă după pagină, deci nu o ține în loc.
 */
const id = document.documentElement.dataset.analytics;

function start() {
  if (!id || window.gtag || !window.boosterConsent?.get()?.analytics) return;
  window.dataLayer = window.dataLayer || [];
  window.gtag = function gtag() {
    window.dataLayer.push(arguments);
  };
  window.gtag('js', new Date());
  window.gtag('config', id, { anonymize_ip: true });
  const script = document.createElement('script');
  script.async = true;
  script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`;
  document.head.append(script);
}

start();
document.addEventListener('booster:consent', start);
