<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;

class QrCodeService
{
    /**
     * Render a QR code as inline SVG markup (no GD, no external service).
     */
    public function svg(string $data, int $size = 240, int $margin = 0): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle($size, $margin),
            new SvgImageBackEnd(),
        ));

        return $writer->writeString($data);
    }

    /**
     * Data URI usable directly in <img src="...">.
     */
    public function dataUri(string $data, int $size = 240, int $margin = 0): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($this->svg($data, $size, $margin));
    }

    /**
     * Store a QR code as an SVG file on the public disk and return its URL.
     */
    public function store(string $data, string $path, int $size = 400): string
    {
        $path = Str::finish($path, '.svg');

        \Illuminate\Support\Facades\Storage::disk('public')->put($path, $this->svg($data, $size));

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    }
}
