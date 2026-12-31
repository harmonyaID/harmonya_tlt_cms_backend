<?php

namespace App\Services\Visitor;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class VisitorCountryResolver
{
    /**
     * Resolve visitor ipAddress, countryCode, and country name using 2 modes:
     * 1. BE mode: CDN/proxy headers -> cached GeoIP lookup from public IP
     * 2. FE mode: fallback to ipAddress / countryCode / country sent by FE
     *
     * @return array{ipAddress: string, countryCode: ?string, country: ?string}
     */
    public function resolve(Request $request): array
    {
        $requestIp = (string) $request->ip();
        $isPublicRequestIp = (bool) filter_var(
            $requestIp,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        $feIp = trim((string) $request->input('ipAddress', ''));
        $ip = $isPublicRequestIp
            ? $requestIp
            : (filter_var($feIp, FILTER_VALIDATE_IP) ? $feIp : $requestIp);

        $countryCode = null;
        $country = null;

        // Mode 1a: CDN/proxy headers
        foreach (['CF-IPCountry', 'X-Vercel-IP-Country', 'X-Country-Code'] as $header) {
            $code = strtoupper(trim((string) $request->header($header, '')));
            if ($code !== '' && !in_array($code, ['XX', 'T1'], true) && preg_match('/^[A-Z]{2}$/', $code)) {
                $countryCode = $code;
                $country = $this->countryNameFromCode($code);
                break;
            }
        }

        // Mode 1b: Cached GeoIP lookup from public IP
        if ($country === null && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            $geo = Cache::remember("visitor_geo_{$ip}", now()->addDays(7), function () use ($ip) {
                try {
                    $response = Http::timeout(2)->get("http://ip-api.com/json/{$ip}", [
                        'fields' => 'status,country,countryCode',
                    ]);

                    if ($response->ok() && $response->json('status') === 'success') {
                        return [
                            'countryCode' => $response->json('countryCode') ?: null,
                            'country' => $response->json('country') ?: null,
                        ];
                    }
                } catch (\Throwable) {
                    // Non-blocking: tracking still succeeds even if geolocation fails
                }

                return ['countryCode' => null, 'country' => null];
            });

            $countryCode = $geo['countryCode'];
            $country = $geo['country'];
        }

        // Mode 2: Fallback to country / countryCode sent by FE
        if ($country === null) {
            $feCode = strtoupper(trim((string) $request->input('countryCode', '')));
            $feCountry = trim((string) $request->input('country', ''));

            if ($feCode !== '' && preg_match('/^[A-Z]{2}$/', $feCode)) {
                $countryCode = $feCode;
            }

            if ($feCountry !== '') {
                $country = $feCountry;
            } elseif ($countryCode !== null) {
                $country = $this->countryNameFromCode($countryCode);
            }
        }

        return [
            'ipAddress' => $ip,
            'countryCode' => $countryCode,
            'country' => $country,
        ];
    }

    private function countryNameFromCode(string $code): string
    {
        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-' . $code, 'en');
            if ($name && $name !== $code) {
                return $name;
            }
        }

        return $code;
    }
}
