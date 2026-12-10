<?php

namespace App\Mail;

use App\Models\Devis;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

class FinaliserPaiement extends Mailable
{
    public function __construct(public Devis $devis) {}

    public function envelope(): Envelope
    {
        $titre = $this->devis->langue === 'en' ? 'Complete the payment for your parcel' : 'Finalisez le paiement de votre colis';

        return new Envelope(subject: "$titre : {$this->devis->reference}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.finaliser', with: [
            'lien' => URL::temporarySignedRoute('paiement', now()->addDays(14), ['devis' => $this->devis->reference]),
        ]);
    }
}
