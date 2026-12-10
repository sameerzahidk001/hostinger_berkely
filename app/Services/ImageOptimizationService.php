<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ImageOptimizationService
{
    /** @var array<string, int> */
    private array $variantWidths = [
        'thumb' => 400,
        'card' => 800,
        'banner' => 1600,
    ];

    public function optimizeUploadedFile(UploadedFile $file, string $destinationPath, ?string $preferredName = null): array
    {
        $originalName = $preferredName ?: $file->getClientOriginalName();
        $base = pathinfo($originalName, PATHINFO_FILENAME);
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $slug = Str::slug($base) ?: 'image';
        $fileName = $slug . '-' . time() . '.' . $ext;

        if (! is_dir($destinationPath)) {
            @mkdir($destinationPath, 0755, true);
        }

        $target = rtrim($destinationPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fileName;
        $file->move($destinationPath, $fileName);

        $variants = [];
        if ($this->gdAvailable() && $this->isRasterImage($ext)) {
            $this->compressInPlace($target, $ext);
            $variants = $this->createVariants($target, $destinationPath, $slug, $ext);
        }

        return [
            'filename' => $fileName,
            'path' => $target,
            'variants' => $variants,
        ];
    }

    public function optimizeExistingPath(string $absolutePath): array
    {
        if (! is_file($absolutePath) || ! $this->gdAvailable()) {
            return [];
        }

        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        if (! $this->isRasterImage($ext)) {
            return [];
        }

        // Path-brand / header logos: never recompress (PNG transparency breaks in GD).
        $norm = strtolower(str_replace('\\', '/', $absolutePath));
        $base = strtolower(basename($absolutePath));
        if (
            str_starts_with($base, 'path-brand-')
            || str_contains($base, 'logo')
            || str_contains($norm, '/images/path-brand')
            || str_contains($norm, '/images/events/')
        ) {
            return [];
        }

        $size = (int) (@filesize($absolutePath) ?: 0);
        $dir = dirname($absolutePath);
        $slug = pathinfo($absolutePath, PATHINFO_FILENAME);

        // Already small enough — keep original bytes (avoids PNG palette corruption),
        // but still refresh WebP/variants so live banners do not keep a stale sibling.
        if ($size > 0 && $size <= 190 * 1024) {
            $this->purgeDerivatives($absolutePath, false);
            $this->writeWebpSibling($absolutePath, $ext);
            return $this->createVariants($absolutePath, $dir, $slug, $ext);
        }

        $this->purgeDerivatives($absolutePath, false);
        $this->compressInPlace($absolutePath, $ext);

        return $this->createVariants($absolutePath, $dir, $slug, $ext);
    }

    /**
     * Force-rebuild WebP + responsive variants from the current raster on disk.
     * Used when an admin re-selects / re-saves a course banner so the live page
     * cannot keep serving an older compressed sibling.
     */
    public function refreshDerivatives(string $absolutePath): array
    {
        if (! is_file($absolutePath) || ! $this->gdAvailable()) {
            return [];
        }

        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        if (! $this->isRasterImage($ext) || $ext === 'webp' || $ext === 'gif') {
            return [];
        }

        $this->purgeDerivatives($absolutePath, false);

        $size = (int) (@filesize($absolutePath) ?: 0);
        $dir = dirname($absolutePath);
        $slug = pathinfo($absolutePath, PATHINFO_FILENAME);

        if ($size > 190 * 1024) {
            $this->compressInPlace($absolutePath, $ext);
        } else {
            $this->writeWebpSibling($absolutePath, $ext);
        }

        return $this->createVariants($absolutePath, $dir, $slug, $ext);
    }

    public function srcsetForPublicPath(?string $publicPath): ?string
    {
        $publicPath = ltrim((string) $publicPath, '/');
        if ($publicPath === '' || str_contains($publicPath, '..')) {
            return null;
        }

        $ext = strtolower(pathinfo($publicPath, PATHINFO_EXTENSION));
        if (! $this->isRasterImage($ext)) {
            return null;
        }

        // If $publicPath is already a preferred .webp, compare variants against the raster sibling.
        $sourceRel = $publicPath;
        if (in_array($ext, ['webp', 'avif'], true)) {
            foreach (['jpg', 'jpeg', 'png'] as $rasterExt) {
                $cand = preg_replace('/\.(webp|avif)$/i', '.' . $rasterExt, $publicPath);
                if ($cand && is_file(public_path($cand))) {
                    $sourceRel = $cand;
                    break;
                }
            }
        }

        $dir = str_replace('\\', '/', dirname($publicPath));
        $slug = pathinfo($publicPath, PATHINFO_FILENAME);
        $dir = $dir === '.' ? '' : $dir . '/';

        $parts = [];
        foreach ($this->variantWidths as $name => $width) {
            foreach ([$ext, 'jpg', 'jpeg', 'webp'] as $tryExt) {
                $rel = $dir . $slug . '-' . $name . '.' . $tryExt;
                if (! is_file(public_path($rel)) || (@filesize(public_path($rel)) ?: 0) <= 0) {
                    continue;
                }
                if (function_exists('media_derivative_is_fresh') && ! media_derivative_is_fresh($sourceRel, $rel)) {
                    continue;
                }
                $parts[] = asset($rel) . ' ' . $width . 'w';
                break;
            }
        }

        $fallbackRel = function_exists('media_derivative_is_fresh') && ! media_derivative_is_fresh($sourceRel, $publicPath)
            ? $sourceRel
            : $publicPath;
        if (is_file(public_path($fallbackRel)) && (@filesize(public_path($fallbackRel)) ?: 0) > 0) {
            $parts[] = asset($fallbackRel) . ' 1920w';
        }

        if (count($parts) < 2) {
            return null;
        }

        return implode(', ', $parts);
    }

    public function webpUrl(?string $publicPath): ?string
    {
        $publicPath = ltrim((string) $publicPath, '/');
        if ($publicPath === '') {
            return null;
        }

        $webpRel = preg_replace('/\.(jpe?g|png)$/i', '.webp', $publicPath);
        if (! $webpRel || $webpRel === $publicPath) {
            return null;
        }

        if (function_exists('media_derivative_is_fresh')) {
            if (! media_derivative_is_fresh($publicPath, $webpRel)) {
                return null;
            }
        } else {
            $abs = public_path($webpRel);
            if (! is_file($abs) || (@filesize($abs) ?: 0) <= 0) {
                return null;
            }
        }

        return asset($webpRel);
    }

    /** Remove WebP/AVIF siblings and -thumb/-card/-banner variants for this stem. */
    public function purgeDerivatives(string $absolutePath, bool $includeSourceWebp = true): void
    {
        $dir = dirname($absolutePath);
        $stem = pathinfo($absolutePath, PATHINFO_FILENAME);
        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        if ($includeSourceWebp || ! in_array($ext, ['webp', 'avif'], true)) {
            foreach (['webp', 'avif'] as $dExt) {
                $p = $dir . DIRECTORY_SEPARATOR . $stem . '.' . $dExt;
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }

        foreach (array_keys($this->variantWidths) as $name) {
            foreach (['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'] as $dExt) {
                $p = $dir . DIRECTORY_SEPARATOR . $stem . '-' . $name . '.' . $dExt;
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }
    }

    private function writeWebpSibling(string $path, string $ext): void
    {
        if (! function_exists('imagewebp') || ! in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return;
        }

        $webpPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
        if (! $webpPath) {
            return;
        }

        try {
            $image = $this->loadImage($path, $ext);
            if (! $image) {
                return;
            }
            $fw = imagesx($image);
            $fh = imagesy($image);
            $flat = imagecreatetruecolor($fw, $fh);
            $white = imagecolorallocate($flat, 255, 255, 255);
            imagefilledrectangle($flat, 0, 0, $fw, $fh, $white);
            imagecopy($flat, $image, 0, 0, 0, 0, $fw, $fh);
            if (! @imagewebp($flat, $webpPath, 78) || (@filesize($webpPath) ?: 0) <= 0) {
                @unlink($webpPath);
            }
            imagedestroy($flat);
            imagedestroy($image);
        } catch (\Throwable $e) {
            Log::warning('WebP sibling write failed: ' . $e->getMessage());
        }
    }

    private function compressInPlace(string $path, string $ext): void
    {
        try {
            $image = $this->loadImage($path, $ext);
            if (! $image) {
                return;
            }

            $maxBytes = 190 * 1024;
            $w = imagesx($image);
            $h = imagesy($image);
            $qualities = [82, 74, 66, 58, 50, 42, 34];
            $scales = [1.0, 0.9, 0.8, 0.7, 0.6, 0.5, 0.4];
            $done = false;

            foreach ($scales as $scale) {
                $nw = max(1, (int) round($w * $scale));
                $nh = max(1, (int) round($h * $scale));
                $canvas = $image;
                if ($scale < 1.0) {
                    $canvas = imagecreatetruecolor($nw, $nh);
                    if ($ext === 'png') {
                        imagealphablending($canvas, false);
                        imagesavealpha($canvas, true);
                        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
                        imagefilledrectangle($canvas, 0, 0, $nw, $nh, $transparent);
                        imagealphablending($canvas, true);
                    }
                    imagecopyresampled($canvas, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    if ($ext === 'png') {
                        imagealphablending($canvas, false);
                        imagesavealpha($canvas, true);
                    }
                }

                foreach ($qualities as $q) {
                    $this->saveImage($canvas, $path, $ext, $q);
                    if ((@filesize($path) ?: 0) <= $maxBytes) {
                        $done = true;
                        break 2;
                    }
                }

                if ($canvas !== $image) {
                    imagedestroy($canvas);
                }
            }

            if (! $done) {
                $this->saveImage($image, $path, $ext, 40);
            }

            $webpPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
            if ($webpPath && function_exists('imagewebp')) {
                $fw = imagesx($image);
                $fh = imagesy($image);
                $flat = imagecreatetruecolor($fw, $fh);
                $white = imagecolorallocate($flat, 255, 255, 255);
                imagefilledrectangle($flat, 0, 0, $fw, $fh, $white);
                imagecopy($flat, $image, 0, 0, 0, 0, $fw, $fh);
                if (! @imagewebp($flat, $webpPath, 78) || (@filesize($webpPath) ?: 0) <= 0) {
                    @unlink($webpPath);
                }
                imagedestroy($flat);
            }
            imagedestroy($image);
        } catch (\Throwable $e) {
            Log::warning('Image compress failed: ' . $e->getMessage());
        }
    }

    /**
     * @return array<string, string> keyed by variant name => absolute path
     */
    private function createVariants(string $sourcePath, string $dir, string $slug, string $ext): array
    {
        $out = [];
        $source = $this->loadImage($sourcePath, $ext);
        if (! $source) {
            return $out;
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);

        foreach ($this->variantWidths as $name => $maxW) {
            if ($srcW <= $maxW) {
                continue;
            }

            $newW = $maxW;
            $newH = (int) max(1, round($srcH * ($newW / $srcW)));
            $canvas = imagecreatetruecolor($newW, $newH);
            if ($ext === 'png') {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
                imagefilledrectangle($canvas, 0, 0, $newW, $newH, $transparent);
                imagealphablending($canvas, true);
            }
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);
            if ($ext === 'png') {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
            }

            $variantName = $slug . '-' . $name . '.' . $ext;
            $variantPath = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $variantName;
            $this->saveImage($canvas, $variantPath, $ext, 80);

            if (function_exists('imagewebp')) {
                @imagewebp($canvas, preg_replace('/\.(jpe?g|png)$/i', '.webp', $variantPath), 78);
            }

            imagedestroy($canvas);
            $out[$name] = $variantPath;
        }

        imagedestroy($source);

        return $out;
    }

    private function loadImage(string $path, string $ext)
    {
        return match ($ext) {
            'jpg', 'jpeg' => @imagecreatefromjpeg($path),
            'png' => @imagecreatefrompng($path),
            'gif' => function_exists('imagecreatefromgif') ? @imagecreatefromgif($path) : false,
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
    }

    private function saveImage($image, string $path, string $ext, int $quality): void
    {
        match ($ext) {
            'jpg', 'jpeg' => imagejpeg($image, $path, $quality),
            'png' => imagepng($image, $path, (int) max(0, min(9, round((100 - $quality) / 10)))),
            'webp' => function_exists('imagewebp') ? imagewebp($image, $path, $quality) : null,
            default => null,
        };
    }

    private function isRasterImage(string $ext): bool
    {
        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    private function gdAvailable(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatetruecolor');
    }
}
