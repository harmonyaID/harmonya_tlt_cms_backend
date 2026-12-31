<?php

namespace App\Models\Visitor;

use Illuminate\Database\Eloquent\Model;

class ContentVisitor extends Model
{
    protected $table = 'content_visitors';
    protected $guarded = ['id'];

    const CREATED_AT = 'createdAt';
    const UPDATED_AT = null; 

    protected $casts = [
        self::CREATED_AT => 'datetime',
    ];

    public function contentable()
    {
        return $this->morphTo('contentable', 'contentableType', 'contentableId');
    }

    private static function cryptoParams(): array
    {
        $secret = (string) config('services.visitor.hash_secret', 'tlt-visitor-salt-v1');

        return [
            hash('sha256', $secret, true),
            substr(hash('sha256', $secret . '|iv', true), 0, 16),
        ];
    }

    public static function encryptIp(string $ipAddress): string
    {
        [$key, $iv] = static::cryptoParams();
        $cipher = openssl_encrypt(trim($ipAddress), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

        return $cipher !== false ? base64_encode($cipher) : trim($ipAddress);
    }

    public static function decryptIp(?string $storedIp): ?string
    {
        if ($storedIp === null || $storedIp === '') {
            return $storedIp;
        }

        if (filter_var($storedIp, FILTER_VALIDATE_IP)) {
            return $storedIp;
        }

        $raw = base64_decode($storedIp, true);
        if ($raw === false) {
            return $storedIp;
        }

        [$key, $iv] = static::cryptoParams();
        $plain = openssl_decrypt($raw, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

        return $plain !== false ? $plain : $storedIp;
    }

    public function getDecryptedIpAttribute(): ?string
    {
        return static::decryptIp($this->ipAddress);
    }

    public static function recordVisit(
        $contentable,
        string $ipAddress,
        ?string $userAgent = null,
        ?string $countryCode = null,
        ?string $country = null
    ): void {
        $encryptedIp = static::encryptIp($ipAddress);

        $visitor = static::firstOrCreate(
            [
                'contentableType' => get_class($contentable),
                'contentableId' => $contentable->id,
                'ipAddress' => $encryptedIp,
            ],
            [
                'userAgent' => $userAgent,
                'countryCode' => $countryCode,
                'country' => $country,
                'createdAt' => now(),
            ]
        );

        if (!$visitor->wasRecentlyCreated && $visitor->country === null && $country !== null) {
            $visitor->update([
                'countryCode' => $countryCode,
                'country' => $country,
            ]);
        }
    }
}
