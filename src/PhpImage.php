<?php

declare(strict_types=1);

namespace Maximklassen;

use GdImage;
use UnexpectedValueException;

class PhpImage
{
    public int $width;
    public int $height;
    public string $mime;
    public int $size;
    public string $extension;
    public GdImage $image;

    public function __construct(private string $source)
    {

        $this->source = $source;

        if (!is_file($this->source)) throw new UnexpectedValueException("'$this->source' is not file");

        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP];
        $type = @exif_imagetype($this->source);

        if ($type === false || !in_array($type, $allowedTypes, true)) throw new UnexpectedValueException("File is not image");

        $imageSizeData = getimagesize($this->source);

        $this->width = $imageSizeData[0];
        $this->height = $imageSizeData[1];
        $this->mime = $imageSizeData['mime'];
        $this->size = filesize($this->source);
        $this->extension = image_type_to_extension($type, false);
        $this->image = $this->createImage();
    }

    private function createImage(): GdImage
    {
        $createFunction = 'imagecreatefrom' . $this->extension;
        return $createFunction($this->source);
    }

    private function saveImage(GdImage|string|null $destination = null, int $quality = -1, int $filters = -1): bool
    {
        $saveFunction = 'image' . $this->extension;
        return $saveFunction($this->image, $destination, $quality, $filters);
    }

    public function saveFile(string $destination, int $quality = -1, int $filters = -1): string|null
    {
        return $this->saveImage($destination, $quality, $filters) ? $destination : null;
    }

    public function saveStream(int $quality = -1, int $filters = -1): bool
    {
        return $this->saveImage(null, $quality, $filters);
    }

    public function crop(int $width, int $height, array|null $position = null): static
    {
        if (empty($position)) {
            $position = ['center', 'center'];
        }
        if (empty($position[0]) || !in_array($position[0], ['center', 'left', 'right'])) {
            $position[0] = 'center';
        }
        if (empty($position[1]) || !in_array($position[1], ['center', 'top', 'bottom'])) {
            $position[1] = 'center';
        }

        $left = $top = 0;
        if ($position[0] == 'center') $left = floor(($this->width - $width) / 2);
        if ($position[0] == 'right') $left = $this->width - $width;
        if ($position[1] == 'center') $top = floor(($this->height - $height) / 2);
        if ($position[1] == 'bottom') $top = $this->height - $height;

        $rect = [
            'x'      => $left,
            'y'      => $top,
            'width'  => $width,
            'height' => $height,
        ];

        imagealphablending($this->image, false);
        imagesavealpha($this->image, true);

        $cropped = imagecrop($this->image, $rect);
        if ($cropped !== false) {
            $this->image = $cropped;
            imagealphablending($this->image, false);
            imagesavealpha($this->image, true);
        }

        return $this;
    }
}
