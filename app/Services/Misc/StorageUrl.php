<?php

namespace App\Services\Misc;

use Illuminate\Support\Facades\Storage;

/**
 * Makes stored absolute URLs portable across environments.
 *
 * Some content (JSON values, rich-text HTML) stores full URLs such as
 * https://dev.api.example.com/storage/images/pages/abc.jpg. When the DB is
 * moved to another env, that domain is wrong. This rewrites the host part of
 * any of our own storage URLs to the current env's public disk URL at read
 * time, so the DB never needs to be changed.
 */
class StorageUrl
{
    // Matches "<scheme>://<host>/storage/" only when followed by "images/",
    // i.e. files uploaded into this app's public disk.
    private const PATTERN = '#https?://[^/\s"\'<>]+/storage/(?=images/)#i';

    private static ?string $base = null;

    /**
     * Rewrite every own-storage URL inside a string or a nested array.
     */
    public static function rewrite($data)
    {
        if (is_array($data)) {
            foreach ($data as $k => $v) {
                $data[$k] = self::rewrite($v);
            }
            return $data;
        }

        if (is_string($data) && $data !== '' && stripos($data, '/storage/images/') !== false) {
            return preg_replace(self::PATTERN, self::base(), $data);
        }

        return $data;
    }

    private static function base(): string
    {
        return self::$base ??= rtrim(Storage::disk('public')->url(''), '/') . '/';
    }
}
