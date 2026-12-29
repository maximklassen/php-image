<?php

declare(strict_types=1);

namespace Maximklassen;

use GdImage;
use UnexpectedValueException;

class PhpImage
{
    public function __construct(private string $file) {

        $this->file = $file;
    }

    public static function __callStatic($method, $parameters)
    {
        return (new static)->$method(...$parameters);
    }
}