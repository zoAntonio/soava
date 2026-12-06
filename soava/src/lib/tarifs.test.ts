// Lancer : node --test src/lib/tarifs.test.ts
import assert from "node:assert/strict";
import { test } from "node:test";
import { estimer, PAYS, zoneDe } from "./tarifs.ts";

test("le poids réel l'emporte quand il dépasse le poids volumétrique", () => {
  const e = estimer({ zone: 1, poids: 10, longueur: 10, largeur: 10, hauteur: 10 });
  assert.equal(e.facture, 10);
  // 700 000 transport + 336 000 carburant + 265 000 marge
  assert.equal(e.total, 1_301_000);
});

test("le poids volumétrique l'emporte pour un colis léger et encombrant", () => {
  const e = estimer({ zone: 8, poids: 2, longueur: 50, largeur: 40, hauteur: 30 });
  assert.equal(e.facture, 12);
  assert.equal(e.total, Math.ceil((140000 * 12 * 1.48 + 105000 + 12 * 16000) / 100) * 100);
});

test("zones du fichier Excel", () => {
  assert.equal(PAYS.length, 233);
  assert.equal(zoneDe("FR"), 2);
  assert.equal(zoneDe("CA"), 4);
  assert.equal(zoneDe("MG"), undefined);
});
