<?php

namespace App\Console\Commands;

use App\Mail\Property\PropertyContactFormMail;
use App\Mail\Property\PropertyInquiryFormMail;
use App\Models\Property\Property;
use App\Models\Property\PropertyContactForm;
use App\Models\Property\PropertyInquiryForm;
use App\Models\Property\PropertyVariant;
use App\Services\Notification\MailProviderSettings;
use App\Services\Notification\NotificationMailer;
use Illuminate\Console\Command;
use Illuminate\Mail\Mailable;

class TestNotificationMailCommand extends Command
{
    protected $signature = 'mail:test-notification
        {--to= : Send to this address instead of MAIL_NOTIFICATION_TO}
        {--inquiry : Send a sample property inquiry email (needs --property or --variant)}
        {--contact : Send a sample property contact form email (needs --property)}
        {--property= : Property id for --inquiry / --contact}
        {--variant= : Property variant id for --inquiry (its parent is the property)}';

    protected $description = 'Send a test email with the current mail settings, to check that form notifications can be delivered';

    public function handle(NotificationMailer $mailer, MailProviderSettings $settings)
    {
        app('mail.manager'); // applies the provider from Settings > Notification Credentials

        $to = $this->option('to') ? [$this->option('to')] : $settings->recipients();
        $mailerConfig = config('mail.mailers.' . config('mail.default'), []);

        $this->line('Source : ' . ($settings->applied ?? '.env (no active Postmark / Mailtrap in Notification Credentials)'));
        $this->line('Mailer : ' . config('mail.default') . (isset($mailerConfig['host']) ? " ({$mailerConfig['host']}:{$mailerConfig['port']})" : ''));
        $this->line('From   : ' . ($mailerConfig['from']['address'] ?? config('mail.from.address')));
        $this->line('To     : ' . ($to ? implode(', ', $to) : '-'));

        if (!$to) {
            $this->error('No recipient: fill "To Email" in Notification Credentials or MAIL_NOTIFICATION_TO in .env. Form notifications are not sent.');
            return self::FAILURE;
        }

        $mail = $this->option('inquiry') || $this->option('contact')
            ? $this->propertyMail()
            : $this->contactFormMail();

        if (!$mail) {
            return self::FAILURE;
        }

        if ($error = $mailer->send($to, $mail)) {
            $this->error($error);
            return self::FAILURE;
        }

        $subject = method_exists($mail, 'envelope') ? $mail->envelope()->subject : $mail->subject;
        $this->info('Sent "' . $subject . '". Check the inbox of ' . implode(', ', $to) . '.');

        return self::SUCCESS;
    }

    /** A sample website contact form, so the email layout (header/footer) can be checked too. */
    private function contactFormMail(): Mailable
    {
        $contactForm = (object) [
            'name' => 'Test Guest',
            'email' => 'guest@example.com',
            'phone' => '+62 812 0000 0000',
            'subject' => 'Test notification',
            'message' => 'This is a test email. Form notifications (contact forms, inquiries) will be sent with these settings.',
        ];

        return (new Mailable())
            ->subject('Test notification - ' . config('app.name'))
            ->html(view('emails.website_contact_form', ['contactForm' => $contactForm])->render());
    }

    /**
     * The real inquiry / contact form email (subject "New Inquiry for ...") of a sample
     * form for an existing property or variant. The form is not saved.
     */
    private function propertyMail(): ?Mailable
    {
        $variant = $this->option('variant') ? PropertyVariant::find($this->option('variant')) : null;
        $property = Property::find($this->option('property') ?: $variant?->parentPropertyId);

        if ($this->option('variant') && !$variant) {
            $this->error('Property variant #' . $this->option('variant') . ' not found.');
            return null;
        }

        if (!$property) {
            $this->error('Give an existing --property=ID (or a --variant=ID that has a parent property).');
            return null;
        }

        $guest = ['name' => 'Test Guest', 'email' => 'guest@example.com'];

        if ($this->option('contact')) {
            $form = (new PropertyContactForm())->forceFill($guest + [
                'propertyId' => $property->id,
                'subject' => 'Test inquiry',
                'message' => 'This is a test inquiry, sent with mail:test-notification --contact.',
            ]);
            $form->setRelation('property', $property);

            return new PropertyContactFormMail($form);
        }

        $form = (new PropertyInquiryForm())->forceFill($guest + [
            'propertyId' => $property->id,
            'propertyVariantId' => $variant?->id,
            'countryCode' => '+61',
            'mobileNumber' => '400000000',
            'checkInDate' => now()->addMonth()->toDateString(),
            'checkOutDate' => now()->addMonth()->addDays(3)->toDateString(),
            'adultCount' => 2,
            'childrenAges' => [],
            'comments' => 'This is a test inquiry, sent with mail:test-notification --inquiry.',
        ]);
        $form->setRelation('property', $property);
        $form->setRelation('propertyVariant', $variant);

        return new PropertyInquiryFormMail($form);
    }
}
