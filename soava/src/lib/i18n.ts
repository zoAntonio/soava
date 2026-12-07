import type { Metadata } from "next";

export type Lang = "fr" | "en";
export type Route = "home" | "about" | "contact" | "devis" | "confidentialite";

type Item = { title: string; text: string };
type PageMeta = { title: string; description: string };

export type Dict = {
  htmlLang: string;
  locale: string;
  meta: Record<Route, PageMeta>;
  skip: string;
  nav: { poles: string; about: string; contact: string; devis: string; suivi: string };
  menuOpen: string;
  switchLabel: string;
  cta: { divisions: string; contact: string; devis: string; learnMore: string };
  hero: { eyebrow: string; title: string; text: string; featured: string; tag: string; featuredText: string };
  about: {
    eyebrow: string;
    title: string;
    text: string;
    badge: string;
    storyEyebrow: string;
    storyTitle: string;
    vision: string;
    visionText: string;
    mission: string;
    missionText: string;
    dna: string;
    dnaText: string;
  };
  values: { eyebrow: string; eyebrowHome: string; title: string; items: Item[] };
  divisions: { eyebrow: string; title: string; items: Item[] };
  band: { title: string; text: string; button: string };
  contactPage: {
    title: string;
    subtitle: string;
    text: string;
    locations: string;
    offices: string;
    qrTitle: string;
    qrText: string;
    qrAlt: string;
    qrDownload: string;
  };
  devis: Record<"title" | "text" | "pays" | "choisirPays" | "poids" | "longueur" | "largeur" | "hauteur" | "calculer" | "resultat" | "poidsReel" | "poidsVolumetrique" | "poidsFacture" | "total" | "note" | "demander" | "coordonnees" | "nom" | "courriel" | "telephone" | "envoyer" | "envoi" | "merci" | "erreur" | "erreurLimite" | "erreurRobot" | "suiviTitre" | "suiviTexte" | "suiviChamp" | "suiviBouton" | "destinataire" | "destNom" | "destTelephone" | "destRue" | "destVille" | "destCode" | "articles" | "articleDesc" | "articleQte" | "articleValeur" | "articleAjouter" | "articleRetirer" | "articleAide" | "motif" | "motifChoisir" | "motifCadeau" | "motifPersonnel" | "motifVente" | "interdit" | "remarque" | "bureaux" | "delai" | "etape" | "sur" | "continuer" | "retourEtape" | "verifier" | "recapTitre" | "recapTexte" | "modifier" | "confirmer" | "valeurTotale" | "confidentialiteLien" | "confidentialiteTexte", string>;
  footer: { tagline: string; offices: string; navigate: string; rights: string; privacy: string };
  logoAlt: string;
};

export const dict: Record<Lang, Dict> = {
  fr: {
    htmlLang: "fr",
    locale: "fr_CA",
    meta: {
      home: {
        title: "Soava Group : une entreprise canadienne à ambition mondiale",
        description:
          "Soava Group, entreprise fondée et basée en Ontario, réunit logistique et livraison express, agroalimentaire et superfoods, mines et ressources stratégiques.",
      },
      about: {
        title: "À propos | Soava Group",
        description:
          "Notre vision, notre mission et nos valeurs : rigueur, fiabilité et engagement total envers le service client.",
      },
      contact: {
        title: "Contact | Soava Group",
        description: "Écrivez à Soava Group ou appelez l'un de nos bureaux : Ottawa, Montréal ou Québec.",
      },
      devis: {
        title: "Estimer le prix d'un envoi | Soava Express",
        description: "Calculez en quelques secondes le prix de votre colis ou de vos bagages, puis demandez votre devis.",
      },
      confidentialite: {
        title: "Politique de confidentialité | Soava Group",
        description: "Les renseignements que Soava recueille, pourquoi, et comment exercer vos droits (LPRPDE et Loi 25).",
      },
    },
    skip: "Aller au contenu",
    nav: { poles: "Pôles d'activités", about: "À propos", contact: "Contact", devis: "Devis", suivi: "Suivre un colis" },
    menuOpen: "Ouvrir le menu",
    switchLabel: "Changer la langue",
    cta: { divisions: "Nos pôles d'activités", contact: "Nous contacter", devis: "Obtenir un devis", learnMore: "En savoir plus" },
    hero: {
      eyebrow: "Soava Group · Beyond Borders",
      title: "Une entreprise canadienne portée par une ambition mondiale",
      text: "Fondé et basé en Ontario, Soava Group s'appuie sur une orientation commerciale internationale, avec rigueur, fiabilité et un souci total du service client.",
      featured: "Soava Express",
      tag: "Pôle d'activité",
      featuredText:
        "Envoi rapide et sécurisé de colis internationaux, fret et solutions de messagerie reliant l'Amérique du Nord, l'Afrique et les grands carrefours commerciaux.",
    },
    about: {
      eyebrow: "Notre entreprise",
      title: "Une entreprise canadienne portée par une ambition mondiale",
      text: "Fondé et basé en Ontario, Soava Group déploie une ambition mondiale fondée sur la rigueur, la fiabilité et un engagement total envers le service client.",
      badge: "Fondé en Ontario",
      storyEyebrow: "Notre vision et notre mission",
      storyTitle: "Pourquoi nous existons",
      vision: "Notre vision",
      visionText:
        "Figurer parmi les entreprises de services les plus reconnues pour la satisfaction durable de leurs partenaires et clients, en les accompagnant vers la croissance, l'épanouissement et la longévité.",
      mission: "Notre mission",
      missionText:
        "Contribuer à la fluidité des transactions, des mouvements et des échanges mondiaux en facilitant les services d'expédition et de livraison express, en rendant accessibles des produits et superfoods d'exception pour une vie longue et saine, et en améliorant continuellement la qualité de nos services haut de gamme.",
      dna: "Notre ADN",
      dnaText:
        "Ancré au Canada avec une orientation commerciale internationale, Soava Group déploie une ambition mondiale fondée sur la rigueur, la fiabilité et un engagement total envers le service client.",
    },
    values: {
      eyebrow: "Ce qui nous guide",
      eyebrowHome: "Nos valeurs",
      title: "Nos valeurs fondamentales",
      items: [
        {
          title: "Respect et intégrité",
          text: "Nous bâtissons des relations durables fondées sur l'éthique, la transparence, le respect des engagements et la confiance mutuelle avec nos clients, partenaires et communautés.",
        },
        {
          title: "Service excellent en amélioration continue",
          text: "L'excellence opérationnelle est notre standard. Nous innovons et perfectionnons chaque jour nos processus pour offrir une qualité de service supérieure et irréprochable.",
        },
        {
          title: "Valorisation",
          text: "Nous révélons et maximisons le potentiel de chaque produit, ressource et collaboration afin de générer une valeur ajoutée durable pour nos partenaires et consommateurs.",
        },
        {
          title: "Expérience",
          text: "Nous mettons notre savoir-faire terrain et notre maîtrise des échanges internationaux au service d'une expérience client fluide, rassurante et mémorable à chaque étape.",
        },
      ],
    },
    divisions: {
      eyebrow: "Pôles d'activités",
      title: "Des pôles intégrés au service des marchés internationaux",
      items: [
        {
          title: "Logistique et livraison express",
          text: "Envoi rapide et sécurisé de colis internationaux, fret et solutions de messagerie reliant l'Amérique du Nord, l'Afrique et les grands carrefours commerciaux.",
        },
        {
          title: "Agroalimentaire et superfoods",
          text: "Sélection, valorisation et exportation de superfoods riches en nutriments et de denrées agroalimentaires d'exception favorisant la santé et la longévité.",
        },
        {
          title: "Mines et ressources stratégiques",
          text: "Développement responsable et négoce international de ressources minières dans le respect strict des normes environnementales, sociales et de gouvernance.",
        },
      ],
    },
    band: {
      title: "Parlons de votre projet",
      text: "Écrivez-nous ou appelez le bureau le plus proche de vous.",
      button: "Nous contacter",
    },
    contactPage: {
      title: "Contactez-nous",
      subtitle: "Démarrons la conversation.",
      text: "Pour un envoi, un partenariat ou une question sur nos pôles d'activités, écrivez-nous ou appelez le bureau le plus proche de vous.",
      locations: "Nos bureaux",
      offices: "Bureaux",
      qrTitle: "Retrouvez-nous plus tard",
      qrText: "Scannez ce code avec votre téléphone pour enregistrer le site.",
      qrAlt: "QR code vers le site Soava",
      qrDownload: "Télécharger le QR code",
    },
    devis: {
      title: "Estimez le prix de votre envoi",
      text: "Indiquez ce que vous envoyez : le prix s'affiche tout de suite. S'il vous convient, demandez votre devis et nous vous confirmons le prix final par courriel.",
      pays: "Pays de destination",
      choisirPays: "Choisir un pays",
      poids: "Poids (kg)",
      longueur: "Longueur (cm)",
      largeur: "Largeur (cm)",
      hauteur: "Hauteur (cm)",
      calculer: "Calculer le prix",
      resultat: "Votre estimation",
      poidsReel: "Poids réel",
      poidsVolumetrique: "Poids volumétrique",
      poidsFacture: "Poids facturé",
      total: "Prix estimé",
      note: "Prix indicatif, transport et surcharge carburant compris. Le prix final vous est confirmé après vérification du colis.",
      demander: "Demander mon devis",
      coordonnees: "Vos coordonnées",
      nom: "Nom complet",
      courriel: "Courriel",
      telephone: "Téléphone",
      envoyer: "Envoyer ma demande",
      envoi: "Envoi…",
      merci: "Demande envoyée. Nous vérifions votre envoi et vous répondons par courriel avec le prix final.",
      erreur: "L'envoi a échoué. Réessayez, ou écrivez-nous directement.",
      erreurLimite: "Trop de demandes en peu de temps. Patientez environ une heure avant de réessayer, ou écrivez-nous directement.",
      erreurRobot: "La vérification anti-robot a échoué. Rechargez la page puis réessayez.",
      suiviTitre: "Votre colis est déjà parti ?",
      suiviTexte: "Nos envois passent par DHL : suivez votre colis sur leur site avec votre numéro de suivi.",
      suiviChamp: "Numéro de suivi DHL",
      suiviBouton: "Suivre sur DHL",
      destinataire: "Personne qui reçoit le colis",
      destNom: "Nom du destinataire",
      destTelephone: "Téléphone du destinataire",
      destRue: "Adresse (numéro et rue)",
      destVille: "Ville",
      destCode: "Quartier ou code postal",
      articles: "Contenu du colis",
      articleDesc: "Description précise",
      articleQte: "Quantité",
      articleValeur: "Valeur unitaire (CAD)",
      articleAjouter: "Ajouter un article",
      articleRetirer: "Retirer",
      articleAide: "Soyez précis : « vêtements en coton », pas « divers ». La douane l'exige.",
      motif: "Motif de l'envoi",
      motifChoisir: "Choisir un motif",
      motifCadeau: "Cadeau",
      motifPersonnel: "Effets personnels",
      motifVente: "Marchandise vendue",
      interdit: "Je confirme que le colis ne contient aucun article interdit (produits dangereux, argent, armes, etc.).",
      remarque: "Remarque (facultatif)",
      bureaux: "Apportez votre colis à l'un de nos bureaux :",
      delai: "Délai de livraison : 8 à 9 jours ouvrables.",
      etape: "Étape",
      sur: "sur",
      continuer: "Continuer",
      retourEtape: "Retour",
      verifier: "Vérifier ma demande",
      recapTitre: "Vérifiez votre demande",
      recapTexte: "Relisez bien ces informations. Une fois confirmées, elles sont transmises à notre équipe.",
      modifier: "Modifier",
      confirmer: "Confirmer et envoyer",
      valeurTotale: "Valeur totale déclarée",
      confidentialiteTexte: "Ces informations sont utilisées uniquement pour traiter votre demande, selon notre ",
      confidentialiteLien: "politique de confidentialité",
    },
    footer: {
      tagline: "Soava Group, fondé et basé en Ontario, tourné vers le monde.",
      offices: "Bureaux",
      navigate: "Navigation",
      rights: "Tous droits réservés.",
      privacy: "Politique de confidentialité",
    },
    logoAlt: "Soava Global Logistics Inc., Beyond Borders",
  },
  en: {
    htmlLang: "en",
    locale: "en_CA",
    meta: {
      home: {
        title: "Soava Group: a Canadian enterprise driven by global ambition",
        description:
          "Soava Group, a company founded and based in Ontario, brings together express logistics and delivery, agri-food and superfoods, mining and strategic resources.",
      },
      about: {
        title: "About | Soava Group",
        description:
          "Our vision, our mission and our values: rigor, reliability and an unwavering commitment to customer service.",
      },
      contact: {
        title: "Contact | Soava Group",
        description: "Write to Soava Group or call one of our offices: Ottawa, Montréal or Québec.",
      },
      devis: {
        title: "Estimate your shipping price | Soava Express",
        description: "Get the price of your parcel or luggage in seconds, then request your quote.",
      },
      confidentialite: {
        title: "Privacy policy | Soava Group",
        description: "What information Soava collects, why, and how to exercise your rights (PIPEDA and Law 25).",
      },
    },
    skip: "Skip to content",
    nav: { poles: "Divisions", about: "About", contact: "Contact", devis: "Get a quote", suivi: "Track a parcel" },
    menuOpen: "Open menu",
    switchLabel: "Change language",
    cta: { divisions: "Our divisions", contact: "Contact us", devis: "Get a quote", learnMore: "Learn more" },
    hero: {
      eyebrow: "Soava Group · Beyond Borders",
      title: "A Canadian Enterprise Driven by Global Ambition",
      text: "Founded and based in Ontario, Soava Group builds on a strong international business orientation, with rigor, reliability and a full commitment to customer service.",
      featured: "Soava Express",
      tag: "Division",
      featuredText:
        "Fast, secure international parcel shipping, freight, and courier solutions connecting North America, Africa, and major global trade hubs.",
    },
    about: {
      eyebrow: "Our company",
      title: "A Canadian Enterprise Driven by Global Ambition",
      text: "Founded and based in Ontario, Soava Group combines global commercial ambition with an unwavering commitment to customer service.",
      badge: "Founded in Ontario",
      storyEyebrow: "Our vision and mission",
      storyTitle: "Why we exist",
      vision: "Our vision",
      visionText:
        "To stand among the leading service enterprises renowned for delighting partners and customers, accompanying them toward sustainable growth, fulfillment, and a long, prosperous life.",
      mission: "Our mission",
      missionText:
        "To power global transactions, movement, and exchange by streamlining express shipping and delivery services, expanding access to exceptional goods and superfoods for lasting vitality, and continuously elevating our high-end service standards.",
      dna: "Our DNA",
      dnaText:
        "Grounded in our Canadian identity with a strong international business orientation, Soava Group combines global commercial ambition with an unwavering commitment to customer service.",
    },
    values: {
      eyebrow: "What guides us",
      eyebrowHome: "Our values",
      title: "Our core values",
      items: [
        {
          title: "Respect and integrity",
          text: "We build lasting relationships anchored in ethics, transparency, honored commitments, and mutual trust with every client, partner, and community.",
        },
        {
          title: "Service excellence and continuous improvement",
          text: "Operational excellence is our baseline. We innovate and refine our processes every day to deliver superior, seamless service quality.",
        },
        {
          title: "Value creation",
          text: "We unlock and maximize the potential of every product, resource, and partnership to generate lasting added value for clients and stakeholders.",
        },
        {
          title: "Experience",
          text: "We leverage our hands-on expertise and international trade mastery to deliver a smooth, reassuring, and memorable experience at every touchpoint.",
        },
      ],
    },
    divisions: {
      eyebrow: "Divisions",
      title: "Integrated divisions serving international markets",
      items: [
        {
          title: "Express logistics and delivery",
          text: "Fast, secure international parcel shipping, freight, and courier solutions connecting North America, Africa, and major global trade hubs.",
        },
        {
          title: "Agri-food and superfoods",
          text: "Sourcing, value-added processing, and export of nutrient-dense superfoods and premium agricultural goods promoting health and longevity.",
        },
        {
          title: "Mining and strategic resources",
          text: "Responsible development and international trade of strategic mineral resources adhering to strict environmental, social, and governance standards.",
        },
      ],
    },
    band: {
      title: "Let's talk about your project",
      text: "Write to us or call the office closest to you.",
      button: "Contact us",
    },
    contactPage: {
      title: "Get in touch",
      subtitle: "Let's start a conversation.",
      text: "For a shipment, a partnership or a question about our divisions, write to us or call the office closest to you.",
      locations: "Our locations",
      offices: "Offices",
      qrTitle: "Find us later",
      qrText: "Scan this code with your phone to save the site.",
      qrAlt: "QR code to the Soava website",
      qrDownload: "Download the QR code",
    },
    devis: {
      title: "Estimate your shipping price",
      text: "Tell us what you are sending and the price shows right away. If it suits you, request your quote and we will confirm the final price by email.",
      pays: "Destination country",
      choisirPays: "Choose a country",
      poids: "Weight (kg)",
      longueur: "Length (cm)",
      largeur: "Width (cm)",
      hauteur: "Height (cm)",
      calculer: "Calculate the price",
      resultat: "Your estimate",
      poidsReel: "Actual weight",
      poidsVolumetrique: "Volumetric weight",
      poidsFacture: "Billed weight",
      total: "Estimated price",
      note: "Indicative price, transport and fuel surcharge included. We confirm the final price after checking your shipment.",
      demander: "Request my quote",
      coordonnees: "Your details",
      nom: "Full name",
      courriel: "Email",
      telephone: "Phone",
      envoyer: "Send my request",
      envoi: "Sending…",
      merci: "Request sent. We will check your shipment and email you the final price.",
      erreur: "Sending failed. Try again, or write to us directly.",
      erreurLimite: "Too many requests in a short time. Please wait about an hour before trying again, or write to us directly.",
      erreurRobot: "The anti-robot check failed. Reload the page and try again.",
      suiviTitre: "Already shipped?",
      suiviTexte: "Our shipments go through DHL: track your parcel on their site with your tracking number.",
      suiviChamp: "DHL tracking number",
      suiviBouton: "Track on DHL",
      destinataire: "Person receiving the parcel",
      destNom: "Recipient's name",
      destTelephone: "Recipient's phone",
      destRue: "Address (number and street)",
      destVille: "City",
      destCode: "District or postal code",
      articles: "Parcel contents",
      articleDesc: "Precise description",
      articleQte: "Quantity",
      articleValeur: "Unit value (CAD)",
      articleAjouter: "Add an item",
      articleRetirer: "Remove",
      articleAide: "Be specific: “cotton clothing”, not “misc”. Customs requires it.",
      motif: "Reason for shipping",
      motifChoisir: "Choose a reason",
      motifCadeau: "Gift",
      motifPersonnel: "Personal effects",
      motifVente: "Goods sold",
      interdit: "I confirm the parcel contains no prohibited items (dangerous goods, cash, weapons, etc.).",
      remarque: "Note (optional)",
      bureaux: "Bring your parcel to one of our offices:",
      delai: "Delivery time: 8 to 9 business days.",
      etape: "Step",
      sur: "of",
      continuer: "Continue",
      retourEtape: "Back",
      verifier: "Review my request",
      recapTitre: "Review your request",
      recapTexte: "Please read this carefully. Once confirmed, it is sent to our team.",
      modifier: "Edit",
      confirmer: "Confirm and send",
      valeurTotale: "Total declared value",
      confidentialiteTexte: "This information is used only to process your request, as described in our ",
      confidentialiteLien: "privacy policy",
    },
    footer: {
      tagline: "Soava Group, founded and based in Ontario, facing the world.",
      offices: "Offices",
      navigate: "Navigate",
      rights: "All rights reserved.",
      privacy: "Privacy policy",
    },
    logoAlt: "Soava Global Logistics Inc., Beyond Borders",
  },
};

const paths: Record<Route, string> = { home: "", about: "/about", contact: "/contact", devis: "/devis", confidentialite: "/confidentialite" };

/** Page de suivi DHL : tous les envois Soava passent par DHL. */
export const dhlSuivi = (lang: Lang) => `https://www.dhl.com/ca-${lang}/home/tracking.html`;

export function routeHref(lang: Lang, route: Route, hash = "") {
  const base = lang === "en" ? "/en" : "";
  const p = `${base}${paths[route]}` || "/";
  return `${p}${hash}`;
}

export function pageMetadata(lang: Lang, route: Route): Metadata {
  const t = dict[lang];
  const { title, description } = t.meta[route];
  return {
    title,
    description,
    openGraph: { title, description, locale: t.locale },
  };
}
