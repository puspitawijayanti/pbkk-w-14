<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

class QRCodeService
{
    public static function dataUri(string $data, int $size = 240): string
    {
        $result = (new Builder(
            writer: new PngWriter(),
            data: $data,
            size: $size,
            margin: 6,
        ))->build();

        return $result->getDataUri();
    }

    /** Token acak tak tertebak (bukan nomor urut). */
    public static function newToken(): string
    {
        return bin2hex(random_bytes(24));
    }
}
