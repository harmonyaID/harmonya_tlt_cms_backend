@extends('emails.layouts.main')

@section('title', 'New Property Management Inquiry')

@section('content')
    <h2 style="margin: 0 0 4px; color: #333333;">New Property Management Inquiry</h2>
    <p style="color: #777; margin-top: 0;">Submitted via the property management form</p>

    <table style="width: 100%; border-collapse: collapse; margin-top: 16px;">
        <tr><td style="padding: 6px 0; width: 200px; color: #777;">Name</td><td style="padding: 6px 0;"><b>{{ $managementForm->name }}</b></td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Phone Number</td><td style="padding: 6px 0;">{{ $managementForm->phoneNumber }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Email</td><td style="padding: 6px 0;">{{ $managementForm->email }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Property Name</td><td style="padding: 6px 0;"><b>{{ $managementForm->propertyName }}</b></td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Property Type</td><td style="padding: 6px 0;">{{ optional($managementForm->type)->name ?? $managementForm->propertyType ?? '-' }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Number of Rooms</td><td style="padding: 6px 0;">{{ $managementForm->numberOfRooms }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Property Location</td><td style="padding: 6px 0;">{{ $managementForm->propertyLocation }}</td></tr>
        <tr><td style="padding: 6px 0; color: #777;">Service of Interest</td><td style="padding: 6px 0;">{{ $managementForm->serviceOfInterest }}</td></tr>
    </table>

    @if($managementForm->description)
        <p style="margin-top: 16px; color: #777;">Short Message</p>
        <p style="background: #f5f5f5; padding: 12px; border-radius: 4px;">{{ $managementForm->description }}</p>
    @endif

    <p style="margin-top: 24px; color: #aaa; font-size: 12px;">This email was sent automatically from the TLT admin system.</p>

@endsection
