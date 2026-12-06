// Grille tarifaire des envois (Soava Express). Source : docs/calculateur.html
// et docs/Zone_Nopat Madagascar.xlsx (pays → zone DHL). Seul fichier à modifier
// pour changer les prix. Montants en ariary (Ar).

export type Zone = 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8;

/** Prix transport par kg facturé, selon la zone. */
export const TARIF_KG: Record<Zone, number> = {
  1: 70000, 2: 75000, 3: 79000, 4: 90000, 5: 100000, 6: 110000, 7: 120000, 8: 140000,
};
export const SURCHARGE_CARBURANT = 0.48;
const MARGE_FIXE = 105000;
const MARGE_KG = 16000;
/** Diviseur volumétrique DHL : L × l × h (cm) / 5000 = kg. */
const DIVISEUR_VOLUME = 5000;

/** [code ISO, nom, zone], trié par nom. */
export const PAYS: [string, string, Zone][] = [
  ["AF", "Afghanistan", 8], ["ZA", "Afrique du Sud", 2], ["AL", "Albanie", 7], ["DZ", "Algérie", 6],
  ["DE", "Allemagne", 3], ["AD", "Andorre", 3], ["AO", "Angola", 6], ["AI", "Anguilla C.B.", 8],
  ["AG", "Antigua", 8], ["SA", "Arabie Saoudite", 7], ["AR", "Argentine", 8], ["AM", "Arménie", 7],
  ["AW", "Aruba", 8], ["AU", "Australie", 8], ["AT", "Autriche", 3], ["AZ", "Azerbaijan", 7], ["BS", "Bahamas", 8],
  ["BH", "Bahrein", 7], ["BD", "Bangladesh", 8], ["BB", "Barbades", 8], ["BE", "Belgique", 3], ["BZ", "Belize", 8],
  ["BJ", "Bénin", 6], ["BM", "Bermudes", 8], ["BT", "Bhoutan", 8], ["BY", "Bielorussie", 7],
  ["MM", "Birmanie (Myanmar)", 8], ["BO", "Bolivie", 8], ["XB", "Bonaire", 8], ["BA", "Bosnie Herzegovine", 7],
  ["BW", "Botswana", 6], ["BR", "Brésil", 8], ["BN", "Brunei", 8], ["BG", "Bulgarie", 7], ["BF", "Burkina Faso", 6],
  ["BI", "Burundi", 6], ["KH", "Cambodge", 8], ["CM", "Cameroun", 6], ["CA", "Canada", 4], ["IC", "Canaries", 6],
  ["CV", "Cap Vert (îles)", 6], ["KY", "Cayman (îles)", 8], ["CF", "Centrafrique", 6], ["CL", "Chili", 8],
  ["CN", "Chine", 5], ["CY", "Chypre", 7], ["CO", "Colombie", 8], ["KM", "Comores", 1], ["CG", "Congo", 6],
  ["CD", "Congo (Rép.D.)", 6], ["CK", "Cook (îles)", 8], ["KP", "Corée du Nord", 8], ["KR", "Corée du Sud", 6],
  ["CR", "Costa Rica", 8], ["CI", "Côte d'Ivoire", 6], ["HR", "Croatie", 7], ["CU", "Cuba", 8], ["XC", "Curaçao", 8],
  ["DK", "Danemark", 3], ["DJ", "Djibouti", 6], ["DO", "Dominicaine (Rép)", 8], ["DM", "Dominique (île)", 8],
  ["EG", "Egypte", 6], ["SV", "El Salvador", 8], ["AE", "Emirats Arabes Unis", 6], ["EC", "Equateur", 8],
  ["ER", "Erythrée", 6], ["ES", "Espagne", 3], ["EE", "Estonie", 7], ["SZ", "Eswatini", 6], ["US", "Etats-Unis", 4],
  ["ET", "Ethiopie", 6], ["FK", "Falklands (îles)", 7], ["FO", "Feroé (îles)", 7], ["FJ", "Fidji (îles)", 8],
  ["FI", "Finlande", 3], ["FR", "France", 2], ["GA", "Gabon", 6], ["GM", "Gambie", 6], ["GE", "Géorgie", 7],
  ["GH", "Ghana", 6], ["GI", "Gibraltar", 3], ["GB", "Grande Bretagne", 3], ["GR", "Grece", 7],
  ["GD", "Grenade (île)", 8], ["GL", "Groenland", 7], ["GP", "Guadeloupe", 8], ["GU", "Guam (île)", 8],
  ["GT", "Guatemala", 8], ["GG", "Guernesey", 7], ["GW", "Guinée Bissau", 6], ["GQ", "Guinée Equatoriale", 6],
  ["GN", "Guinée République", 6], ["GY", "Guyana", 8], ["GF", "Guyane Française", 8], ["HT", "Haïti", 8],
  ["HN", "Honduras", 8], ["HK", "Hong Kong SAR China", 5], ["HU", "Hongrie", 7], ["IN", "Inde", 6],
  ["ID", "Indonésie", 6], ["IQ", "Irak", 7], ["IR", "Iran", 8], ["IE", "Irlande", 3], ["IS", "Islande", 3],
  ["IL", "Israël", 7], ["IT", "Italie", 3], ["JM", "Jamaïque", 8], ["JP", "Japon", 6], ["JE", "Jersey", 7],
  ["JO", "Jordanie", 7], ["KZ", "Kazakhstan", 7], ["KE", "Kenya", 2], ["KG", "Kirghizistan", 7],
  ["KI", "Kiribati (Rép)", 8], ["KV", "Kosovo", 8], ["KW", "Koweit", 7], ["LA", "Laos", 8], ["LS", "Lesotho", 6],
  ["LV", "Lettonie", 7], ["LB", "Liban", 7], ["LR", "Libéria", 6], ["LY", "Libye", 8], ["LI", "Liechtenstein", 3],
  ["LT", "Lithuanie", 7], ["LU", "Luxembourg", 3], ["MO", "Macao", 8], ["MK", "Macédoine Du Nord", 7],
  ["MY", "Malaisie", 6], ["MW", "Malawi", 6], ["MV", "Maldives", 8], ["ML", "Mali", 6], ["MT", "Malte", 3],
  ["MA", "Maroc", 6], ["MH", "Marshall (île)", 8], ["MQ", "Martinique", 8], ["MU", "Maurice (île)", 1],
  ["MR", "Mauritanie", 6], ["YT", "Mayotte (île)", 2], ["MX", "Mexique", 8], ["FM", "Micronésie, Etats fédérés", 8],
  ["MD", "Moldavie", 7], ["MC", "Monaco", 2], ["MN", "Mongolie", 8], ["ME", "Monténégro", 7],
  ["MS", "Montserrat", 8], ["MZ", "Mozambique", 6], ["MP", "N. Marianne (îles)", 8], ["NA", "Namibie", 6],
  ["NR", "Nauru", 8], ["NP", "Népal", 8], ["XN", "Nevis", 8], ["NI", "Nicaragua", 8], ["NE", "Niger", 6],
  ["NG", "Nigeria", 6], ["NU", "Niue (île)", 8], ["NC", "Nlle Calédonie", 8], ["NZ", "Nlle Zélande", 8],
  ["NO", "Norvège", 3], ["OM", "Oman", 7], ["UG", "Ouganda", 6], ["UZ", "Ouzbekistan", 7], ["PK", "Pakistan", 8],
  ["PW", "Palaos", 8], ["PA", "Panama", 8], ["PG", "Papouasie Nlle Guinée", 8], ["PY", "Paraguay", 8],
  ["NL", "Pays-Bas", 3], ["PE", "Pérou", 8], ["PH", "Philippines", 6], ["PL", "Pologne", 7], ["PF", "Polynésie", 8],
  ["PR", "Porto Rico", 8], ["PT", "Portugal", 3], ["QA", "Qatar", 7], ["RE", "Réunion", 1], ["RO", "Roumanie", 7],
  ["RU", "Russie", 8], ["RW", "Rwanda", 6], ["SH", "Sainte Hélène", 8], ["SB", "Salomon (îles)", 8],
  ["WS", "Samoa", 8], ["AS", "Samoa Américaines", 8], ["SM", "San Marino", 8], ["ST", "Sao Tomé et Principe", 6],
  ["SN", "Sénégal", 6], ["RS", "Serbie", 7], ["SC", "Seychelles", 2], ["SL", "Sierra Leone", 6],
  ["SG", "Singapour", 6], ["SK", "Slovaquie (Rép)", 7], ["SI", "Slovénie", 7], ["SO", "Somalie", 6],
  ["XS", "Somaliland (Rép)", 6], ["SD", "Soudan", 6], ["LK", "Sri Lanka", 8], ["XY", "St Barthélémy", 8],
  ["XE", "St Eustache", 8], ["KN", "St Kitts", 8], ["XM", "St Martin", 8], ["VC", "St Vincent", 8],
  ["LC", "Ste Lucie", 8], ["SS", "Sud Soudan", 6], ["SE", "Suède", 3], ["CH", "Suisse", 3], ["SR", "Surinam", 8],
  ["SY", "Syrie", 8], ["TJ", "Tadjikistan", 7], ["TW", "Taïwan", 5], ["TZ", "Tanzanie", 6], ["TD", "Tchad", 6],
  ["CZ", "Tchèque (Rép)", 3], ["TH", "Thaïlande", 6], ["TL", "Timor Oriental", 6], ["TG", "Togo", 6],
  ["TO", "Tonga", 8], ["TT", "Trinité et Tobago", 8], ["TN", "Tunisie", 6], ["TM", "Turkmenistan", 7],
  ["TC", "Turks et Caicos (île)", 8], ["TR", "Turquie", 7], ["TV", "Tuvalu", 8], ["UA", "Ukraine", 8],
  ["UY", "Uruguay", 8], ["VU", "Vanuatu", 8], ["VA", "Vatican", 3], ["VE", "Vénézuela", 8],
  ["VG", "Vierges UK (îles)", 8], ["VI", "Vierges US (îles)", 8], ["VN", "Vietnam", 8], ["YE", "Yemen", 8],
  ["ZM", "Zambie", 6], ["ZW", "Zimbabwe", 6],
];

export const zoneDe = (code: string) => PAYS.find((p) => p[0] === code)?.[2];

export type Mesures = { zone: Zone; poids: number; longueur: number; largeur: number; hauteur: number };

// shortcut: le poids facturé n'est pas arrondi au 0,5 kg comme chez DHL (comme la maquette) ; à revoir avec la vraie grille.
export function estimer({ zone, poids, longueur, largeur, hauteur }: Mesures) {
  const volumetrique = (longueur * largeur * hauteur) / DIVISEUR_VOLUME;
  const facture = Math.max(poids, volumetrique);
  const transport = TARIF_KG[zone] * facture;
  const carburant = transport * SURCHARGE_CARBURANT;
  const marge = MARGE_FIXE + facture * MARGE_KG;
  // Le total est arrondi à la centaine d'ariary supérieure.
  const total = Math.ceil((transport + carburant + marge) / 100) * 100;
  return { volumetrique, facture, transport, carburant, marge, total };
}
