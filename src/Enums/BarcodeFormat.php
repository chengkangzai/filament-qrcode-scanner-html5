<?php

namespace CCK\FilamentQrcodeScannerHtml5\Enums;

/**
 * Barcode formats supported by the html5-qrcode library.
 *
 * The case values MUST match `Html5QrcodeSupportedFormats` in html5-qrcode: they
 * are passed to the scanner as `formatsToSupport` and used to map a scan result
 * back to a format.
 *
 * @see https://github.com/mebjas/html5-qrcode/blob/master/src/core.ts
 */
enum BarcodeFormat: int
{
    case QRCode = 0;
    case Aztec = 1;
    case Codabar = 2;
    case Code39 = 3;
    case Code93 = 4;
    case Code128 = 5;
    case DataMatrix = 6;
    case ITF = 8;
    case Ean13 = 9;
    case Ean8 = 10;
    case Pdf417 = 11;
    case UpcA = 14;
    case UpcE = 15;

    public function getLabel(): string
    {
        return match ($this) {
            self::QRCode => 'QR Code',
            self::Aztec => 'Aztec',
            self::Codabar => 'Codabar',
            self::Code39 => 'Code 39',
            self::Code93 => 'Code 93',
            self::Code128 => 'Code 128',
            self::DataMatrix => 'Data Matrix',
            self::ITF => 'ITF (Interleaved 2 of 5)',
            self::Ean13 => 'EAN-13',
            self::Ean8 => 'EAN-8',
            self::Pdf417 => 'PDF417',
            self::UpcA => 'UPC-A',
            self::UpcE => 'UPC-E',
        };
    }

    public static function fromHtml5QrcodeFormat(int $format): ?self
    {
        return self::tryFrom($format);
    }
}
