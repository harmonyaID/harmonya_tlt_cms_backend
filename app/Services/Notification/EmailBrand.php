<?php

namespace App\Services\Notification;

use App\Models\Configuration\WebsiteInformation;

/**
 * Header and footer details for the email layout (emails/layouts/main):
 * phone, email, website and social links from Website Information
 * (Configuration in the admin), with TLT's own details as a fallback.
 */
class EmailBrand
{
    const DEFAULT_PHONE = '+61 478 928 925';
    const DEFAULT_EMAIL = 'holiday@thelembongantraveller.com';
    const DEFAULT_WEBSITE = 'https://www.thelembongantraveller.com';

    /** Social networks that have an icon in public/images/email. */
    const SOCIAL_ICONS = ['facebook', 'instagram', 'youtube', 'tiktok'];

    /** TLT's accounts (from the WordPress site), used when none are set up. */
    const DEFAULT_SOCIAL = [
        ['name' => 'facebook', 'link' => 'https://www.facebook.com/LembonganTraveller'],
        ['name' => 'instagram', 'link' => 'https://www.instagram.com/thelembongantraveller'],
        ['name' => 'tiktok', 'link' => 'https://www.tiktok.com/@thelembongantraveller'],
    ];

    public static function data(): array
    {
        try {
            $info = WebsiteInformation::first();
        } catch (\Throwable $e) {
            // The mail must still go out when the settings cannot be read
            report($e);
            $info = null;
        }

        $phone = $info?->whatsapp ?: collect($info?->phones)->pluck('phone')->filter()->first() ?: self::DEFAULT_PHONE;
        $email = collect($info?->emails)->pluck('email')->filter()->first() ?: self::DEFAULT_EMAIL;
        $website = $info?->websiteUrl ?: self::DEFAULT_WEBSITE;

        return [
            'logo' => asset('images/email/logo.png'),
            'phone' => $phone,
            'whatsappUrl' => 'https://wa.me/' . preg_replace('/\D/', '', $phone),
            'email' => $email,
            'website' => $website,
            'websiteLabel' => preg_replace('#^https?://|/$#', '', $website),
            'social' => self::social($info?->socialMedia ?? []) ?: self::social(self::DEFAULT_SOCIAL),
        ];
    }

    /**
     * @return array<int,array{name:string,link:string,icon:string}>
     */
    private static function social(array $items): array
    {
        $social = [];

        foreach ($items as $item) {
            $link = $item['link'] ?? null;
            $name = strtolower(trim(($item['key'] ?? '') ?: ($item['name'] ?? '')));
            // Key/name decides the network; the link is only a fallback, so a TikTok
            // item whose link mentions another network keeps the TikTok icon
            $network = collect(self::SOCIAL_ICONS)->first(fn ($n) => str_contains($name, $n))
                ?? collect(self::SOCIAL_ICONS)->first(fn ($n) => str_contains(strtolower((string) $link), $n));

            if ($link && $network) {
                $social[] = ['name' => ucfirst($network), 'link' => $link, 'icon' => asset("images/email/{$network}.png")];
            }
        }

        return $social;
    }
}
