<?php

// app/Support/WebAddress.php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Finishes off a web address typed the way people say it, "example.com". Most
 * sites are https, but some older ones only work as http, so it looks.
 */
class WebAddress
{
    public static function complete(?string $typed): ?string
    {
        $typed = trim((string) $typed);

        // Already has http:// or https://, or isn't a web address at all.
        if (preg_match('~^[a-z0-9-]+(\.[a-z0-9-]+)+([/?#]\S*)?$~i', $typed) !== 1) {
            return $typed === '' ? null : $typed;
        }

        foreach (["https://{$typed}", "http://{$typed}"] as $address) {
            if (self::answers($address)) {
                return $address;
            }
        }

        return "https://{$typed}";
    }

    /** Any reply will do, even "not allowed": it means the address works. */
    private static function answers(string $address): bool
    {
        try {
            Http::connectTimeout(4)->timeout(6)->withoutRedirecting()->get($address);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
