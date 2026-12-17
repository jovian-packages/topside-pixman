<?php

namespace Jovian\Graphics\Pixman\Muxing;

use pixman_image;
use Surface\Contracts\Drawing\PixelFormat;
use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Surface\Contracts\Drawing\Commands\Rect;
use Surface\Contracts\Muxing\PixelConverter;
use Surface\Contracts\Muxing\PixelConversion;

/**
 * Converts pixels with pixman: an image is made over each address, and the rectangle is composited from
 * one to the other with PIXMAN_OP_SRC, which replaces what was there.
 */
class PixmanConverter implements PixelConverter
{
    public function conversions(): array
    {
        return [
            new PixelConversion(PixelFormat::ARGB8888, PixelFormat::ABGR8888),
            new PixelConversion(PixelFormat::ARGB8888, PixelFormat::XBGR8888),
            new PixelConversion(PixelFormat::ARGB8888, PixelFormat::RGB888),
            new PixelConversion(PixelFormat::ARGB8888, PixelFormat::RGB565),
        ];
    }

    /**
     * pixman reads and writes rows as 32-bit words, so a row is a multiple of four bytes.
     */
    public function pitch(PixelConversion $conversion, int $width): int
    {
        $bytes = match ($conversion->to) {
            PixelFormat::RGB565 => $width * 2,
            PixelFormat::RGB888 => $width * 3,
            default => $width * 4,
        };

        return intdiv($bytes + 3, 4) * 4;
    }

    public function convert(
        PixelConversion $conversion,
        SurfaceGeometry $size,
        PixelMemory $source,
        PixelMemory $target,
        Rect $area,
    ): bool {
        $from = $this->image($conversion->from, $size, $source);
        $to = $this->image($conversion->to, $size, $target);
        $results = !is_null($from) && !is_null($to);

        if ($results) {
            $x = (int) $area->x;
            $y = (int) $area->y;

            pixman_image_composite32(
                PIXMAN_OP_SRC, $from, null, $to,
                $x, $y, 0, 0, $x, $y,
                (int) $area->width, (int) $area->height,
            );
        }

        return $results;
    }

    /**
     * Nothing is kept: each image lives for one conversion, and pixman has no library state to let go.
     */
    public function release(): void {}

    /**
     * An image over memory that stays its owner's; null when the memory does not lie on 32-bit words.
     */
    private function image(PixelFormat $format, SurfaceGeometry $size, PixelMemory $memory): ?pixman_image
    {
        $code = match ($format) {
            PixelFormat::ARGB8888 => PIXMAN_a8r8g8b8,
            PixelFormat::ABGR8888 => PIXMAN_a8b8g8r8,
            PixelFormat::XBGR8888 => PIXMAN_x8b8g8r8,
            PixelFormat::RGB888 => PIXMAN_r8g8b8,
            PixelFormat::RGB565 => PIXMAN_r5g6b5,
            default => null,
        };

        if (is_null($code) || $memory->address % 4 !== 0 || $memory->pitch % 4 !== 0) {
            return null;
        }

        return pixman_image_create_bits_no_clear($code, $size->width, $size->height, $memory->address, $memory->pitch);
    }
}
