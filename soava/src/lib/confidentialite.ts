import type { Lang } from "@/lib/i18n";

// Politique de confidentialité (LPRPDE fédérale + Loi 25 du Québec).
// À FAIRE avant la mise en ligne : faire relire par un juriste et confirmer
// le responsable de la protection des renseignements personnels.

type Section = { titre: string; texte: string[] };

export const confidentialite: Record<Lang, { titre: string; maj: string; intro: string; sections: Section[] }> = {
  fr: {
    titre: "Politique de confidentialité",
    maj: "Dernière mise à jour : 10 décembre 2026",
    intro:
      "SOAVA Global Logistics Inc. respecte votre vie privée. Cette politique explique, en langage simple, quels renseignements nous recueillons, pourquoi, et comment vous gardez le contrôle. Elle respecte la Loi sur la protection des renseignements personnels et les documents électroniques (LPRPDE) et, pour les résidents du Québec, la Loi 25.",
    sections: [
      {
        titre: "Les renseignements que nous recueillons",
        texte: [
          "Cette politique s'applique aux expéditeurs (les personnes qui nous confient un colis), aux destinataires (les personnes qui le reçoivent) et aux visiteurs qui nous écrivent.",
          "Lors d'une commande : votre nom, courriel, téléphone et adresse de ramassage au Canada ; les photos de votre colis (avec le mètre et sur la balance) ; le nom, le téléphone et l'adresse de livraison du destinataire ; la description détaillée du contenu (articles, quantités, valeurs) et le motif de l'envoi, exigés par la douane ; les dimensions et le poids du colis.",
          "Lors du suivi de vos colis : les informations liées à votre envoi (numéro de suivi, statut, transporteur, historique des étapes, preuve de livraison).",
          "Le paiement se fait sur la page sécurisée de Stripe : nous ne voyons ni ne conservons votre numéro de carte, seulement le montant, la date et la référence du paiement.",
        ],
      },
      {
        titre: "Renseignements sur le destinataire",
        texte: [
          "Le destinataire ne remplit pas lui-même le formulaire : c'est l'expéditeur qui nous transmet son nom, son téléphone et son adresse. L'expéditeur s'engage à nous fournir des renseignements exacts et à avoir le droit de les communiquer.",
          "Le destinataire dispose des mêmes droits que toute autre personne (voir « Vos droits »).",
        ],
      },
      {
        titre: "Pourquoi nous les utilisons",
        texte: [
          "Uniquement pour répondre à votre demande, établir votre devis, organiser, expédier et livrer votre colis, vous informer de son avancement et respecter nos obligations légales (douane, comptabilité).",
          "Contrôle des envois : comme les transporteurs, nous devons vérifier que le colis ne contient rien d'interdit et que les personnes concernées ne figurent pas sur une liste de sanctions. Un envoi peut être retenu le temps de cette vérification, et nous pouvons vous demander une pièce d'identité pour la compléter.",
          "Nous ne vendons jamais vos renseignements et ne les utilisons pas pour de la publicité. Nous ne prenons aucune décision automatisée qui aurait des conséquences juridiques pour vous.",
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
          "Nous ne transmettons que ce qui est nécessaire à chaque étape : avec les transporteurs et partenaires de l'envoi (par exemple DHL, et nos partenaires de livraison et de dédouanement à Madagascar), et avec les autorités douanières ou publiques lorsque la loi l'exige ou pour des raisons de sécurité.",
          "Avec nos fournisseurs techniques : hébergement du site (Vercel), envoi de courriels (Hostinger), paiement (Stripe) et conservation des commandes et des photos (hébergeur de notre serveur). Ces services peuvent stocker ou traiter des données à l'extérieur du Québec et du Canada, notamment aux États-Unis. Quand des données quittent le Canada, nous nous assurons par contrat que la protection reste adéquate.",
        ],
      },
      {
        titre: "Durée de conservation",
        texte: [
          "Nous conservons vos renseignements aussi longtemps que nécessaire pour réaliser le service, exécuter nos contrats et respecter la loi (comptabilité, douane). Les durées peuvent varier selon les pays concernés. Nous cherchons à les réduire chaque fois que la loi et les contrats le permettent.",
          "Les renseignements et photos d'une commande non payée sont conservés seulement le temps nécessaire, puis supprimés. Les renseignements recueillis avec votre consentement sont conservés jusqu'à ce que vous le retiriez ou qu'ils ne soient plus nécessaires. Ensuite, nous les détruisons ou les anonymisons.",
        ],
      },
      {
        titre: "Sécurité",
        texte: [
          "Nous appliquons des mesures raisonnables pour protéger vos renseignements (connexion chiffrée, chiffrement des données conservées lorsque c'est possible, accès limité à l'équipe et protégé par connexion, jamais de coordonnées de carte conservées chez nous). En cas d'incident présentant un risque de préjudice sérieux, nous avisons les personnes concernées et les autorités compétentes (Commissariat à la protection de la vie privée du Canada, Commission d'accès à l'information du Québec).",
        ],
      },
      {
        titre: "Vos droits",
        texte: [
          "Vous pouvez demander d'accéder à vos renseignements, de les corriger, de vous opposer à certains usages, de limiter leur utilisation, de retirer votre consentement ou, au Québec, de demander leur suppression ou leur transmission dans un format technologique structuré.",
          "Si vous demandez la suppression, nous ne gardons que le strict minimum exigé par la loi ou nécessaire pour ne plus vous contacter. Si vous refaites appel à nous, vous serez traité comme un nouveau client.",
          "Pour protéger vos renseignements, nous devons confirmer votre identité avant de donner suite à une demande. Nous répondons dans les 30 jours.",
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
    maj: "Last updated: December 10, 2026",
    intro:
      "SOAVA Global Logistics Inc. respects your privacy. This policy explains in plain language what information we collect, why, and how you stay in control. It follows the Personal Information Protection and Electronic Documents Act (PIPEDA) and, for Quebec residents, Law 25.",
    sections: [
      {
        titre: "What we collect",
        texte: [
          "This policy applies to shippers (people who hand us a parcel), recipients (people who receive it) and visitors who write to us.",
          "When you place an order: your name, email, phone and pickup address in Canada; photos of your parcel (with a tape measure and on a scale); the recipient's name, phone and delivery address; a detailed description of the contents (items, quantities, values) and the reason for shipping, which customs requires; and the parcel's size and weight.",
          "When you track your parcels: the information tied to your shipment (tracking number, status, carrier, step history, proof of delivery).",
          "Payment happens on Stripe's secure page: we never see or keep your card number, only the amount, date and payment reference.",
        ],
      },
      {
        titre: "Recipient information",
        texte: [
          "The recipient does not fill in the form: the shipper gives us their name, phone and address. The shipper commits to giving us accurate information and to being entitled to share it.",
          "Recipients have the same rights as anyone else (see “Your rights”).",
        ],
      },
      {
        titre: "Why we use it",
        texte: [
          "Only to answer your request, prepare your quote, organize, ship and deliver your parcel, keep you informed of its progress and meet our legal obligations (customs, accounting).",
          "Shipment screening: like carriers, we must check that a parcel contains nothing prohibited and that the people involved are not on a sanctions list. A shipment may be held while this check is done, and we may ask for an identity document to complete it.",
          "We never sell your information and do not use it for advertising. We make no automated decisions that would have legal consequences for you.",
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
          "We share only what each step needs: with the carriers and partners involved in the shipment (for example DHL, and our delivery and customs partners in Madagascar), and with customs or public authorities where the law requires it or for security reasons.",
          "With our technical providers: site hosting (Vercel), email delivery (Hostinger), payment (Stripe) and storage of orders and photos (our server host). These services may store or process data outside Quebec and Canada, including in the United States. When data leaves Canada, we make sure by contract that protection remains adequate.",
        ],
      },
      {
        titre: "How long we keep it",
        texte: [
          "We keep your information as long as needed to deliver the service, perform our contracts and meet legal obligations (accounting, customs). Periods may vary by country. We try to shorten them whenever the law and contracts allow.",
          "Information and photos from an unpaid order are kept only as long as necessary, then deleted. Information collected with your consent is kept until you withdraw it or it is no longer needed. After that, we destroy or anonymize it.",
        ],
      },
      {
        titre: "Security",
        texte: [
          "We take reasonable measures to protect your information (encrypted connection, encryption of stored data where possible, access limited to our team and protected by login, no card details ever stored by us). If an incident creates a risk of serious harm, we notify the people concerned and the authorities (Office of the Privacy Commissioner of Canada, Quebec's Commission d'accès à l'information).",
        ],
      },
      {
        titre: "Your rights",
        texte: [
          "You may ask to access or correct your information, object to certain uses, limit how it is used, withdraw your consent or, in Quebec, ask for its deletion or its transfer in a structured technological format.",
          "If you ask for deletion, we keep only the bare minimum required by law or needed so that we do not contact you again. If you use our services again, you will be treated as a new customer.",
          "To protect your information, we must confirm your identity before acting on a request. We reply within 30 days.",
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
