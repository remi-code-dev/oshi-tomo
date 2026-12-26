<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * 写真の保存（Issue #59）
 * スマホの写真には、撮った場所（GPS）などの情報（EXIF）が入っていることがある
 * 写真を GD で描き直してから保存し、EXIF を全部消す。向きの情報も消えるので、先に回転しておく
 */
class PhotoStorage
{
    /** 選べる写真の形式（描き直せる形式だけ。GIF はアニメーションが止まるので選べない） */
    public const MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    /** JPEG・WebP の画質（見た目ではほとんど分からず、ファイルも小さくなる） */
    private const QUALITY = 85;

    /**
     * 写真を描き直して public ディスクに保存し、保存先のパスを返す
     */
    public static function store(UploadedFile $file, string $directory): string
    {
        $path = $file->getRealPath();
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image instanceof GdImage) {
            throw new RuntimeException('写真を読み込めませんでした。');
        }

        $mime = $file->getMimeType();
        if ($mime === 'image/jpeg') {
            $image = self::applyOrientation($image, $path);
        }

        // PNG の透明な部分を残す（色数の少ない PNG は、WebP などと同じフルカラーに直してから描く）
        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        ob_start();
        $extension = match ($mime) {
            'image/png' => imagepng($image) ? 'png' : null,
            'image/webp' => imagewebp($image, null, self::QUALITY) ? 'webp' : null,
            default => imagejpeg($image, null, self::QUALITY) ? 'jpg' : null,
        };
        $contents = (string) ob_get_clean();

        if ($extension === null || $contents === '') {
            throw new RuntimeException('写真を保存できませんでした。');
        }

        $storedPath = $directory.'/'.Str::random(40).'.'.$extension;
        Storage::disk('public')->put($storedPath, $contents);

        return $storedPath;
    }

    /**
     * EXIF の向き（Orientation）のとおりに、写真を回転・反転する
     * 描き直すと向きの情報が消えるため、先に見た目どおりの向きにしておく
     */
    private static function applyOrientation(GdImage $image, string $path): GdImage
    {
        // 壊れた EXIF では警告が出るので、@ で抑える（読めなければ回転しない）
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        // imagerotate() は反時計回り。2・4・5・7 は鏡に映したように反転している
        if (in_array($orientation, [2, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
        if (in_array($orientation, [4, 5], true)) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }
        $angle = match ($orientation) {
            3 => 180,
            5, 6, 7 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}
