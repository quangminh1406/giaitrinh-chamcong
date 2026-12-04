<?php

namespace App\Modules\Explanations\Services;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Xu ly anh bang chung phia may chu (lop nen & chuan hoa thu 2):
 * - Kiem tra MIME that bang fileinfo (chan gia mao duoi tep).
 * - Kiem tra gioi han dung luong & so luong anh.
 * - Xoay dung chieu theo EXIF, sau do ma hoa lai bang GD de XOA TOAN BO EXIF (GPS, thiet bi).
 * - Resize canh dai toi da 1600px, tao thumbnail 320px.
 * - Luu ngoai thu muc public (storage/app/private/evidence/YYYY/MM/<uuid>).
 */
class EvidenceImageService
{
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    private const MAX_LONG_EDGE = 1600;
    private const THUMB_LONG_EDGE = 320;

    /**
     * @param array<int, UploadedFile> $files
     * @return array<int, array{
     *   path: string,
     *   thumb_path: string,
     *   original_name: string,
     *   original_size: int,
     *   stored_size: int,
     *   mime: string,
     *   width: int,
     *   height: int,
     *   sha256: string
     * }>
     */
    public function processMany(array $files): array
    {
        $files = array_values(array_filter($files, fn ($f) => $f instanceof UploadedFile));
        if (empty($files)) {
            return [];
        }

        $maxFiles = (int) Setting::getValue('max_evidence_files', config('shift.max_evidence_files', 5));
        $maxMb = (int) Setting::getValue('max_evidence_mb', config('shift.max_evidence_mb', 5));
        $maxBytes = $maxMb * 1024 * 1024;

        if (count($files) > $maxFiles) {
            throw ValidationException::withMessages([
                'evidence_files' => "Chỉ được đính kèm tối đa {$maxFiles} ảnh cho mỗi lần gửi.",
            ]);
        }

        $results = [];
        foreach ($files as $idx => $file) {
            $results[] = $this->processSingle($file, $maxBytes, $idx + 1);
        }

        return $results;
    }

    private function processSingle(UploadedFile $file, int $maxBytes, int $order): array
    {
        if (!$file->isValid()) {
            throw ValidationException::withMessages([
                'evidence_files' => "Ảnh thứ {$order} tải lên không hợp lệ. Vui lòng chụp hoặc chọn lại.",
            ]);
        }

        $originalSize = (int) $file->getSize();
        if ($originalSize <= 0 || $originalSize > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            throw ValidationException::withMessages([
                'evidence_files' => "Ảnh thứ {$order} vượt quá dung lượng cho phép ({$maxMb} MB). Vui lòng chụp lại hoặc chọn ảnh nhẹ hơn.",
            ]);
        }

        $realPath = $file->getRealPath();
        $rawBytes = $file->getContent();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->buffer($rawBytes);

        if (!in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'evidence_files' => "Ảnh thứ {$order} có định dạng không được hỗ trợ ({$detectedMime}). Chỉ chấp nhận JPG, PNG, WebP, GIF.",
            ]);
        }

        $srcImg = @imagecreatefromstring($rawBytes);
        if (!$srcImg instanceof \GdImage) {
            throw ValidationException::withMessages([
                'evidence_files' => "Không thể đọc dữ liệu hình ảnh thứ {$order}. Vui lòng chụp lại ảnh khác.",
            ]);
        }

        // Xoay anh dung chieu theo EXIF (chi JPEG) truoc khi loai bo EXIF
        if ($detectedMime === 'image/jpeg' && function_exists('exif_read_data') && is_string($realPath) && is_file($realPath)) {
            $exif = @exif_read_data($realPath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $srcImg = $this->applyExifOrientation($srcImg, $orientation);
        }

        $mainImg = $this->resizeIfNeeded($srcImg, self::MAX_LONG_EDGE);
        $thumbImg = $this->resizeIfNeeded($mainImg, self::THUMB_LONG_EDGE);

        $width = imagesx($mainImg);
        $height = imagesy($mainImg);

        $useWebp = function_exists('imagewebp');
        $ext = $useWebp ? 'webp' : 'jpg';
        $targetMime = $useWebp ? 'image/webp' : 'image/jpeg';

        $baseDir = trim((string) config('shift.private_evidence_dir', 'private/evidence'), '/');
        $subDir = $baseDir . '/' . now()->format('Y/m');
        $uuid = (string) Str::uuid();
        $relPath = "{$subDir}/{$uuid}.{$ext}";
        $relThumbPath = "{$subDir}/{$uuid}_thumb.{$ext}";

        $mainBytes = $this->encodeImage($mainImg, $useWebp, 78);
        $thumbBytes = $this->encodeImage($thumbImg, $useWebp, 72);

        if ($thumbImg !== $mainImg) {
            imagedestroy($thumbImg);
        }
        if ($mainImg !== $srcImg) {
            imagedestroy($mainImg);
        }
        imagedestroy($srcImg);

        Storage::disk('local')->put($relPath, $mainBytes);
        Storage::disk('local')->put($relThumbPath, $thumbBytes);

        return [
            'path' => $relPath,
            'thumb_path' => $relThumbPath,
            'original_name' => mb_substr((string) $file->getClientOriginalName(), 0, 255),
            'original_size' => $originalSize,
            'stored_size' => strlen($mainBytes),
            'mime' => $targetMime,
            'width' => $width,
            'height' => $height,
            'sha256' => hash('sha256', $mainBytes),
        ];
    }

    private function loadGdImage(string $path, string $mime): \GdImage|false
    {
        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            'image/gif' => @imagecreatefromgif($path),
            default => false,
        };
    }

    private function applyExifOrientation(\GdImage $img, int $orientation): \GdImage
    {
        $rotated = match ($orientation) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => false,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($img);

            return $rotated;
        }

        return $img;
    }

    private function resizeIfNeeded(\GdImage $src, int $maxEdge): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $longest = max($w, $h);

        if ($longest <= $maxEdge) {
            return $src;
        }

        $ratio = $maxEdge / $longest;
        $newW = max(1, (int) round($w * $ratio));
        $newH = max(1, (int) round($h * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);

        return $dst;
    }

    private function encodeImage(\GdImage $img, bool $useWebp, int $quality): string
    {
        ob_start();
        if ($useWebp) {
            imagewebp($img, null, $quality);
        } else {
            imagejpeg($img, null, $quality);
        }

        return (string) ob_get_clean();
    }
}
