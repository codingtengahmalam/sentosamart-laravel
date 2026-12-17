<?php

namespace App\Monitoring\Reports;

use Illuminate\Support\Facades\Vite;

/**
 * The CSS a PDF Report is printed with, inlined because Gotenberg's Chromium cannot reach the
 * app: the compiled app CSS (Nabita tokens and the Tailwind classes the Report view uses) from
 * the Vite build, and the self-hosted Inter faces as data URIs. Without a fonts manifest the
 * Report falls back to the system sans-serif. Needs `npm run build`.
 */
class ReportStylesheet
{
    private ?string $css = null;

    public function css(): string
    {
        return $this->css ??= Vite::content('resources/css/app.css')."\n".$this->fonts();
    }

    /**
     * The Inter faces of the fonts manifest, in WOFF2 only (Chromium reads it), each embedded.
     */
    private function fonts(): string
    {
        $manifestPath = public_path('build/fonts-manifest.json');

        if (! is_file($manifestPath)) {
            return '';
        }

        $stylePath = public_path('build/'.(json_decode((string) file_get_contents($manifestPath), true)['style']['file'] ?? ''));

        if (! is_file($stylePath)) {
            return '';
        }

        $faces = (string) preg_replace('/@font-face\s*\{[^}]*format\("woff"\)[^}]*\}/', '', (string) file_get_contents($stylePath));

        return (string) preg_replace_callback(
            '/url\("(\/build\/[^"]+\.woff2)"\)/',
            fn (array $match): string => is_file(public_path($match[1]))
                ? 'url("data:font/woff2;base64,'.base64_encode((string) file_get_contents(public_path($match[1]))).'")'
                : $match[0],
            $faces,
        );
    }
}
