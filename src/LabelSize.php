<?php

declare(strict_types=1);

namespace Maximklassen;

final readonly class LabelSize
{
    private function __construct(
        public int|float $value,
        public string $mode,
        public bool $height = false,
    ) {}

    public static function pixels(int $size, bool $height = false): self
    {
        return new self($size, 'pixels', $height);
    }

    public static function scale(float $factor): self
    {
        return new self($factor, 'scale');
    }

    public static function relative(float $factor): self
    {
        return new self($factor, 'relative');
    }
}
