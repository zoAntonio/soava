<?php

namespace App\Mail;

use App\Models\Devis;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RamassagePlanifie extends Mailable
{
    public function __construct(public Devis $devis) {}

    public function envelope(): Envelope
    {
        $titre = $this->devis->langue === 'en' ? 'Pickup scheduled' : 'Ramassage planifié';

        return new Envelope(subject: "$titre : {$this->devis->reference}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.ramassage');
    }
}
