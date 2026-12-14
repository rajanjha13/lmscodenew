<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('webp_convert_file')) {
    /**
     * Convert an uploaded JPG/JPEG/PNG image on disk to a compressed,
     * high-quality WebP image (default quality 82, max dimension 1920px).
     * Preserves PNG alpha transparency and JPEG EXIF orientation.
     * Deletes the original file only after the WebP output is verified.
     *
     * @param string $abs_path Absolute path to the uploaded image file.
     * @param int    $quality  WebP quality (1-100). Default 82.
     * @param int    $max_dim  Max width/height in pixels. 0 disables resizing.
     * @return string          New absolute path (.webp) or original path if skipped/failed.
     */
    function webp_convert_file($abs_path, $quality = 82, $max_dim = 1920)
    {
        $abs_path = (string) $abs_path;
        if ($abs_path === '' || !is_file($abs_path) || !function_exists('imagewebp')) {
            return $abs_path;
        }

        $ext = strtolower(pathinfo($abs_path, PATHINFO_EXTENSION));
        if (!in_array($ext, array('jpg', 'jpeg', 'png'), true)) {
            return $abs_path;
        }

        $info = @getimagesize($abs_path);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return $abs_path;
        }

        $mime = isset($info['mime']) ? strtolower((string) $info['mime']) : '';
        $src = null;
        if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
            $src = @imagecreatefromjpeg($abs_path);
            if ($src && function_exists('exif_read_data')) {
                $exif = @exif_read_data($abs_path);
                $orient = is_array($exif) && isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
                if ($orient === 3) {
                    $rot = @imagerotate($src, 180, 0);
                    if ($rot) { imagedestroy($src); $src = $rot; }
                } elseif ($orient === 6) {
                    $rot = @imagerotate($src, -90, 0);
                    if ($rot) { imagedestroy($src); $src = $rot; }
                } elseif ($orient === 8) {
                    $rot = @imagerotate($src, 90, 0);
                    if ($rot) { imagedestroy($src); $src = $rot; }
                }
            }
        } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
            $src = @imagecreatefrompng($abs_path);
            if ($src) {
                if (function_exists('imagepalettetotruecolor')) {
                    @imagepalettetotruecolor($src);
                }
                @imagealphablending($src, true);
                @imagesavealpha($src, true);
            }
        }

        if (!$src) {
            return $abs_path;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $outImg = $src;

        if ($max_dim > 0 && ($w > $max_dim || $h > $max_dim)) {
            $scale = min($max_dim / max(1, $w), $max_dim / max(1, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            if ($dst) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                imagefilledrectangle($dst, 0, 0, $nw, $nh, $transparent);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagedestroy($src);
                $outImg = $dst;
            }
        } else {
            imagealphablending($outImg, false);
            imagesavealpha($outImg, true);
        }

        $dir = dirname($abs_path);
        $base = pathinfo($abs_path, PATHINFO_FILENAME);
        $webp_path = $dir . DIRECTORY_SEPARATOR . $base . '.webp';

        $ok = @imagewebp($outImg, $webp_path, max(1, min(100, (int) $quality)));
        imagedestroy($outImg);

        if ($ok && is_file($webp_path) && filesize($webp_path) > 0) {
            @chmod($webp_path, 0644);
            if (strtolower($webp_path) !== strtolower($abs_path)) {
                @unlink($abs_path);
            }
            return $webp_path;
        }

        if (is_file($webp_path)) {
            @unlink($webp_path);
        }
        return $abs_path;
    }
}
