<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class PublicStoreFileController extends Controller
{
    public function tenant(string $path)
    {
        abort_unless(tenancy()->initialized, 404);

        return $this($path);
    }

    public function __invoke(string $path)
    {
        abort_if(preg_match('~(?:^|/)\.{1,2}(?:/|$)|[\\\\\x00-\x1f]~', $path), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->fileExists($path), 404);

        $headers = ['X-Content-Type-Options' => 'nosniff'];
        $inline = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/avif', 'application/pdf'];

        if (in_array($disk->mimeType($path), $inline, true)) {
            return $disk->response($path, headers: $headers);
        }

        return $disk->download($path, headers: $headers);
    }
}
