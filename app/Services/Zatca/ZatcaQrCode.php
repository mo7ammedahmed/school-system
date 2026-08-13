<?php

namespace App\Services\Zatca;

use App\Models\Invoice;
use App\Models\Setting;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Carbon;

/**
 * ZATCA (Saudi) e-invoicing — Phase 1 simplified tax invoice QR code.
 *
 * Renders the five-field TLV payload ZATCA's phase-1 QR standard specifies:
 *   1. seller name (school_name)
 *   2. VAT registration number
 *   3. invoice timestamp (ISO 8601, UTC)
 *   4. invoice total including VAT
 *   5. VAT amount
 * The concatenated TLV record is base64-encoded and drawn as a QR code:
 * SVG for the on-screen invoice document, a PNG data URI for the mPDF
 * export (which rasterises data-URI images reliably).
 *
 * Tuition amounts are treated as VAT-inclusive, so the VAT component is
 * derived from the total (total − total / (1 + rate/100)), rounded so the
 * parts always sum back to the total. A rate of 0 (education is VAT-exempt
 * in Saudi Arabia in many cases) yields a 0.00 VAT amount.
 *
 * The block is intentionally absent while the school has not configured a
 * VAT registration number — a tax invoice QR means nothing without one.
 */
class ZatcaQrCode
{
    public const DEFAULT_VAT_RATE = '15';

    /**
     * The configured VAT rate (percent), clamped to 0–100.
     */
    public static function vatRate(): float
    {
        $raw = (string) (Setting::get('vat_rate', self::DEFAULT_VAT_RATE) ?? self::DEFAULT_VAT_RATE);
        $rate = (float) $raw;

        return max(0.0, min(100.0, $rate));
    }

    /**
     * The VAT component of a VAT-inclusive total, rounded so that
     * (total − vat) + vat === total at two decimals.
     */
    public static function vatAmount(float $total, float $rate): float
    {
        if ($rate <= 0.0) {
            return 0.0;
        }

        $exclusive = round($total / (1 + $rate / 100), 2);

        return round($total - $exclusive, 2);
    }

    /**
     * ISO 8601 UTC timestamp of the invoice's issue time (created_at).
     */
    public static function issuedAt(Invoice $invoice): string
    {
        $created = $invoice->created_at
            ? Carbon::parse($invoice->created_at)
            : now();

        return $created->utc()->format('Y-m-d\TH:i:s\Z');
    }

    /**
     * The ZATCA TLV payload (base64) for an invoice.
     *
     * @param  string  $sellerName  School name as it must appear in the QR.
     * @param  string  $vatNumber  The school's VAT registration number.
     * @param  float  $vatRate  VAT percentage applied to the total.
     */
    public static function payload(Invoice $invoice, string $sellerName, string $vatNumber, float $vatRate): string
    {
        $total = (float) $invoice->amount;
        $vat = self::vatAmount($total, $vatRate);

        $tlv = self::tlv(1, self::fitBytes($sellerName, 255))
            .self::tlv(2, self::fitBytes($vatNumber, 255))
            .self::tlv(3, self::issuedAt($invoice))
            .self::tlv(4, number_format($total, 2, '.', ''))
            .self::tlv(5, number_format($vat, 2, '.', ''));

        return base64_encode($tlv);
    }

    /**
     * SVG markup for a QR payload — crisp at any size and prints cleanly
     * from the invoice document. The XML declaration is stripped so the
     * markup inlines cleanly into the React document.
     */
    public static function svg(string $payload): string
    {
        $renderer = new ImageRenderer(new RendererStyle(140, 4), new SvgImageBackEnd);
        $svg = (new Writer($renderer))->writeString($payload);

        return (string) preg_replace('/^\s*<\?xml[^?]*\?>\s*/', '', $svg);
    }

    /**
     * PNG data URI for a QR payload — embedded in the mPDF invoice via
     * <img src="data:image/png;base64,..."> (GD-backed).
     */
    public static function pngDataUri(string $payload): string
    {
        $renderer = new GDLibRenderer(160, 4);
        $png = (new Writer($renderer))->writeString($payload);

        return 'data:image/png;base64,'.base64_encode($png);
    }

    /**
     * The configured e-invoicing facts for an invoice, or null when the
     * school has not entered a VAT registration number (no QR, no block).
     *
     * @return array{registration_number: string, seller: string, vat_rate: float, vat_amount: string, total_with_vat: string, timestamp: string, payload: string}|null
     */
    public static function forInvoice(Invoice $invoice): ?array
    {
        $registration = trim((string) (Setting::get('vat_registration_number') ?? ''));

        if ($registration === '') {
            return null;
        }

        $rate = self::vatRate();
        $total = (float) $invoice->amount;
        $seller = trim((string) (Setting::get('school_name') ?? config('app.name')));

        return [
            'registration_number' => $registration,
            'seller' => $seller !== '' ? $seller : 'School',
            'vat_rate' => $rate,
            'vat_amount' => number_format(self::vatAmount($total, $rate), 2, '.', ''),
            'total_with_vat' => number_format($total, 2, '.', ''),
            'timestamp' => self::issuedAt($invoice),
            'payload' => self::payload($invoice, $seller !== '' ? $seller : 'School', $registration, $rate),
        ];
    }

    /**
     * The document facts for the on-screen invoice page (SVG QR).
     *
     * @return array{registration_number: string, seller: string, vat_rate: float, vat_amount: string, total_with_vat: string, timestamp: string, qr_svg: string}|null
     */
    public static function viewData(Invoice $invoice): ?array
    {
        $base = self::forInvoice($invoice);

        if ($base === null) {
            return null;
        }

        return [
            'registration_number' => $base['registration_number'],
            'seller' => $base['seller'],
            'vat_rate' => $base['vat_rate'],
            'vat_amount' => $base['vat_amount'],
            'total_with_vat' => $base['total_with_vat'],
            'timestamp' => $base['timestamp'],
            'qr_svg' => self::svg($base['payload']),
        ];
    }

    /**
     * The document facts for the mPDF export (PNG QR).
     *
     * @return array{registration_number: string, seller: string, vat_rate: float, vat_amount: string, total_with_vat: string, timestamp: string, qr_png: string}|null
     */
    public static function pdfData(Invoice $invoice): ?array
    {
        $base = self::forInvoice($invoice);

        if ($base === null) {
            return null;
        }

        return [
            'registration_number' => $base['registration_number'],
            'seller' => $base['seller'],
            'vat_rate' => $base['vat_rate'],
            'vat_amount' => $base['vat_amount'],
            'total_with_vat' => $base['total_with_vat'],
            'timestamp' => $base['timestamp'],
            'qr_png' => self::pngDataUri($base['payload']),
        ];
    }

    /**
     * A single ZATCA TLV record: tag byte, one-byte length, value bytes.
     */
    private static function tlv(int $tag, string $value): string
    {
        return chr($tag).chr(strlen($value)).$value;
    }

    /**
     * Truncate a value to fit the TLV one-byte length, character-safe so
     * multibyte (Arabic) seller names stay valid UTF-8.
     */
    private static function fitBytes(string $value, int $max): string
    {
        if (strlen($value) <= $max) {
            return $value;
        }

        $value = mb_substr($value, 0, $max);

        while (strlen($value) > $max) {
            $value = mb_substr($value, 0, -1);
        }

        return $value;
    }
}
