<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Menghasilkan data URI logo resmi agar selalu tampil di DomPDF lintas OS. */
    protected function pdfLogo(): string
    {
        $path = public_path(config('pokjar.logo'));
        if (is_file($path)) {
            $mime = mime_content_type($path) ?: 'image/png';

            return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
        }

        return asset(config('pokjar.logo'));
    }
}
