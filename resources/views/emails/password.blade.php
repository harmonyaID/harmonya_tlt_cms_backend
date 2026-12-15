@extends('emails.layouts.main')

@section('title', 'Account Details')

@section('content')
    <h2 style="margin: 0 0 16px; color: #333333;">Account Details</h2>
    <p style="color: #555555;">Dear {{ $name }},</p>
    <p style="color: #555555;">Your account has been created/updated. Below are your new account details:</p>
    <p style="font-weight: bold; color: #333333; margin: 4px 0;">Email: {{ $email }}</p>
    <p style="font-weight: bold; color: #333333; margin: 4px 0;">Password: {{ $password }}</p>
    <p style="color: #555555; margin-top: 16px;">Please make sure to change this password after logging in to keep your account secure.</p>
    <p style="color: #555555;">If you did not request this change, please contact our support team immediately.</p>
    <p style="color: #555555; margin-top: 24px;">Thank you,<br>The Lembongan Traveller Team</p>
@endsection
