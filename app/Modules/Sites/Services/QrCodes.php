<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\ImagickImageBackEnd;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererInterface;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use RuntimeException;

/**
 * QR codes for the share kit (P2-13), drawn with bacon/bacon-qr-code: black on white with
 * the standard quiet zone, and error correction level M, so a printed code still reads
 * when it is slightly damaged.
 *
 * SVG is drawn by the library itself. PNG goes through GD, the image library the media
 * conversions already need, or Imagick when GD is missing.
 */
final class QrCodes
{
    public const int SVG_SIZE = 512;

    public const int PNG_SIZE = 1024;

    public const int MARGIN = 4;

    public function svg(string $text): string
    {
        return $this->write(new ImageRenderer(new RendererStyle(self::SVG_SIZE, self::MARGIN), new SvgImageBackEnd), $text);
    }

    /**
     * The SVG without its XML declaration, to print inside an HTML page.
     */
    public function inlineSvg(string $text): string
    {
        return trim((string) preg_replace('/^<\?xml[^>]*\?>/', '', $this->svg($text)));
    }

    /**
     * @throws RuntimeException when neither GD nor Imagick is installed
     */
    public function png(string $text): string
    {
        if (extension_loaded('gd')) {
            return $this->write(new GDLibRenderer(self::PNG_SIZE, self::MARGIN), $text);
        }

        if (extension_loaded('imagick')) {
            return $this->write(new ImageRenderer(new RendererStyle(self::PNG_SIZE, self::MARGIN), new ImagickImageBackEnd('png')), $text);
        }

        throw new RuntimeException('PNG QR codes need the GD or the Imagick extension.');
    }

    private function write(RendererInterface $renderer, string $text): string
    {
        return (new Writer($renderer))->writeString($text, Encoder::DEFAULT_BYTE_MODE_ENCODING, ErrorCorrectionLevel::M());
    }
}
