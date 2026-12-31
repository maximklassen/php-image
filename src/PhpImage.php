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
    private GdImage $image;
    private int $type;
    private float $ratio;

    public function __construct(private string $source)
    {
        if (!is_file($this->source)) throw new UnexpectedValueException("'$this->source' is not file");

        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP, IMAGETYPE_AVIF];
        $this->type = @exif_imagetype($this->source);

        if ($this->type === false || !in_array($this->type, $allowedTypes, true)) throw new UnexpectedValueException("File is not image");

        $imageSizeData = getimagesize($this->source);

        $this->width = $imageSizeData[0];
        $this->height = $imageSizeData[1];
        $this->mime = $imageSizeData['mime'];
        $this->size = filesize($this->source);
        $this->extension = image_type_to_extension($this->type, false);
        $this->image = $this->createImage();
        $this->ratio = $this->width / $this->height;
    }

    public function orient(): static
    {
        $exifData = exif_read_data($this->source);
        if (!empty($exifData) && !empty($exifData['Orientation'])) {
            switch ($exifData['Orientation']) {
                case 2:
                    imageflip($this->image, IMG_FLIP_HORIZONTAL);
                    break;
                
                case 3:
                    $this->image = imagerotate($this->image, 180, 0);
                    break;
                
                case 4:
                    imageflip($this->image, IMG_FLIP_VERTICAL);
                    break;
                
                case 5:
                    imageflip($this->image, IMG_FLIP_VERTICAL);
                    if ($this->image = imagerotate($this->image, -90, 0)) {
                        [$this->width, $this->height] = [$this->height, $this->width];
                        $this->ratio = 1 / $this->ratio;
                    }
                    break;
                
                case 6:
                    if ($this->image = imagerotate($this->image, -90, 0)) {
                        [$this->width, $this->height] = [$this->height, $this->width];
                        $this->ratio = 1 / $this->ratio;
                    }
                    break;
                
                case 7:
                    imageflip($this->image, IMG_FLIP_HORIZONTAL);
                    if ($this->image = imagerotate($this->image, -90, 0)) {
                        [$this->width, $this->height] = [$this->height, $this->width];
                        $this->ratio = 1 / $this->ratio;
                    }
                    break;
                
                case 8:
                    if ($this->image = imagerotate($this->image, 90, 0)) {
                        [$this->width, $this->height] = [$this->height, $this->width];
                        $this->ratio = 1 / $this->ratio;
                    }
                    break;
                
                default:
                    break;
            }
        }
        return $this;
    }

    private function createImage(): GdImage
    {
        $createFunction = 'imagecreatefrom' . $this->extension;
        return $createFunction($this->source);
    }

    private function saveImage(GdImage|string|null $destination = null, int $quality = -1, int $extra = -1): bool
    {
        $saveFunction = 'image' . $this->extension;
        $params = [$this->image, $destination];
        if ($this->type !== IMAGETYPE_GIF) $params[] = $quality;
        if ($this->type === IMAGETYPE_PNG || $this->type === IMAGETYPE_AVIF) $params[] = $extra;
        return $saveFunction(...$params);
    }

    public function saveFile(string $destination, int $quality = -1): string|null
    {
        return $this->saveImage($destination, $quality) ? $destination : null;
    }

    public function saveStream(int $quality = -1): bool
    {
        return $this->saveImage(null, $quality);
    }

    public function resize(?int $width = null, ?int $height = null): static
    {
        if ($height !== null && $height <= 0) throw new UnexpectedValueException("The image height must be greater than 0");
        if ($width !== null && $width <= 0) throw new UnexpectedValueException("The image width must be greater than 0");

        if ($width === null && $height === null) {
            return $this;
        }

        if ($width === null) {
            $width = (int)round($height * $this->ratio);
        } elseif ($height === null) {
            $height = (int)round($width / $this->ratio);
        }

        $tmp = imagecreatetruecolor($width, $height);

        if ($this->type === IMAGETYPE_PNG || $this->type === IMAGETYPE_WEBP || $this->type === IMAGETYPE_AVIF) {
            imagealphablending($tmp, false);
            imagesavealpha($tmp, true);
            $transparent = imagecolorallocatealpha($tmp, 0, 0, 0, 127);
            imagefilledrectangle($tmp, 0, 0, $width, $height, $transparent);
        }

        imagecopyresampled($tmp, $this->image, 0, 0, 0, 0, $width, $height, $this->width, $this->height);

        if ($this->type === IMAGETYPE_PNG || $this->type === IMAGETYPE_WEBP || $this->type === IMAGETYPE_AVIF) {
            imagesavealpha($this->image, true);
        }

        $this->image = $tmp;
        $this->width = $width;
        $this->height = $height;
        $this->ratio = $width / $height;

        unset($tmp);

        return $this;
    }

    public function crop(int $width, int $height, ?array $position = null, bool $cover = true): static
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
        
        $destinationRatio = $width / $height;

        if ($cover) {
            if ($destinationRatio >= $this->ratio) {
                $this->resize(width: $width);
            } else {
                $this->resize(height: $height);
            }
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

        if ($this->type === IMAGETYPE_PNG || $this->type === IMAGETYPE_WEBP || $this->type === IMAGETYPE_AVIF) {
            imagealphablending($this->image, false);
            imagesavealpha($this->image, true);
        }

        $cropped = imagecrop($this->image, $rect);
        if ($cropped !== false) {
            $this->image = $cropped;
            $this->ratio = $destinationRatio;
        }

        return $this;
    }

    public function scale(float $factor): static
    {
        if ($factor <= 0) throw new UnexpectedValueException("The scale factor must be greater than 0");

        $width = (int)round($this->width * $factor);
        $height = (int)round($this->height * $factor);
        
        return $this->resize($width, $height);
    }

    public function resizeMaxDimension(int $size): static
    {
        if ($size <= 0) throw new UnexpectedValueException("The image size must be greater than 0");

        $dimension = $this->ratio >= 1 ? 'width' : 'height';

        return $this->resize(...[$dimension => $size]);
    }

    public function resizeMinDimension(int $size): static
    {
        if ($size <= 0) throw new UnexpectedValueException("The image size must be greater than 0");

        $dimension = $this->ratio <= 1 ? 'width' : 'height';

        return $this->resize(...[$dimension => $size]);
    }
}
