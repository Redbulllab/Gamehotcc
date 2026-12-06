<?php

namespace App\Services\Users;

use App\Services\Media\ImageProcessor;
use Illuminate\Http\UploadedFile;

/** Ảnh đại diện: cắt vuông N×N WebP (xem ImageProcessor) */
class AvatarProcessor
{
    public function __construct(private readonly ImageProcessor $images) {}

    public function store(UploadedFile $file, ?string $oldPath = null): string
    {
        $size = (int) config('worldgame.avatar.size');
        $path = $this->images->cover($file, 'avatars', $size, $size);
        $this->delete($oldPath);

        return $path;
    }

    public function delete(?string $path): void
    {
        $this->images->delete($path);
    }
}
