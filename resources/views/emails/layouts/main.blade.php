{{--
    Shared email layout: logo header, content, and the TLT footer
    (logo + social icons, phone/WhatsApp, email, website).
    Tables and inline styles only, so it looks the same in Gmail and Outlook.

    Usage: @extends('emails.layouts.main') with @section('title') and @section('content').
--}}
@php($brand = \App\Services\Notification\EmailBrand::data())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>
</head>
<body style="margin: 0; padding: 0; background-color: #eeede8; font-family: Helvetica, Arial, sans-serif; color: #333333; font-size: 14px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #eeede8;">
    <tr>
        <td align="center" style="padding: 24px 12px;">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #ffffff;">

                {{-- Header --}}
                <tr>
                    <td align="center" style="padding: 32px 24px 24px; border-bottom: 1px solid #eeeeee;">
                        <a href="{{ $brand['website'] }}" target="_blank" style="text-decoration: none;">
                            <img src="{{ $brand['logo'] }}" alt="The Lembongan Traveller" width="260" style="display: block; width: 260px; max-width: 100%; height: auto; border: 0;">
                        </a>
                    </td>
                </tr>

                {{-- Content --}}
                <tr>
                    <td style="padding: 32px 32px 24px; line-height: 1.6;">
                        @yield('content')
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="padding: 32px 32px 28px; border-top: 1px solid #eeeeee;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td valign="top" width="45%" style="padding: 4px 12px 12px 0;">
                                    <img src="{{ $brand['logo'] }}" alt="The Lembongan Traveller" width="210" style="display: block; width: 210px; max-width: 100%; height: auto; border: 0;">
                                </td>
                                <td valign="top" align="right" style="font-size: 15px; line-height: 1.5; color: #4d4d4d;">
                                    @if($brand['social'])
                                        <div style="margin-bottom: 14px;">
                                            @foreach($brand['social'] as $social)
                                                <a href="{{ $social['link'] }}" target="_blank" style="text-decoration: none; display: inline-block; margin-left: 12px;"><img src="{{ $social['icon'] }}" alt="{{ $social['name'] }}" width="24" height="24" style="display: inline-block; width: 24px; height: 24px; border: 0;"></a>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div style="margin-bottom: 8px;">
                                        Phone/WhatsApp: <a href="{{ $brand['whatsappUrl'] }}" target="_blank" style="color: #4db6bf; text-decoration: none;">{{ $brand['phone'] }}</a>
                                    </div>
                                    <div style="margin-bottom: 8px;">
                                        Email: <a href="mailto:{{ $brand['email'] }}" style="color: #4db6bf; text-decoration: none;">{{ $brand['email'] }}</a>
                                    </div>
                                    <div>
                                        <a href="{{ $brand['website'] }}" target="_blank" style="color: #4db6bf; text-decoration: none;">{{ $brand['websiteLabel'] }}</a>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="height: 6px; line-height: 6px; font-size: 0; background-color: #5cb8c0;">&nbsp;</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
