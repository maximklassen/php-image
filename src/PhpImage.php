<?php

declare(strict_types=1);

namespace Maximklassen;

use GdImage;
use UnexpectedValueException;

class PhpImage
{
    public function __construct(private string $file) {

        $this->file = $file;

        if (!is_file($this->file)) throw new UnexpectedValueException("'$file' is not file");

        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];
        $type = @exif_imagetype($this->file);

        if ($type === false || !in_array($type, $allowedTypes, true)) throw new UnexpectedValueException("File is not image");

        $imageSizeData = getimagesize($this->file);

        $this->width = $imageSizeData[0];
        $this->height = $imageSizeData[1];
        $this->mime = $imageSizeData['mime'];
        $this->size = filesize($this->file);
        $this->extension = image_type_to_extension($type, false);
        $this->image = $this->createImage();

    }

    private function createImage() : GdImage {
        $createFunction = 'imagecreatefrom' . $this->extension;
        return $createFunction($this->file);
    }

    private function saveImage(resource|string|null $source = null, int $quality = -1, int $filters = -1) : bool {
        $saveFunction = 'image' . $this->extension;
        return $saveFunction($this->file, $source, $quality, $filters);
    }

    public static function __callStatic($method, $parameters)
    {
        return (new static)->$method(...$parameters);
    }
}