<?php

namespace App\Mail;

use App\Models\Devis;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Alerte interne : une commande vient d'être payée, il faut organiser le ramassage. */
class DemandeDevisRecue extends Mailable
{
    public function __construct(public Devis $devis) {}

    public function envelope(): Envelope
    {
        $d = $this->devis;

        return new Envelope(
            replyTo: [new Address($d->client->courriel, $d->client->nom)],
            subject: "Commande payée {$d->reference} : {$d->client->nom}",
        );
    }

    public function content(): Content
    {
        // Version HTML pour la lecture, texte brut de secours pour les clients de messagerie qui n'affichent pas le HTML.
        return new Content(view: 'mail.devis-html', text: 'mail.devis');
    }
}
