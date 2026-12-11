<?php

namespace App\Support;

use chillerlan\QRCode\QRCode;

class TicketQrCode
{
    public static function svg(string $token, int $size = 200): string
    {
        $rendered = (new QRCode)->render($token);
        $dataUriPrefix = 'data:image/svg+xml;base64,';
        $svg = str_starts_with($rendered, $dataUriPrefix)
            ? base64_decode(substr($rendered, strlen($dataUriPrefix)), true)
            : $rendered;

        if (! is_string($svg) || ! str_starts_with(ltrim($svg), '<')) {
            throw new \RuntimeException('QR code renderer did not return valid SVG markup.');
        }

        return preg_replace(
            '/<svg\b/',
            '<svg width="'.$size.'" height="'.$size.'" role="img" aria-label="QR e-tiket"',
            $svg,
            1,
        ) ?? $svg;
    }

    public static function dataUri(string $token, int $size = 200): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($token, $size));
    }
}
