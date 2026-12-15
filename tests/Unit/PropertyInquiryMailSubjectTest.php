<?php

namespace Tests\Unit;

use App\Mail\Property\PropertyContactFormMail;
use App\Mail\Property\PropertyInquiryFormMail;
use App\Models\Property\Property;
use App\Models\Property\PropertyContactForm;
use App\Models\Property\PropertyInquiryForm;
use App\Models\Property\PropertyVariant;
use Tests\TestCase;

/**
 * Subject of the property inquiry / contact form emails: "New Inquiry for <name>".
 * The forms and properties are not saved, so the database is not touched.
 */
class PropertyInquiryMailSubjectTest extends TestCase
{
    public function test_inquiry_with_a_variant_names_the_variant(): void
    {
        $form = $this->inquiry('White Horse Resort', 'White Horse Resort - Poolside Villa');

        $this->assertSame('New Inquiry for White Horse Resort - Poolside Villa', $this->subject(new PropertyInquiryFormMail($form)));
    }

    public function test_inquiry_without_a_variant_names_the_property(): void
    {
        $form = $this->inquiry('Batu Karang Resort');

        $this->assertSame('New Inquiry for Batu Karang Resort', $this->subject(new PropertyInquiryFormMail($form)));
    }

    public function test_inquiry_without_a_property_keeps_the_old_subject(): void
    {
        $form = $this->inquiry(null);

        $this->assertSame('New Property Inquiry - Test Guest', $this->subject(new PropertyInquiryFormMail($form)));
    }

    public function test_contact_form_names_the_property(): void
    {
        $form = $this->contact('White Horse Resort');

        $this->assertSame('New Inquiry for White Horse Resort', $this->subject(new PropertyContactFormMail($form)));
    }

    public function test_contact_form_without_a_property_keeps_the_old_subject(): void
    {
        $form = $this->contact(null);

        $this->assertSame('New Property Booking Inquiry - Test Guest', $this->subject(new PropertyContactFormMail($form)));
    }

    private function inquiry(?string $property, ?string $variant = null): PropertyInquiryForm
    {
        $form = new PropertyInquiryForm(['name' => 'Test Guest']);
        $form->setRelation('property', $property ? new Property(['nickname' => $property]) : null);
        $form->setRelation('propertyVariant', $variant ? new PropertyVariant(['nickname' => $variant]) : null);

        return $form;
    }

    private function contact(?string $property): PropertyContactForm
    {
        $form = new PropertyContactForm(['name' => 'Test Guest']);
        $form->setRelation('property', $property ? new Property(['nickname' => $property]) : null);

        return $form;
    }

    private function subject($mail): string
    {
        return $mail->envelope()->subject;
    }
}
