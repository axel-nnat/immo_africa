<?php

declare(strict_types=1);

namespace App\Services\Bookings;

use App\Models\Booking;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class BookingVoucherService
{
    public function __construct(private readonly BookingQrTokenService $tokens) {}

    /**
     * @return array{token: string, svg: string}
     */
    public function issue(Booking $booking): array
    {
        $token = $this->tokens->issue($booking);
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 4), new SvgImageBackEnd));

        return [
            'token' => $token,
            'svg' => $writer->writeString($token),
        ];
    }
}
