<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR code generator (SVG output - no GD / Imagick extension needed).
 */
class Qr
{
    /** Inline <svg> markup, ready to echo in Blade with {!! !!} */
    public static function svg(string $text, int $size = 180): string
    {
        $renderer = new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd());
        $svg      = (new Writer($renderer))->writeString($text);

        // remove the leading XML declaration so the SVG can be embedded in HTML
        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg) ?? $svg;
    }

    /** data: URI to use inside <img src=""> (used in the PDF). */
    public static function dataUri(string $text, int $size = 180): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(self::svg($text, $size));
    }
}
