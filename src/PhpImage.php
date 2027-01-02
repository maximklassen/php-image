<?php

declare(strict_types=1);

namespace Maximklassen;

use GdImage;
use InvalidArgumentException;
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

    private function getTypeFromExtension(string $extension): ?int
    {
        $extension = strtolower(ltrim(trim($extension), '.'));

        return match ($extension) {
            'gif'          => IMAGETYPE_GIF,
            'jpg', 'jpeg'  => IMAGETYPE_JPEG,
            'png'          => IMAGETYPE_PNG,
            'webp'         => IMAGETYPE_WEBP,
            'avif'         => IMAGETYPE_AVIF,
            default        => null,
        };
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
        $extension = strtolower(pathinfo($destination, PATHINFO_EXTENSION));
        if (empty($extension) || !in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'])) throw new InvalidArgumentException("The '$extension' file extension is not supported for the output file.");
        $this->extension = $extension === 'jpg' ? 'jpeg' : $extension;
        $this->type = $this->getTypeFromExtension($extension);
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

        $this->image = $tmp;
        $this->width = $width;
        $this->height = $height;
        $this->ratio = $width / $height;

        unset($tmp);

        return $this;
    }

    public function crop(int $width, int $height, ImageAlign $align = ImageAlign::Center, bool $cover = true): static
    {
        $destinationRatio = $width / $height;

        if ($cover) {
            if ($destinationRatio >= $this->ratio) {
                $this->resize(width: $width);
            } else {
                $this->resize(height: $height);
            }
        }

        $horizontal = $align->horizontal();
        $vertical = $align->vertical();

        $left = match ($horizontal) {
            'left' => 0,
            'right' => $this->width - $width,
            default => (int) floor(($this->width - $width) / 2),
        };

        $top = match ($vertical) {
            'top' => 0,
            'bottom' => $this->height - $height,
            default => (int) floor(($this->height - $height) / 2),
        };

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

        if ($this->type === IMAGETYPE_PNG || $this->type === IMAGETYPE_WEBP || $this->type === IMAGETYPE_AVIF) {
            imagesavealpha($this->image, true);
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

    public function label(string $labelSource, ImageAlign $align = ImageAlign::Center, int $offsetX = 0, int $offsetY = 0, ?LabelSize $size = null, float $opacity = 1): static
    {
        if ($opacity > 1 || $opacity < 0) throw new UnexpectedValueException("Opacity value must be between 0 and 1");

        $label = new self($labelSource);

        if ($size !== null) {
        match ($size->mode) {
            'pixels' => $label->resize(...[$size->height ? 'height' : 'width' => $size->value]),
            'scale' => $label->scale($size->value),
            'relative' => $label->resize((int)($this->width * $size->value)),
            default => null,
        };
    }

        $horizontal = $align->horizontal();
        $vertical = $align->vertical();

        $left = match ($horizontal) {
            'left' => $offsetX,
            'right' => $this->width - ($label->width + $offsetX),
            default => (int) floor(($this->width - $label->width) / 2),
        };

        $top = match ($vertical) {
            'top' => $offsetY,
            'bottom' => $this->height - ($label->height + $offsetY),
            default => (int) floor(($this->height - $label->height) / 2),
        };

        if ($this->type === IMAGETYPE_PNG || $this->type === IMAGETYPE_WEBP || $this->type === IMAGETYPE_AVIF) {
            imagesavealpha($this->image, true);
        }

        if ($opacity < 1) {
            if ($label->type === IMAGETYPE_PNG || $label->type === IMAGETYPE_WEBP || $label->type === IMAGETYPE_AVIF) {
                $alpha = (int) round(127 * (1 - $opacity));
                imagealphablending($label->image, false);
                imagesavealpha($label->image, true);
                var_dump($alpha);
                imagefilter($label->image, IMG_FILTER_COLORIZE, 0, 0, 0, $alpha);
            }
            else {
                $alpha = (int) round($opacity * 100);
                imagecopymerge($this->image, $label->image, $left, $top, 0, 0, $label->width, $label->height, $alpha);
                return $this;
            }
        }

        imagecopy($this->image, $label->image, $left, $top, 0, 0, $label->width, $label->height);

        return $this;
    }
}
