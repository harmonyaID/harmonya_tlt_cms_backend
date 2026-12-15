@extends('emails.layouts.main')

@section('title', 'New Experience Inquiry')

@section('content')
    <h2 style="margin: 0 0 4px; color: #333333;">New Experience Inquiry</h2>
    <p style="color: #777; margin-top: 0;">Submitted via website experience inquiry form</p>

    <table style="width: 100%; border-collapse: collapse; margin-top: 16px;">
        <tr><td style="padding: 6px 0; width: 200px; color: #777;">Full Name</td><td style="padding: 6px 0;"><b>{{ $form->fullName }}</b></td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Email</td><td style="padding: 6px 0;">{{ $form->email }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Phone</td><td style="padding: 6px 0;">{{ $form->phone }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Experience</td><td style="padding: 6px 0;">{{ optional($form->experience)->name ?: '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Event Date</td><td style="padding: 6px 0;">{{ $form->eventDate ?: '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Total Guests</td><td style="padding: 6px 0;">{{ $form->totalGuests ?: '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Country of Residence</td><td style="padding: 6px 0;">{{ $form->countryOfResidence ?: '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Meal Style</td><td style="padding: 6px 0;">{{ $form->mealStyle ?: '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Wedding Location</td><td style="padding: 6px 0;">{{ $form->weddingLocation ?: '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Ceremony Type</td><td style="padding: 6px 0;">{{ $form->ceremonyType ?: '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Accommodation Nights</td><td style="padding: 6px 0;">{{ $form->accommodationNights ?: '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Max Nightly Budget</td><td style="padding: 6px 0;">{{ $form->maxNightlyBudget ?: '-' }}</td></tr>
    </table>

    @if($form->notes)
        <p style="margin-top: 16px; color: #777;">Notes</p>
        <p style="background: #f5f5f5; padding: 12px; border-radius: 4px;">{{ $form->notes }}</p>
    @endif

    <p style="margin-top: 24px; color: #aaa; font-size: 12px;">This email was sent automatically from the TLT admin system.</p>

@endsection
