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

    public static function hashIp(string $ipAddress): string
    {
        $secret = (string) config('services.visitor.hash_secret', 'tlt-visitor-salt-v1');

        // 44-char base64 SHA-256 HMAC fits within content_visitors.ipAddress VARCHAR(45)
        return base64_encode(hash_hmac('sha256', trim($ipAddress), $secret, true));
    }

    public static function recordVisit(
        $contentable,
        string $ipAddress,
        ?string $userAgent = null,
        ?string $countryCode = null,
        ?string $country = null
    ): void {
        $hashedIp = static::hashIp($ipAddress);

        $visitor = static::firstOrCreate(
            [
                'contentableType' => get_class($contentable),
                'contentableId' => $contentable->id,
                'ipAddress' => $hashedIp,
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
