<?php

namespace App\Support;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;

class Qr
{
    /** SVG data URI, so printing a receipt never depends on the GD extension. */
    public static function svgDataUri(string $data, int $size = 180): string
    {
        return Builder::create()->writer(new SvgWriter)->data($data)->size($size)->margin(0)->build()->getDataUri();
    }
}
