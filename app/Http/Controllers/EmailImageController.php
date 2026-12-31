<?php

// app/Http/Controllers/EmailImageController.php

namespace App\Http\Controllers;

use App\Models\EmailImage;
use Illuminate\Http\Response;

/** Serves a group email's picture. It never changes, so it is kept by every cache on the way. */
class EmailImageController extends Controller
{
    public function __invoke(string $image): Response
    {
        $image = EmailImage::findOrFail($image);

        return response(base64_decode($image->data), 200, [
            'Content-Type' => $image->mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
