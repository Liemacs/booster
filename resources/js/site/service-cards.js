/* Evantaiul cu servicii (Bounce Cards, ReactBits), cu pozițiile și înclinările din machetă. */
import { createBounceCards } from './bounce-cards.js';

// Serviciile (648:192): centrele cardurilor față de mijlocul grupului de
// 1401 × 534 px și înclinările lor, din machetă. Sub 900 px stau pe un rând.
const SERVICE_CARDS = {
  width: 1401,
  minWidth: 900,
  slots: [
    { x: -506.24, y: -27.12, rotate: 8.34 },
    { x: -248.4, y: 35.42, rotate: -12.2 },
    { x: 1.4, y: -27.12, rotate: 10.35 },
    { x: 255.22, y: -27.12, rotate: -16.21 },
    { x: 510.2, y: 15.98, rotate: 6.96 }
  ]
};

export const initServiceCards = element => createBounceCards(element, SERVICE_CARDS);
