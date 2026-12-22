<?php

namespace App\Mail\Property;

use App\Models\Property\PropertyManagementForm;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PropertyManagementFormMail extends Mailable
{
    use Queueable, SerializesModels;

    public PropertyManagementForm $managementForm;

    public function __construct(PropertyManagementForm $managementForm)
    {
        $this->managementForm = $managementForm;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Property Management Inquiry - ' . $this->managementForm->propertyName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.property_management_form',
        );
    }
}
