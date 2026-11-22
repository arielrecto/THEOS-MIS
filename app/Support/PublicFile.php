<?php

namespace App\Support;

/**
 * The one place that turns a stored upload path into a browser URL.
 *
 * Uploads in this app are stored in two formats:
 *  - disk-relative paths on the "public" disk, e.g. "employees/abc.png", "payment-qr/abc.png"
 *  - paths that already include the web prefix, e.g. "/storage/announcements/4.jpg"
 * Full URLs (http/https/data:) are passed through untouched.
 *
 * URLs are built from the current request host (asset()), not APP_URL, so images keep working
 * when APP_URL is misconfigured on a server. Requires `php artisan storage:link` (public/storage).
 */
class PublicFile
{
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (preg_match('#^(https?:)?//|^data:#i', $path)) {
            return $path;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');

        // Already a web path under /storage (or another public/ folder) — just make it absolute.
        if (str_starts_with($path, 'storage/') || is_file(public_path($path))) {
            return asset($path);
        }

        return asset('storage/' . $path);
    }
}
