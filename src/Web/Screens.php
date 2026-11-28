<?php

declare(strict_types=1);

namespace App\Web;

/**
 * Markup for board screenshots in the Terminal frame. The captures are 1280×800, two device
 * pixels per VGA pixel of an 80×25 screen, so they are shown at exactly half size (640×400)
 * and every VGA pixel stays one CSS pixel. Anything 720px wide or less is shown at full size.
 */
final class Screens
{
    /** @return array{?int, ?int} */
    public static function displaySize(
        ?int $width,
        ?int $height,
    ): array {
        if ($width === null || $height === null) {
            return [null, null];
        }

        if ($width > 720) {
            return [
                intdiv($width, 2),
                intdiv($height, 2),
            ];
        }

        return [$width, $height];
    }

    public static function frame(
        string $src,
        string $alt,
        ?int $width,
        ?int $height,
        bool $lazy = true,
        ?string $caption = null,
        ?string $title = null,
    ): string {
        [$displayWidth, $displayHeight] = self::displaySize(
            $width,
            $height,
        );

        $frame = sprintf(
            '<%1$s class="cr-term shot"%2$s>%3$s<div class="shot__body"><img src="%4$s" alt="%5$s"%6$s%7$s decoding="async"></div></%1$s>',
            $caption === null ? 'figure' : 'div',
            $displayWidth !== null ? sprintf(' style="--shot-width: %dpx"', $displayWidth) : '',
            self::title($title ?? $alt),
            htmlspecialchars($src),
            htmlspecialchars($alt),
            $displayWidth !== null ? sprintf(' width="%d" height="%d"', $displayWidth, $displayHeight) : '',
            $lazy ? ' loading="lazy"' : '',
        );

        if ($caption === null) {
            return $frame;
        }

        return sprintf(
            '<figure class="shot-figure"%s>%s<figcaption>%s</figcaption></figure>',
            $displayWidth !== null ? sprintf(' style="--shot-width: %dpx"', $displayWidth) : '',
            $frame,
            $caption,
        );
    }

    /** The box-drawn title row: ╔═╡ name ╞════╗. Decoration only; the image carries the alt text. */
    public static function title(string $name): string
    {
        return sprintf(
            '<div class="cr-term__title" aria-hidden="true">╔═╡ <span class="name">%s</span> ╞<span class="fill">%s</span>╗</div>',
            htmlspecialchars($name),
            str_repeat('═', 120),
        );
    }
}
