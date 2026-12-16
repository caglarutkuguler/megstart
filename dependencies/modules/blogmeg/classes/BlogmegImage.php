<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Cover images: stored under img/blogmeg/ (outside the module folder, so a
 * module update or reinstall of the files never touches them), resized with
 * GD into a few widths for srcset, plus a WebP copy of each width when the
 * server's GD supports it.
 */
class BlogmegImage
{
    /** Widths generated for srcset. The original is kept as uploaded. */
    public static $widths = array(480, 800, 1200);

    /** Largest accepted upload, in bytes. */
    const MAX_BYTES = 12582912;

    /** @return string absolute directory with trailing slash */
    public static function dir()
    {
        return _PS_IMG_DIR_ . 'blogmeg/';
    }

    /** @return string path relative to the shop root, for Link::getMediaLink() */
    public static function relativeDir()
    {
        return _PS_IMG_ . 'blogmeg/';
    }

    /** Largest accepted image, in pixels (width x height), before GD decodes it. */
    const MAX_PIXELS = 40000000;

    /** Longest side of the stored original; larger uploads are scaled down. */
    const MAX_SIDE = 2400;

    /**
     * Creates the image folder with an index.php and an .htaccess that stops
     * any script in it from running, even if one got there by another path.
     *
     * @return bool
     */
    public static function ensureDir()
    {
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return false;
        }
        if (!file_exists($dir . 'index.php')) {
            @file_put_contents($dir . 'index.php', "<?php\nheader('Location: ../../');\nexit;\n");
        }
        if (!file_exists($dir . '.htaccess')) {
            @file_put_contents($dir . '.htaccess', self::htaccess());
        }

        return is_writable($dir);
    }

    /** @return string */
    public static function htaccess()
    {
        return "# blogmeg: only images are served from this folder\n"
            . "<FilesMatch \"(?i)\\.(php[0-9]?|phtml|phar|pht|pl|py|cgi|sh|shtml|htaccess)$\">\n"
            . "  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n"
            . "</FilesMatch>\n"
            . "<FilesMatch \"^index\\.php$\">\n"
            . "  <IfModule mod_authz_core.c>\n    Require all granted\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order deny,allow\n    Allow from all\n  </IfModule>\n"
            . "</FilesMatch>\n";
    }

    /** @return bool */
    public static function canWebp()
    {
        return function_exists('imagewebp') && function_exists('imagecreatetruecolor');
    }

    /**
     * Stores an uploaded file as the cover of a post.
     *
     * @param array $file one entry of $_FILES
     * @param int $idPost
     * @param bool $webp
     * @param string $error filled on failure (machine code: size, type, dir, gd, move)
     *
     * @return string|false stored file name
     */
    public static function storeUpload(array $file, $idPost, $webp, &$error)
    {
        $error = '';
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $error = 'move';

            return false;
        }

        return self::storeFile($file['tmp_name'], isset($file['name']) ? $file['name'] : '', $idPost, $webp, $error, true);
    }

    /**
     * Stores a local image file as a cover (also used by the SmartBlog import).
     *
     * @param string $path
     * @param string $originalName
     * @param int $idPost
     * @param bool $webp
     * @param string $error
     * @param bool $isUpload move_uploaded_file instead of copy
     *
     * @return string|false
     */
    public static function storeFile($path, $originalName, $idPost, $webp, &$error, $isUpload = false)
    {
        $error = '';
        if (!is_file($path) || filesize($path) <= 0 || filesize($path) > self::MAX_BYTES) {
            $error = 'size';

            return false;
        }
        $info = @getimagesize($path);
        $types = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif');
        if (defined('IMAGETYPE_WEBP')) {
            $types[IMAGETYPE_WEBP] = 'webp';
        }
        if (!$info || !isset($types[$info[2]]) || $info[0] < 1 || $info[1] < 1) {
            $error = 'type';

            return false;
        }
        if ((float) $info[0] * (float) $info[1] > self::MAX_PIXELS) {
            $error = 'size';

            return false;
        }
        if (!function_exists('imagecreatetruecolor')) {
            $error = 'gd';

            return false;
        }
        if (!self::ensureDir()) {
            $error = 'dir';

            return false;
        }
        // The original is decoded and written again by GD: whatever else the
        // file carried (scripts, metadata, polyglot payloads) is dropped.
        $image = self::load($path, $info[2]);
        if (!$image) {
            $error = 'type';

            return false;
        }
        $ext = $types[$info[2]];
        if ($ext === 'gif') {
            $ext = 'png';
        }
        if ($ext === 'webp' && !function_exists('imagewebp')) {
            $ext = 'png';
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $targetW = max(1, (int) round($w * $scale));
        $targetH = max(1, (int) round($h * $scale));
        $copy = imagecreatetruecolor($targetW, $targetH);
        if ($ext === 'png' || $ext === 'webp') {
            imagealphablending($copy, false);
            imagesavealpha($copy, true);
            imagefill($copy, 0, 0, imagecolorallocatealpha($copy, 0, 0, 0, 127));
        } else {
            imagefill($copy, 0, 0, imagecolorallocate($copy, 255, 255, 255));
        }
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $targetW, $targetH, $w, $h);
        imagedestroy($image);
        $base = 'post-' . (int) $idPost . '-' . BlogmegTools::randomHex(4);
        $target = self::dir() . $base . '.' . $ext;
        $ok = self::save($copy, $target, $ext);
        imagedestroy($copy);
        if ($isUpload) {
            @unlink($path);
        }
        if (!$ok) {
            @unlink($target);
            $error = 'move';

            return false;
        }
        if (!self::generateSizes($base . '.' . $ext, $webp)) {
            $error = 'gd';
        }

        return $base . '.' . $ext;
    }

    /**
     * Writes the srcset widths (never upscaled) and their WebP copies.
     *
     * @param string $fileName
     * @param bool $webp
     *
     * @return bool false when GD could not read the image
     */
    public static function generateSizes($fileName, $webp)
    {
        $src = self::dir() . $fileName;
        $info = @getimagesize($src);
        if (!$info || !function_exists('imagecreatetruecolor')) {
            return false;
        }
        $image = self::load($src, $info[2]);
        if (!$image) {
            return false;
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $base = self::baseName($fileName);
        $ext = self::extension($fileName);
        $outExt = $ext === 'gif' ? 'png' : $ext;
        foreach (self::$widths as $i => $width) {
            if ($i > 0 && $width > $w) {
                // Never upscale; the smallest size is always written.
                continue;
            }
            $targetW = min($width, $w);
            $targetH = max(1, (int) round($h * $targetW / $w));
            $copy = imagecreatetruecolor($targetW, $targetH);
            if ($outExt === 'png' || $outExt === 'webp') {
                imagealphablending($copy, false);
                imagesavealpha($copy, true);
                imagefill($copy, 0, 0, imagecolorallocatealpha($copy, 0, 0, 0, 127));
            }
            imagecopyresampled($copy, $image, 0, 0, 0, 0, $targetW, $targetH, $w, $h);
            self::save($copy, self::dir() . $base . '-' . $width . '.' . $outExt, $outExt);
            if ($webp && self::canWebp() && $outExt !== 'webp') {
                @imagewebp($copy, self::dir() . $base . '-' . $width . '.webp', 82);
            }
            imagedestroy($copy);
        }
        imagedestroy($image);

        return true;
    }

    protected static function load($path, $type)
    {
        if ($type === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
            return @imagecreatefromjpeg($path);
        }
        if ($type === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
            return @imagecreatefrompng($path);
        }
        if ($type === IMAGETYPE_GIF && function_exists('imagecreatefromgif')) {
            return @imagecreatefromgif($path);
        }
        if (defined('IMAGETYPE_WEBP') && $type === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
            return @imagecreatefromwebp($path);
        }

        return false;
    }

    protected static function save($image, $path, $ext)
    {
        if ($ext === 'png') {
            $ok = @imagepng($image, $path, 6);
        } elseif ($ext === 'webp') {
            $ok = function_exists('imagewebp') ? @imagewebp($image, $path, 82) : false;
        } else {
            $ok = @imagejpeg($image, $path, 85);
        }
        if ($ok) {
            @chmod($path, 0644);
        }

        return $ok;
    }

    /**
     * @param string $fileName
     *
     * @return string
     */
    public static function baseName($fileName)
    {
        $dot = strrpos((string) $fileName, '.');

        return $dot === false ? (string) $fileName : substr((string) $fileName, 0, $dot);
    }

    /**
     * @param string $fileName
     *
     * @return string
     */
    public static function extension($fileName)
    {
        $dot = strrpos((string) $fileName, '.');

        return $dot === false ? '' : strtolower(substr((string) $fileName, $dot + 1));
    }

    /**
     * Deletes a cover and every derived file.
     *
     * @param string $fileName
     */
    public static function deleteFiles($fileName)
    {
        $fileName = basename((string) $fileName);
        if ($fileName === '' || !preg_match('/^[a-z0-9._-]+$/i', $fileName)) {
            return;
        }
        $base = self::baseName($fileName);
        @unlink(self::dir() . $fileName);
        foreach (self::$widths as $width) {
            foreach (array('jpg', 'png', 'webp') as $ext) {
                $f = self::dir() . $base . '-' . $width . '.' . $ext;
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }
    }

    /**
     * Data the templates need to print a responsive <picture>.
     *
     * @param string $fileName
     * @param Link $link
     *
     * @return array|null src, srcset, webp_srcset, width, height, original
     */
    public static function describe($fileName, $link)
    {
        $fileName = basename((string) $fileName);
        if ($fileName === '' || !is_file(self::dir() . $fileName)) {
            return null;
        }
        $base = self::baseName($fileName);
        $ext = self::extension($fileName);
        $outExt = $ext === 'gif' ? 'png' : $ext;
        $srcset = array();
        $webpSet = array();
        $largest = '';
        foreach (self::$widths as $width) {
            $f = $base . '-' . $width . '.' . $outExt;
            if (is_file(self::dir() . $f)) {
                $dim = @getimagesize(self::dir() . $f);
                $real = $dim ? (int) $dim[0] : $width;
                $url = $link->getMediaLink(self::relativeDir() . $f);
                $srcset[] = $url . ' ' . $real . 'w';
                $largest = $url;
                $wf = $base . '-' . $width . '.webp';
                if ($outExt !== 'webp' && is_file(self::dir() . $wf)) {
                    $webpSet[] = $link->getMediaLink(self::relativeDir() . $wf) . ' ' . $real . 'w';
                }
            }
        }
        $original = $link->getMediaLink(self::relativeDir() . $fileName);
        $size = @getimagesize(self::dir() . $fileName);
        $width = $size ? (int) $size[0] : 0;
        $height = $size ? (int) $size[1] : 0;
        $mid = $base . '-800.' . $outExt;
        $src = is_file(self::dir() . $mid) ? $link->getMediaLink(self::relativeDir() . $mid) : ($largest !== '' ? $largest : $original);

        return array(
            'src' => $src,
            'srcset' => implode(', ', $srcset),
            'webp_srcset' => implode(', ', $webpSet),
            'width' => $width,
            'height' => $height,
            'original' => $original,
            'mime' => $outExt === 'jpg' ? 'image/jpeg' : 'image/' . $outExt,
            'bytes' => (int) @filesize(self::dir() . $fileName),
        );
    }
}
