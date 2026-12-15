@extends('emails.layouts.main')

@section('title', 'New Website Contact Form')

@section('content')
    <h2 style="margin: 0 0 4px; color: #333333;">New Website Contact Form</h2>
    <p style="color: #777; margin-top: 0;">Submitted via website contact form</p>

    <table style="width: 100%; border-collapse: collapse; margin-top: 16px;">
        <tr><td style="padding: 6px 0; width: 160px; color: #777;">Name</td><td style="padding: 6px 0;"><b>{{ $contactForm->name }}</b></td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Email</td><td style="padding: 6px 0;">{{ $contactForm->email }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Phone</td><td style="padding: 6px 0;">{{ $contactForm->phone ?: '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Subject</td><td style="padding: 6px 0;">{{ $contactForm->subject ?: '-' }}</td></tr>
    </table>

    <p style="margin-top: 16px; color: #777;">Message</p>
    <p style="background: #f5f5f5; padding: 12px; border-radius: 4px;">{{ $contactForm->message }}</p>

    <p style="margin-top: 24px; color: #aaa; font-size: 12px;">This email was sent automatically from the TLT admin system.</p>

@endsection
