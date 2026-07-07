<?php
declare(strict_types=1);

require_once __DIR__ . '/ImageOptimizer.php';

/**
 * Fetch ERP/remote product images, resize to WebP, serve from local cache.
 */
final class ProductImageCache
{
    public const CACHE_DIR = 'assets/cache/products';
    private const MAX_BYTES = 5 * 1024 * 1024;

    /** @var list<string>|null */
    private static ?array $allowedHosts = null;

    public static function url(string $remoteUrl, int $size = 400): string
    {
        $remoteUrl = trim($remoteUrl);
        if ($remoteUrl === '' || !preg_match('#^https?://#i', $remoteUrl)) {
            return product_image_placeholder($size);
        }
        if (!self::isAllowedHost($remoteUrl)) {
            return $remoteUrl;
        }

        $bucket = self::sizeBucket($size);
        $key = self::cacheKey($remoteUrl, $bucket);
        $rel = self::CACHE_DIR . '/' . $key . '.webp';
        $root = self::projectRoot();
        if ($root === null) {
            return $remoteUrl;
        }

        $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($full)) {
            return rtrim(baseUrl(), '/') . '/' . $rel;
        }

        self::writeSourceMeta($root, $key, $remoteUrl);

        return rtrim(baseUrl(), '/') . '/api/product-image.php?k=' . rawurlencode($key) . '&w=' . $bucket;
    }

    /** Download + optimize one remote image; returns relative web path or null. */
    public static function warm(string $remoteUrl, int $size = 400): ?string
    {
        $remoteUrl = trim($remoteUrl);
        if ($remoteUrl === '' || !preg_match('#^https?://#i', $remoteUrl)) {
            return null;
        }
        if (!self::isAllowedHost($remoteUrl)) {
            return null;
        }

        $bucket = self::sizeBucket($size);
        $key = self::cacheKey($remoteUrl, $bucket);
        $root = self::projectRoot();
        if ($root === null) {
            return null;
        }

        self::writeSourceMeta($root, $key, $remoteUrl);

        return self::generate($key, $bucket);
    }

    /** Generate cache file from existing .src meta; returns relative web path or null. */
    public static function generate(string $key, int $bucket): ?string
    {
        if (!preg_match('/^[a-f0-9]{40}$/', $key)) {
            return null;
        }

        $root = self::projectRoot();
        if ($root === null) {
            return null;
        }

        $bucket = self::sizeBucket($bucket);
        $rel = self::CACHE_DIR . '/' . $key . '.webp';
        $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($full)) {
            return $rel;
        }

        $meta = $root . DIRECTORY_SEPARATOR . self::CACHE_DIR . DIRECTORY_SEPARATOR . $key . '.src';
        if (!is_file($meta)) {
            return null;
        }
        $remoteUrl = trim((string) file_get_contents($meta));
        if ($remoteUrl === '' || !self::isAllowedHost($remoteUrl)) {
            return null;
        }

        if (!ImageOptimizer::isAvailable()) {
            return null;
        }

        $tmp = self::downloadToTemp($remoteUrl);
        if ($tmp === null) {
            return null;
        }

        self::ensureCacheDir($root);
        $profile = $bucket >= 800 ? ImageOptimizer::PROFILE_PRODUCT : ImageOptimizer::PROFILE_THUMB;
        $ok = ImageOptimizer::convertFileToWebp($tmp, $full, $profile);
        @unlink($tmp);

        return ($ok && is_file($full)) ? $rel : null;
    }

    public static function sizeBucket(int $size): int
    {
        if ($size <= 200) {
            return 200;
        }
        if ($size <= 400) {
            return 400;
        }

        return 800;
    }

    public static function cacheKey(string $remoteUrl, int $bucket): string
    {
        return hash('sha1', $remoteUrl . ':' . self::sizeBucket($bucket));
    }

    /** @return list<string> */
    public static function allowedHosts(): array
    {
        if (self::$allowedHosts !== null) {
            return self::$allowedHosts;
        }

        $hosts = [
            'changsiamthailand.com',
            'www.changsiamthailand.com',
            'dev.changsiamthailand.com',
        ];
        if (function_exists('setting')) {
            $api = trim((string) setting('erp_api_url', ''));
            if ($api !== '') {
                $host = parse_url($api, PHP_URL_HOST);
                if (is_string($host) && $host !== '') {
                    $hosts[] = strtolower($host);
                }
            }
        }

        self::$allowedHosts = array_values(array_unique($hosts));

        return self::$allowedHosts;
    }

    private static function isAllowedHost(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return false;
        }
        $host = strtolower($host);

        return in_array($host, self::allowedHosts(), true);
    }

    private static function projectRoot(): ?string
    {
        $root = realpath(__DIR__ . '/..');

        return $root === false ? null : $root;
    }

    private static function ensureCacheDir(string $root): void
    {
        $dir = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::CACHE_DIR);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    private static function writeSourceMeta(string $root, string $key, string $remoteUrl): void
    {
        self::ensureCacheDir($root);
        $meta = $root . DIRECTORY_SEPARATOR . self::CACHE_DIR . DIRECTORY_SEPARATOR . $key . '.src';
        if (!is_file($meta)) {
            @file_put_contents($meta, $remoteUrl, LOCK_EX);
        }
    }

    private static function downloadToTemp(string $url): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'rtpic_');
        if ($tmp === false) {
            return null;
        }

        $fp = fopen($tmp, 'wb');
        if ($fp === false) {
            @unlink($tmp);

            return null;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_USERAGENT => '100BahtShop-ImageCache/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $ok = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $bytes = (int) curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
        curl_close($ch);
        fclose($fp);

        if ($ok !== true || $code < 200 || $code >= 300 || $bytes <= 0 || $bytes > self::MAX_BYTES) {
            @unlink($tmp);

            return null;
        }

        return $tmp;
    }
}
