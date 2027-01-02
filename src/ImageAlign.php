<?php

declare(strict_types=1);

namespace Maximklassen;

enum ImageAlign: string
{
    case TopLeft = 'top-left';
    case Top = 'top-center';
    case TopRight = 'top-right';

    case Left = 'center-left';
    case Center = 'center';
    case Right = 'center-right';

    case BottomLeft = 'bottom-left';
    case Bottom = 'bottom-center';
    case BottomRight = 'bottom-right';

    public function horizontal(): string
    {
        return match ($this) {
            self::TopLeft,
            self::Left,
            self::BottomLeft => 'left',

            self::TopRight,
            self::Right,
            self::BottomRight => 'right',

            default => 'center',
        };
    }

    public function vertical(): string
    {
        return match ($this) {
            self::TopLeft,
            self::Top,
            self::TopRight => 'top',

            self::BottomLeft,
            self::Bottom,
            self::BottomRight => 'bottom',

            default => 'center',
        };
    }
}
