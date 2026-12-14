import type { Metadata } from "next";

export type Lang = "fr" | "en";
export type Route = "home" | "about" | "contact" | "devis" | "confidentialite" | "suivi" | "merci" | "annule";

type Item = { title: string; text: string; badge?: string };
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
  devis: Record<"title" | "text" | "poids" | "longueur" | "largeur" | "hauteur" | "calculer" | "resultat" | "poidsReel" | "poidsVolumetrique" | "poidsFacture" | "total" | "note" | "demander" | "coordonnees" | "nom" | "courriel" | "telephone" | "envoyer" | "envoi" | "merci" | "erreur" | "erreurLimite" | "erreurRobot" | "destinataire" | "destNom" | "destTelephone" | "destRue" | "destVille" | "destCode" | "articles" | "articleDesc" | "articleQte" | "articleValeur" | "articleAjouter" | "articleRetirer" | "articleAide" | "motif" | "motifChoisir" | "motifCadeau" | "motifPersonnel" | "motifVente" | "remarque" | "delai" | "etape" | "sur" | "continuer" | "retourEtape" | "verifier" | "recapTitre" | "recapTexte" | "modifier" | "confirmer" | "valeurTotale" | "confidentialiteLien" | "confidentialiteTexte" | "expRue" | "expVille" | "expProvince" | "expCodePostal" | "adresseAide" | "preuves" | "preuvesAide" | "photoMetre" | "photoBalance" | "aideMetre" | "aideBalance" | "retirerPhoto" | "poidsPhoto" | "photoErreur" | "avertissement" | "voirSuivi" | "verifierCourriel" | "expAppartement" | "expAcces" | "expAccesAide" | "photosEnvoyer" | "photosEnvoi" | "photosMerci" | "photosEchec", string>;
  suivi: { title: string; text: string; champ: string; courriel: string; bouton: string; introuvable: string; erreur: string; etapes: string; statuts: Record<string, string>; details: Record<string, string> };
  paiement: { merciTitre: string; merciTexte: string; suivre: string; annuleTitre: string; annuleTexte: string; accueil: string; verifTitre: string; verifTexte: string; attenteTitre: string; attenteTexte: string };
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
        description: "Écrivez à Soava Group ou appelez notre bureau d'Ottawa.",
      },
      devis: {
        title: "Estimer le prix d'un envoi | Soava Express",
        description: "Calculez en quelques secondes le prix de votre colis ou de vos bagages, puis demandez votre devis.",
      },
      suivi: { title: "Suivre mon colis | Soava Express", description: "Suivez votre colis avec votre numéro Soava." },
      merci: { title: "Paiement reçu | Soava Express", description: "Votre colis sera ramassé dans les prochains jours." },
      annule: { title: "Paiement annulé | Soava Express", description: "Votre paiement n'a pas été effectué." },
      confidentialite: {
        title: "Politique de confidentialité | Soava Group",
        description: "Les renseignements que Soava recueille, pourquoi, et comment exercer vos droits (LPRPDE et Loi 25).",
      },
    },
    skip: "Aller au contenu",
    nav: { poles: "Pôles d'activités", about: "À propos", contact: "Contact", devis: "Commander", suivi: "Suivre un colis" },
    menuOpen: "Ouvrir le menu",
    switchLabel: "Changer la langue",
    cta: { divisions: "Nos pôles d'activités", contact: "Nous contacter", devis: "Passer ma commande", learnMore: "En savoir plus" },
    hero: {
      eyebrow: "Soava Group · Beyond Borders",
      title: "Une entreprise canadienne portée par une ambition mondiale",
      text: "Fondé et basé en Ontario, Soava Group s'appuie sur une orientation commerciale internationale, avec rigueur, fiabilité et un souci total du service client.",
      featured: "Soava Express",
      tag: "Pôle d'activité",
      featuredText:
        "Envoi rapide et sécurisé de colis internationaux, fret et solutions de messagerie du Canada vers Madagascar.",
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
          text: "Envoi rapide et sécurisé de colis internationaux, fret et solutions de messagerie du Canada vers Madagascar.",
        },
        {
          title: "Agroalimentaire et superfoods",
          badge: "Bientôt disponible",
          text: "Sélection, valorisation et exportation de superfoods riches en nutriments et de denrées agroalimentaires d'exception favorisant la santé et la longévité.",
        },
        {
          title: "Mines et ressources stratégiques",
          badge: "Bientôt disponible",
          text: "Développement responsable et négoce international de ressources minières dans le respect strict des normes environnementales, sociales et de gouvernance.",
        },
      ],
    },
    band: {
      title: "Parlons de votre projet",
      text: "Écrivez-nous ou appelez notre bureau d'Ottawa.",
      button: "Nous contacter",
    },
    contactPage: {
      title: "Contactez-nous",
      subtitle: "Démarrons la conversation.",
      text: "Pour un envoi, un partenariat ou une question sur nos pôles d'activités, écrivez-nous ou appelez notre bureau d'Ottawa.",
      locations: "Notre bureau",
      offices: "Bureau",
      qrTitle: "Retrouvez-nous plus tard",
      qrText: "Scannez ce code avec votre téléphone pour enregistrer le site.",
      qrAlt: "QR code vers le site Soava",
      qrDownload: "Télécharger le QR code",
    },
    devis: {
      title: "Estimez le prix de votre envoi",
      text: "Indiquez le poids et la taille de votre colis : le prix s'affiche tout de suite. Passez votre commande et payez en ligne. Vous recevez votre bordereau, vous nous envoyez les photos du colis, puis nous fixons la date de ramassage chez vous. Envois du Canada vers Madagascar.",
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
      note: "Prix en dollars canadiens, transport compris. Si le poids ou les dimensions dépassent ce que vous avez déclaré, la différence est à votre charge.",
      demander: "Passer ma commande",
      coordonnees: "Vos coordonnées et adresse de ramassage",
      nom: "Nom complet",
      courriel: "Courriel",
      telephone: "Téléphone",
      envoyer: "Envoyer ma demande",
      envoi: "Envoi…",
      merci: "Commande enregistrée. Votre numéro de colis :",
      erreur: "L'envoi a échoué. Réessayez, ou écrivez-nous directement.",
      erreurLimite: "Trop de demandes en peu de temps. Patientez environ une heure avant de réessayer, ou écrivez-nous directement.",
      erreurRobot: "La vérification anti-robot a échoué. Rechargez la page puis réessayez.",
      destinataire: "Personne qui reçoit le colis",
      destNom: "Nom du destinataire",
      destTelephone: "Téléphone du destinataire",
      destRue: "Adresse (numéro et rue)",
      destVille: "Ville",
      destCode: "Quartier ou code postal",
      articles: "Contenu du colis",
      articleDesc: "Description précise",
      articleQte: "Quantité",
      articleValeur: "Valeur totale du colis (CAD)",
      articleAjouter: "Ajouter un article",
      articleRetirer: "Retirer",
      articleAide: "Soyez précis : « vêtements en coton », pas « divers ». La douane l'exige.",
      motif: "Motif de l'envoi",
      motifChoisir: "Choisir un motif",
      motifCadeau: "Cadeau",
      motifPersonnel: "Effets personnels",
      motifVente: "Marchandise vendue",
      remarque: "Remarque (facultatif)",
      delai: "Délai de livraison : 5 jours ouvrables.",
      etape: "Étape",
      sur: "sur",
      continuer: "Continuer",
      retourEtape: "Retour",
      verifier: "Vérifier ma commande",
      recapTitre: "Vérifiez votre commande",
      recapTexte: "Relisez bien ces informations. Une fois confirmées, vous recevez par courriel le lien pour payer.",
      modifier: "Modifier",
      confirmer: "Confirmer ma commande",
      valeurTotale: "Valeur totale déclarée",
      confidentialiteTexte: "Ces informations sont utilisées uniquement pour traiter votre demande, selon notre ",
      confidentialiteLien: "politique de confidentialité",
      expRue: "Adresse (numéro et rue)",
      expAppartement: "Appartement (facultatif)",
      expAcces: "Code d'accès, sonnette ou notes pour le ramassage (facultatif)",
      expAccesAide: "Tout ce qui aide le chauffeur à vous joindre : code de la porte, nom sur la sonnette, étage.",
      photosEnvoyer: "Envoyer mes photos",
      photosEnvoi: "Envoi des photos…",
      photosMerci: "Photos reçues. Vous recevrez un courriel avec la date de ramassage.",
      photosEchec: "Les photos n'ont pas pu être envoyées. Réessayez.",
      expVille: "Ville",
      expProvince: "Province",
      expCodePostal: "Code postal",
      adresseAide: "L’adresse doit être exacte pour le ramassage du colis.",
      preuves: "Photos de votre colis",
      preuvesAide: "Prenez les photos avec votre bordereau visible sur le colis. Elles doivent être nettes : on doit pouvoir lire le mètre.",
      photoMetre: "Photos du colis avec le mètre (3)",
      photoBalance: "Photo du colis sur la balance",
      aideMetre: "Une photo par côté, le mètre posé contre le colis. Les chiffres doivent être lisibles.",
      aideBalance: "Posez le colis sur la balance. Le poids affiché doit être lisible.",
      retirerPhoto: "Retirer la photo",
      poidsPhoto: "Poids",
      photoErreur: "Cette photo ne peut pas être lue. Choisissez une photo JPEG ou PNG.",
      avertissement: "Attention : si le poids ou les dimensions dépassent ce que vous avez déclaré, la différence est à votre charge.",
      voirSuivi: "Aller à la page de suivi",
      verifierCourriel: "Consultez votre courriel maintenant : vous y trouverez le lien pour payer votre commande, puis suivre votre colis sur la page de suivi avec votre numéro et ce même courriel. Pensez à regarder dans vos courriels indésirables.",
    },
    suivi: {"title":"Suivre mon colis","text":"Entrez le numéro de colis (il commence par SV-) et le courriel utilisé pour la commande.","champ":"Numéro de colis","courriel":"Courriel de la commande","bouton":"Suivre","introuvable":"Aucun colis ne correspond à ce numéro et à ce courriel. Vérifiez-les et réessayez.","erreur":"Le suivi est indisponible pour le moment. Réessayez dans quelques minutes.","etapes":"Étapes de votre colis","statuts":{"en_attente_paiement":"En attente de paiement","paye":"Payé, photos à envoyer","photos_recues":"Photos reçues","ramassage_planifie":"Ramassage planifié","ramasse":"Ramassé","en_transit":"En transit","arrive":"Arrivé à Madagascar","annule":"Annulé","recu":"Demande reçue"},"details":{"en_attente_paiement":"Votre commande est enregistrée. Il reste à la payer avec le lien reçu par courriel.","paye":"Paiement reçu. Dernière étape : envoyez les photos de votre colis avec votre bordereau (reçu par courriel).","photos_recues":"Nous avons vos photos. La date de ramassage vous sera communiquée par courriel.","ramassage_planifie":"Le ramassage de votre colis est prévu le {date}.","ramasse":"Votre colis a été ramassé. Il part bientôt pour Madagascar.","en_transit":"Votre colis est en route vers Madagascar.","arrive":"Votre colis est à Madagascar.","annule":"Cette commande est annulée. Contactez-nous pour toute question."}},
    paiement: {"merciTitre":"Paiement reçu","merciTexte":"Votre colis {numero} est payé. Votre bordereau vous est envoyé par courriel : prenez les photos du colis avec ce bordereau, puis envoyez-les depuis la page de suivi.","suivre":"Suivre mon colis","annuleTitre":"Paiement non effectué","annuleTexte":"Votre commande reste enregistrée. Utilisez le lien reçu par courriel pour la payer.","accueil":"Retour à l'accueil","verifTitre":"Vérification du paiement…","verifTexte":"Nous attendons la confirmation de votre banque. Cela prend quelques secondes : ne fermez pas cette page.","attenteTitre":"Paiement pas encore confirmé","attenteTexte":"Nous n'avons pas encore reçu la confirmation du paiement de la commande {numero}. Si votre carte a été débitée, vous recevrez votre bordereau par courriel dès qu'elle arrivera. Sinon, utilisez le lien de paiement reçu par courriel pour réessayer."},
    footer: {
      tagline: "Soava Group, fondé et basé en Ontario, tourné vers le monde.",
      offices: "Bureau",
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
        description: "Write to Soava Group or call our Ottawa office.",
      },
      devis: {
        title: "Estimate your shipping price | Soava Express",
        description: "Get the price of your parcel or luggage in seconds, then request your quote.",
      },
      suivi: { title: "Track my parcel | Soava Express", description: "Track your parcel with your Soava number." },
      merci: { title: "Payment received | Soava Express", description: "Your parcel will be picked up in the next few days." },
      annule: { title: "Payment cancelled | Soava Express", description: "Your payment was not completed." },
      confidentialite: {
        title: "Privacy policy | Soava Group",
        description: "What information Soava collects, why, and how to exercise your rights (PIPEDA and Law 25).",
      },
    },
    skip: "Skip to content",
    nav: { poles: "Divisions", about: "About", contact: "Contact", devis: "Order", suivi: "Track a parcel" },
    menuOpen: "Open menu",
    switchLabel: "Change language",
    cta: { divisions: "Our divisions", contact: "Contact us", devis: "Place my order", learnMore: "Learn more" },
    hero: {
      eyebrow: "Soava Group · Beyond Borders",
      title: "A Canadian Enterprise Driven by Global Ambition",
      text: "Founded and based in Ontario, Soava Group builds on a strong international business orientation, with rigor, reliability and a full commitment to customer service.",
      featured: "Soava Express",
      tag: "Division",
      featuredText:
        "Fast, secure international parcel shipping, freight, and courier solutions from Canada to Madagascar.",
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
          text: "Fast, secure international parcel shipping, freight, and courier solutions from Canada to Madagascar.",
        },
        {
          title: "Agri-food and superfoods",
          badge: "Coming soon",
          text: "Sourcing, value-added processing, and export of nutrient-dense superfoods and premium agricultural goods promoting health and longevity.",
        },
        {
          title: "Mining and strategic resources",
          badge: "Coming soon",
          text: "Responsible development and international trade of strategic mineral resources adhering to strict environmental, social, and governance standards.",
        },
      ],
    },
    band: {
      title: "Let's talk about your project",
      text: "Write to us or call our Ottawa office.",
      button: "Contact us",
    },
    contactPage: {
      title: "Get in touch",
      subtitle: "Let's start a conversation.",
      text: "For a shipment, a partnership or a question about our divisions, write to us or call our Ottawa office.",
      locations: "Our location",
      offices: "Office",
      qrTitle: "Find us later",
      qrText: "Scan this code with your phone to save the site.",
      qrAlt: "QR code to the Soava website",
      qrDownload: "Download the QR code",
    },
    devis: {
      title: "Estimate your shipping price",
      text: "Enter your parcel's weight and size and the price shows right away. Place your order and pay online. You get your receipt, you send us photos of the parcel, then we set the pickup date at your door. Shipping from Canada to Madagascar.",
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
      note: "Price in Canadian dollars, shipping included. If the weight or size exceeds what you declared, you pay the difference.",
      demander: "Place my order",
      coordonnees: "Your details and pickup address",
      nom: "Full name",
      courriel: "Email",
      telephone: "Phone",
      envoyer: "Send my request",
      envoi: "Sending…",
      merci: "Order registered. Your parcel number:",
      erreur: "Sending failed. Try again, or write to us directly.",
      erreurLimite: "Too many requests in a short time. Please wait about an hour before trying again, or write to us directly.",
      erreurRobot: "The anti-robot check failed. Reload the page and try again.",
      destinataire: "Person receiving the parcel",
      destNom: "Recipient's name",
      destTelephone: "Recipient's phone",
      destRue: "Address (number and street)",
      destVille: "City",
      destCode: "District or postal code",
      articles: "Parcel contents",
      articleDesc: "Precise description",
      articleQte: "Quantity",
      articleValeur: "Total value of the parcel (CAD)",
      articleAjouter: "Add an item",
      articleRetirer: "Remove",
      articleAide: "Be specific: “cotton clothing”, not “misc”. Customs requires it.",
      motif: "Reason for shipping",
      motifChoisir: "Choose a reason",
      motifCadeau: "Gift",
      motifPersonnel: "Personal effects",
      motifVente: "Goods sold",
      remarque: "Note (optional)",
      delai: "Delivery time: 5 business days.",
      etape: "Step",
      sur: "of",
      continuer: "Continue",
      retourEtape: "Back",
      verifier: "Review my order",
      recapTitre: "Review your order",
      recapTexte: "Please read this carefully. Once confirmed, you receive the payment link by email.",
      modifier: "Edit",
      confirmer: "Confirm my order",
      valeurTotale: "Total declared value",
      confidentialiteTexte: "This information is used only to process your request, as described in our ",
      confidentialiteLien: "privacy policy",
      expRue: "Address (number and street)",
      expAppartement: "Apartment (optional)",
      expAcces: "Door code, buzzer or pickup notes (optional)",
      expAccesAide: "Anything that helps the driver reach you: door code, name on the buzzer, floor.",
      photosEnvoyer: "Send my photos",
      photosEnvoi: "Sending photos…",
      photosMerci: "Photos received. You will get an email with the pickup date.",
      photosEchec: "The photos could not be sent. Try again.",
      expVille: "City",
      expProvince: "Province",
      expCodePostal: "Postal code",
      adresseAide: "The address must be exact for the parcel pickup.",
      preuves: "Photos of your parcel",
      preuvesAide: "Take the photos with your receipt visible on the parcel. They must be clear: the tape measure must be readable.",
      photoMetre: "Photos of the parcel with a tape measure (3)",
      photoBalance: "Photo of the parcel on the scale",
      aideMetre: "One photo per side, with the tape measure against the parcel. The numbers must be readable.",
      aideBalance: "Put the parcel on the scale. The weight shown must be readable.",
      retirerPhoto: "Remove the photo",
      poidsPhoto: "Weight",
      photoErreur: "This photo cannot be read. Choose a JPEG or PNG photo.",
      avertissement: "Warning: if the weight or size exceeds what you declared, you pay the difference.",
      voirSuivi: "Go to the tracking page",
      verifierCourriel: "Check your email now: it holds the link to pay for your order, then to track your parcel on the tracking page with your number and that same email. Please also look in your spam folder.",
    },
    suivi: {"title":"Track my parcel","text":"Enter the parcel number (it starts with SV-) and the email used for the order.","champ":"Parcel number","courriel":"Order email","bouton":"Track","introuvable":"No parcel matches this number and email. Check them and try again.","erreur":"Tracking is unavailable right now. Try again in a few minutes.","etapes":"Your parcel's steps","statuts":{"en_attente_paiement":"Awaiting payment","paye":"Paid, photos to send","photos_recues":"Photos received","ramassage_planifie":"Pickup scheduled","ramasse":"Picked up","en_transit":"In transit","arrive":"Arrived in Madagascar","annule":"Cancelled","recu":"Request received"},"details":{"en_attente_paiement":"Your order is saved. Pay for it with the link sent to you by email.","paye":"Payment received. Last step: send photos of your parcel with your receipt (sent by email).","photos_recues":"We have your photos. The pickup date will be sent to you by email.","ramassage_planifie":"Your parcel is scheduled to be picked up on {date}.","ramasse":"Your parcel has been picked up. It will soon leave for Madagascar.","en_transit":"Your parcel is on its way to Madagascar.","arrive":"Your parcel is in Madagascar.","annule":"This order is cancelled. Contact us if you have any question."}},
    paiement: {"merciTitre":"Payment received","merciTexte":"Your parcel {numero} is paid. Your receipt is on its way by email: take the photos of the parcel with this receipt, then send them from the tracking page.","suivre":"Track my parcel","annuleTitre":"Payment not completed","annuleTexte":"Your order is saved. Use the link sent to you by email to pay for it.","accueil":"Back to home","verifTitre":"Checking your payment…","verifTexte":"We are waiting for confirmation from your bank. It only takes a few seconds: please keep this page open.","attenteTitre":"Payment not confirmed yet","attenteTexte":"We have not received the payment confirmation for order {numero} yet. If your card was charged, you will get your receipt by email as soon as it arrives. Otherwise, use the payment link sent to you by email to try again."},
    footer: {
      tagline: "Soava Group, founded and based in Ontario, facing the world.",
      offices: "Office",
      navigate: "Navigate",
      rights: "All rights reserved.",
      privacy: "Privacy policy",
    },
    logoAlt: "Soava Global Logistics Inc., Beyond Borders",
  },
};

const paths: Record<Route, string> = { home: "", about: "/about", contact: "/contact", devis: "/devis", confidentialite: "/confidentialite", suivi: "/colis", merci: "/paiement/merci", annule: "/paiement/annule" };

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
