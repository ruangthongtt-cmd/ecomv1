<?php
declare(strict_types=1);

/**
 * Resize/compress storefront uploads to WebP via GD.
 */
final class ImageOptimizer
{
    public const PROFILE_BANNER = 'banner';
    public const PROFILE_BROCHURE = 'brochure';
    public const PROFILE_BROCHURE_CTA = 'brochure_cta';
    public const PROFILE_POST = 'post';
    public const PROFILE_LOGO = 'logo';
    public const PROFILE_THUMB = 'thumb';
    public const PROFILE_PRODUCT = 'product';

    /** @var array<string, array{maxWidth:int, quality:int}> */
    private const PROFILES = [
        self::PROFILE_BANNER       => ['maxWidth' => 1400, 'quality' => 82],
        self::PROFILE_BROCHURE     => ['maxWidth' => 1080, 'quality' => 82],
        self::PROFILE_BROCHURE_CTA => ['maxWidth' => 1200, 'quality' => 82],
        self::PROFILE_POST         => ['maxWidth' => 1200, 'quality' => 82],
        self::PROFILE_LOGO         => ['maxWidth' => 400, 'quality' => 85],
        self::PROFILE_THUMB        => ['maxWidth' => 400, 'quality' => 80],
        self::PROFILE_PRODUCT      => ['maxWidth' => 800, 'quality' => 82],
    ];

    public static function isAvailable(): bool
    {
        return extension_loaded('gd') && function_exists('imagewebp');
    }

    /** @return array{maxWidth:int, quality:int} */
    public static function profileConfig(string $profile): array
    {
        return self::PROFILES[$profile] ?? self::PROFILES[self::PROFILE_BANNER];
    }

    /**
     * Optimize an uploaded temp file into $destDir/{$baseName}.webp
     *
     * @return string|null Relative web path (e.g. assets/uploads/banners/foo.webp)
     */
    public static function saveUpload(array $file, string $destDir, string $baseName, string $profile, string $webPrefix): ?string
    {
        if (empty($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
            return null;
        }
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $tmp = (string) $file['tmp_name'];
        $mime = self::detectMime($tmp);
        if ($mime === null) {
            return null;
        }
        if ($mime === 'image/svg+xml' || $mime === 'image/gif') {
            return self::moveOriginalUpload($file, $destDir, $baseName, $webPrefix, $mime);
        }

        if (!is_dir($destDir) && !mkdir($destDir, 0755, true)) {
            return null;
        }

        $cfg = self::profileConfig($profile);
        $destFile = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $baseName . '.webp';
        if (self::writeWebp($tmp, $destFile, $cfg['maxWidth'], $cfg['quality'])) {
            return rtrim(str_replace('\\', '/', $webPrefix), '/') . '/' . $baseName . '.webp';
        }

        return self::moveOriginalUpload($file, $destDir, $baseName, $webPrefix, $mime);
    }

    /**
     * Optimize an existing file on disk; returns new relative web path when converted.
     */
    public static function optimizeExistingFile(string $absolutePath, string $profile, bool $deleteOriginal = true): ?string
    {
        if (!is_file($absolutePath)) {
            return null;
        }
        $mime = self::detectMime($absolutePath);
        if ($mime === null || in_array($mime, ['image/svg+xml', 'image/gif', 'image/webp'], true)) {
            return null;
        }

        $cfg = self::profileConfig($profile);
        $destFile = preg_replace('/\.(jpe?g|png)$/i', '.webp', $absolutePath);
        if ($destFile === null) {
            return null;
        }
        if (!self::writeWebp($absolutePath, $destFile, $cfg['maxWidth'], $cfg['quality'])) {
            return null;
        }
        if ($deleteOriginal && $destFile !== $absolutePath && is_file($absolutePath)) {
            @unlink($absolutePath);
        }

        return self::absoluteToWebPath($destFile);
    }

    /** Prefer sibling .webp for local png/jpg/jpeg paths. */
    public static function resolveWebPath(string $webRel): string
    {
        $webRel = self::normalizeWebPath($webRel);
        if ($webRel === '' || preg_match('#^https?://#i', $webRel)) {
            return $webRel;
        }
        if (preg_match('/\.webp$/i', $webRel)) {
            return $webRel;
        }
        if (!preg_match('/\.(jpe?g|png)$/i', $webRel)) {
            return $webRel;
        }

        $root = realpath(__DIR__ . '/..');
        if ($root === false) {
            return $webRel;
        }
        $candidate = preg_replace('/\.(jpe?g|png)$/i', '.webp', $webRel);
        if ($candidate === null) {
            return $webRel;
        }
        $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $candidate);
        if (is_file($full)) {
            return $candidate;
        }

        return $webRel;
    }

    public static function absoluteFromWebPath(string $webRel): ?string
    {
        $webRel = self::normalizeWebPath($webRel);
        if ($webRel === '' || preg_match('#^https?://#i', $webRel)) {
            return null;
        }
        $root = realpath(__DIR__ . '/..');
        if ($root === false) {
            return null;
        }
        $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $webRel);

        return is_file($full) ? $full : null;
    }

    public static function absoluteToWebPath(string $absolutePath): ?string
    {
        $root = realpath(__DIR__ . '/..');
        $real = realpath($absolutePath);
        if ($root === false || $real === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }
        $rel = substr($real, strlen($root) + 1);

        return str_replace('\\', '/', $rel);
    }

    public static function normalizeWebPath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $path = ltrim($path, '/');
        if (str_starts_with($path, 'project2/')) {
            $path = substr($path, strlen('project2/'));
        }
        $baseSeg = trim((string) (defined('APP_WEB_BASE') ? APP_WEB_BASE : ''), '/');
        if ($baseSeg !== '' && str_starts_with($path, $baseSeg . '/')) {
            $path = substr($path, strlen($baseSeg) + 1);
        }

        return $path;
    }

    private static function detectMime(string $path): ?string
    {
        if (!is_file($path)) {
            return null;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path);
        if (!is_string($mime)) {
            return null;
        }
        $allowed = [
            'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml',
        ];
        if (!in_array($mime, $allowed, true)) {
            return null;
        }

        return $mime;
    }

    private static function moveOriginalUpload(array $file, string $destDir, string $baseName, string $webPrefix, string $mime): ?string
    {
        $extMap = [
            'image/jpeg'     => 'jpg',
            'image/png'      => 'png',
            'image/webp'     => 'webp',
            'image/gif'      => 'gif',
            'image/svg+xml'  => 'svg',
        ];
        $ext = $extMap[$mime] ?? 'jpg';
        if (!is_dir($destDir) && !mkdir($destDir, 0755, true)) {
            return null;
        }
        $dest = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $baseName . '.' . $ext;
        if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
            return null;
        }

        return rtrim(str_replace('\\', '/', $webPrefix), '/') . '/' . $baseName . '.' . $ext;
    }

    private static function writeWebp(string $sourcePath, string $destPath, int $maxWidth, int $quality): bool
    {
        if (!self::isAvailable()) {
            return false;
        }
        $mime = self::detectMime($sourcePath);
        if ($mime === null) {
            return false;
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png'  => @imagecreatefrompng($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
            default      => false,
        };
        if ($src === false) {
            return false;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);

            return false;
        }

        $targetW = min($srcW, max(1, $maxWidth));
        $targetH = (int) round($srcH * ($targetW / $srcW));
        $dst = imagecreatetruecolor($targetW, $targetH);
        if ($dst === false) {
            imagedestroy($src);

            return false;
        }

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            if ($transparent !== false) {
                imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $transparent);
            }
        } else {
            $white = imagecolorallocate($dst, 255, 255, 255);
            if ($white !== false) {
                imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $white);
            }
        }

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH);
        $ok = imagewebp($dst, $destPath, max(50, min(95, $quality)));
        imagedestroy($src);
        imagedestroy($dst);

        return $ok && is_file($destPath);
    }

    /** Convert a local image file to WebP using a named profile. */
    public static function convertFileToWebp(string $sourcePath, string $destPath, string $profile = self::PROFILE_THUMB): bool
    {
        if (!self::isAvailable() || !is_file($sourcePath)) {
            return false;
        }
        $cfg = self::profileConfig($profile);

        return self::writeWebp($sourcePath, $destPath, $cfg['maxWidth'], $cfg['quality']);
    }
}
