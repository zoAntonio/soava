<?php

namespace App\Mail;

use App\Models\Devis;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Alerte interne : un paiement de trop est à rembourser dans le tableau de bord Stripe. */
class SecondPaiement extends Mailable
{
    public function __construct(public Devis $devis, public string $paiementStripe) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "À rembourser : {$this->devis->reference}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.second-paiement');
    }
}
