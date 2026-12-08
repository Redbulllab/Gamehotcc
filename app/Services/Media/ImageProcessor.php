<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Chuẩn hóa ảnh tải lên bằng GD và lưu WebP trên disk public.
 * Vẽ lại toàn bộ điểm ảnh => bỏ EXIF/metadata và nội dung lạ nhúng trong file.
 *
 *  - cover(w, h): cắt giữa ảnh cho đúng tỉ lệ rồi thu về đúng w×h (thumbnail, avatar)
 *  - fit(maxW, maxH): thu nhỏ giữ tỉ lệ, không phóng to (ảnh chụp màn hình)
 *  - icon(size): SVG được lọc rồi lưu nguyên dạng vector; PNG/JPG thu về tối đa size×size (icon danh mục)
 */
class ImageProcessor
{
    /** Thẻ SVG được giữ lại: hình vẽ, nhóm, gradient, mặt nạ, bộ lọc cơ bản. Mọi thẻ khác (script, foreignObject…) bị bỏ. */
    private const SVG_TAGS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'style',
        'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan',
        'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'pattern',
        'filter', 'feblend', 'fecolormatrix', 'fecomposite', 'feflood', 'fegaussianblur', 'femerge', 'femergenode', 'feoffset',
    ];

    public function cover(UploadedFile $file, string $dir, int $width, int $height, int $quality = 85): string
    {
        $src = $this->load($file);
        [$w, $h] = [imagesx($src), imagesy($src)];

        $ratio = $width / $height;
        [$cw, $ch] = $w / $h > $ratio ? [(int) round($h * $ratio), $h] : [$w, (int) round($w / $ratio)];

        $dst = $this->canvas($width, $height);
        imagecopyresampled($dst, $src, 0, 0, (int) (($w - $cw) / 2), (int) (($h - $ch) / 2), $width, $height, $cw, $ch);

        return $this->save($dst, $src, $dir, $quality);
    }

    public function fit(UploadedFile $file, string $dir, int $maxWidth, int $maxHeight, int $quality = 82): string
    {
        $src = $this->load($file);
        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, $maxWidth / $w, $maxHeight / $h);
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $dst = $this->canvas($nw, $nh);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $this->save($dst, $src, $dir, $quality);
    }

    public function icon(UploadedFile $file, string $dir, int $size = 256): string
    {
        if ($file->guessExtension() !== 'svg') {
            return $this->fit($file, $dir, $size, $size, 90);
        }

        $path = trim($dir, '/').'/'.Str::random(32).'.svg';
        Storage::disk('public')->put($path, $this->sanitizeSvg((string) file_get_contents($file->getRealPath())));

        return $path;
    }

    /** Xóa file trên disk public (bỏ qua URL ngoài như avatar Google) */
    public function delete(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk('public')->delete($path);
        }
    }

    private function load(UploadedFile $file): \GdImage
    {
        $raw = @file_get_contents($file->getRealPath());
        $img = $raw !== false ? @imagecreatefromstring($raw) : false;
        if (! $img) {
            throw new RuntimeException('invalid_image');
        }

        return $img;
    }

    /** File SVG mở trực tiếp chạy được script => chỉ giữ thẻ trong SVG_TAGS, bỏ thuộc tính on*, liên kết ngoài và url() ra ngoài */
    private function sanitizeSvg(string $xml): string
    {
        $doc = new \DOMDocument;
        $loaded = $xml !== '' && @$doc->loadXML($xml, LIBXML_NONET);
        $root = $doc->documentElement;
        if (! $loaded || $doc->doctype || ! $root || strtolower($root->localName) !== 'svg') {
            throw new RuntimeException('invalid_image');
        }

        $unsafe = fn (string $value) => (bool) preg_match('/javascript:|data:(?!image\/(png|jpe?g|webp|gif);)|@import|url\(\s*[\'"]?(?!#)/i', $value);
        $xpath = new \DOMXPath($doc);
        foreach (iterator_to_array($xpath->query('//comment() | //processing-instruction()')) as $node) {
            $node->parentNode->removeChild($node);
        }
        foreach (iterator_to_array($xpath->query('//*')) as $el) {
            if (! in_array(strtolower($el->localName), self::SVG_TAGS, true) || ($el->localName === 'style' && $unsafe($el->textContent))) {
                $el->parentNode?->removeChild($el);

                continue;
            }
            foreach (iterator_to_array($el->attributes) as $attr) {
                $name = strtolower($attr->localName);
                if (str_starts_with($name, 'on') || $unsafe($attr->value) || ($name === 'href' && ! str_starts_with(trim($attr->value), '#'))) {
                    $el->removeAttributeNode($attr);
                }
            }
        }

        return $doc->saveXML($root);
    }

    private function canvas(int $w, int $h): \GdImage
    {
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));

        return $img;
    }

    private function save(\GdImage $dst, \GdImage $src, string $dir, int $quality): string
    {
        ob_start();
        imagewebp($dst, null, $quality);
        $data = ob_get_clean();
        imagedestroy($dst);
        imagedestroy($src);

        $path = trim($dir, '/').'/'.Str::random(32).'.webp';
        Storage::disk('public')->put($path, $data);

        return $path;
    }
}
