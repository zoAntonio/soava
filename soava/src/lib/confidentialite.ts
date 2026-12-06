import type { Lang } from "@/lib/i18n";

// Politique de confidentialité (LPRPDE fédérale + Loi 25 du Québec).
// À FAIRE avant la mise en ligne : faire relire par un juriste et confirmer
// le responsable de la protection des renseignements personnels.

type Section = { titre: string; texte: string[] };

export const confidentialite: Record<Lang, { titre: string; maj: string; intro: string; sections: Section[] }> = {
  fr: {
    titre: "Politique de confidentialité",
    maj: "Dernière mise à jour : 6 décembre 2026",
    intro:
      "SOAVA Global Logistics Inc. respecte votre vie privée. Cette politique explique, en langage simple, quels renseignements nous recueillons, pourquoi, et comment vous gardez le contrôle. Elle respecte la Loi sur la protection des renseignements personnels et les documents électroniques (LPRPDE) et, pour les résidents du Québec, la Loi 25.",
    sections: [
      {
        titre: "Les renseignements que nous recueillons",
        texte: [
          "Lors d'une demande de devis ou d'un message : votre nom, courriel, téléphone, adresses de ramassage et de livraison, et la description du contenu de l'envoi.",
          "Lors du suivi de vos colis : les informations liées à votre envoi (statut, transporteur, historique des étapes).",
          "Nous ne vous demandons aucun renseignement de paiement sur ce site.",
        ],
      },
      {
        titre: "Pourquoi nous les utilisons",
        texte: [
          "Uniquement pour répondre à votre demande, établir votre devis, organiser, expédier et livrer votre colis, vous informer de son avancement et respecter nos obligations légales (douane, comptabilité).",
          "Nous ne vendons jamais vos renseignements et ne les utilisons pas pour de la publicité.",
        ],
      },
      {
        titre: "Votre consentement",
        texte: [
          "En envoyant un formulaire, vous consentez à ce que nous utilisions vos renseignements pour cette demande. Vous pouvez retirer votre consentement en tout temps en nous écrivant, sous réserve des obligations légales et contractuelles.",
        ],
      },
      {
        titre: "Avec qui nous les partageons",
        texte: [
          "Avec les transporteurs et partenaires nécessaires à l'envoi (par exemple DHL, et nos partenaires de livraison et de dédouanement à Madagascar), ainsi que les autorités douanières lorsque la loi l'exige.",
          "Avec nos fournisseurs techniques : hébergement du site (Vercel) et envoi de courriels (Resend). Ces services peuvent stocker ou traiter des données à l'extérieur du Québec et du Canada, notamment aux États-Unis. Nous nous assurons qu'ils offrent une protection adéquate.",
        ],
      },
      {
        titre: "Durée de conservation",
        texte: [
          "Nous conservons vos renseignements le temps nécessaire à la réalisation du service et aux obligations légales (comptabilité, douane), puis nous les détruisons ou les anonymisons.",
        ],
      },
      {
        titre: "Sécurité",
        texte: [
          "Nous appliquons des mesures raisonnables pour protéger vos renseignements (connexion chiffrée, accès limité à l'équipe). En cas d'incident présentant un risque de préjudice sérieux, nous avisons les personnes concernées et les autorités compétentes (Commissariat à la protection de la vie privée du Canada, Commission d'accès à l'information du Québec).",
        ],
      },
      {
        titre: "Vos droits",
        texte: [
          "Vous pouvez demander d'accéder à vos renseignements, de les corriger, de retirer votre consentement ou, au Québec, de demander leur suppression ou leur transmission dans un format technologique structuré.",
          "Nous répondons dans les 30 jours.",
        ],
      },
      {
        titre: "Témoins (cookies)",
        texte: [
          "Ce site n'utilise pas de témoins publicitaires ni de suivi à des fins de marketing. Seuls des éléments techniques nécessaires au fonctionnement du site (par exemple la langue ou votre session) peuvent être utilisés.",
        ],
      },
      {
        titre: "Nous joindre / plainte",
        texte: [
          "Responsable de la protection des renseignements personnels : SOAVA Global Logistics Inc., courriel info@soavagroup.com.",
          "Si notre réponse ne vous satisfait pas, vous pouvez déposer une plainte auprès du Commissariat à la protection de la vie privée du Canada (priv.gc.ca) ou de la Commission d'accès à l'information du Québec (cai.gouv.qc.ca).",
        ],
      },
      {
        titre: "Modifications",
        texte: ["Nous pouvons mettre à jour cette politique. La date de dernière mise à jour figure en haut de la page."],
      },
    ],
  },
  en: {
    titre: "Privacy policy",
    maj: "Last updated: December 6, 2026",
    intro:
      "SOAVA Global Logistics Inc. respects your privacy. This policy explains in plain language what information we collect, why, and how you stay in control. It follows the Personal Information Protection and Electronic Documents Act (PIPEDA) and, for Quebec residents, Law 25.",
    sections: [
      {
        titre: "What we collect",
        texte: [
          "When you request a quote or send a message: your name, email, phone, pickup and delivery addresses, and a description of what you are shipping.",
          "When you track your parcels: the information tied to your shipment (status, carrier, step history).",
          "We do not ask for any payment information on this site.",
        ],
      },
      {
        titre: "Why we use it",
        texte: [
          "Only to answer your request, prepare your quote, organize, ship and deliver your parcel, keep you informed of its progress and meet our legal obligations (customs, accounting).",
          "We never sell your information and do not use it for advertising.",
        ],
      },
      {
        titre: "Your consent",
        texte: [
          "By submitting a form, you consent to our using your information for that request. You may withdraw your consent at any time by writing to us, subject to legal and contractual obligations.",
        ],
      },
      {
        titre: "Who we share it with",
        texte: [
          "With the carriers and partners needed for the shipment (for example DHL, and our delivery and customs partners in Madagascar), and with customs authorities where the law requires.",
          "With our technical providers: site hosting (Vercel) and email delivery (Resend). These services may store or process data outside Quebec and Canada, including in the United States. We make sure they provide adequate protection.",
        ],
      },
      {
        titre: "How long we keep it",
        texte: [
          "We keep your information as long as needed to deliver the service and meet legal obligations (accounting, customs), then destroy or anonymize it.",
        ],
      },
      {
        titre: "Security",
        texte: [
          "We take reasonable measures to protect your information (encrypted connection, access limited to our team). If an incident creates a risk of serious harm, we notify the people concerned and the authorities (Office of the Privacy Commissioner of Canada, Quebec's Commission d'accès à l'information).",
        ],
      },
      {
        titre: "Your rights",
        texte: [
          "You may ask to access or correct your information, withdraw your consent or, in Quebec, ask for its deletion or its transfer in a structured technological format.",
          "We reply within 30 days.",
        ],
      },
      {
        titre: "Cookies",
        texte: [
          "This site uses no advertising cookies or marketing tracking. Only technical items needed for the site to work (for example language or your session) may be used.",
        ],
      },
      {
        titre: "Contact us / complaints",
        texte: [
          "Person in charge of privacy: SOAVA Global Logistics Inc., email info@soavagroup.com.",
          "If our answer does not satisfy you, you may file a complaint with the Office of the Privacy Commissioner of Canada (priv.gc.ca) or Quebec's Commission d'accès à l'information (cai.gouv.qc.ca).",
        ],
      },
      {
        titre: "Changes",
        texte: ["We may update this policy. The last update date is shown at the top of the page."],
      },
    ],
  },
};
