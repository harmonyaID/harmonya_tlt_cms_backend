@extends('emails.layouts.main')

@section('title', 'Reset Password')

@section('content')
    <h2 style="margin: 0 0 16px; color: #333333;">Password Reset Request</h2>
    <p style="color: #555555;">Dear {{ $name }},</p>
    <p style="color: #555555;">We received a request to reset your password. Click the button below to reset your password:</p>
    <p style="margin: 24px 0;">
        <a href="{{ $resetLink }}" target="_blank" style="display: inline-block; padding: 12px 24px; font-size: 16px; color: #ffffff; background-color: #4db6bf; text-decoration: none; border-radius: 5px;">Reset Password</a>
    </p>
    <p style="color: #555555;">If you did not request a password reset, please ignore this email or contact support if you have questions.</p>
    <p style="color: #555555; margin-top: 24px;">Thank you,<br>The Lembongan Traveller Team</p>
@endsection
