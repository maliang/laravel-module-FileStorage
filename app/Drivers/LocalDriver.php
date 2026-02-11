<?php

namespace Modules\FileStorage\Drivers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\FileStorage\Contracts\StorageDriver;

class LocalDriver implements StorageDriver
{
    protected array $config;
    protected string $disk = 'public';

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function upload(UploadedFile $file, string $path, array $options = []): array
    {
        $filename = $options['filename'] ?? $this->generateFilename($file);
        $fullPath = rtrim($path, '/') . '/' . $filename;

        Storage::disk($this->disk)->putFileAs($path, $file, $filename);

        return [
            'path' => $fullPath,
            'url' => $this->url($fullPath),
            'size' => $file->getSize(),
        ];
    }

    public function put(string $content, string $path, array $options = []): array
    {
        Storage::disk($this->disk)->put($path, $content);

        return [
            'path' => $path,
            'url' => $this->url($path),
            'size' => strlen($content),
        ];
    }

    public function delete(string $path): bool
    {
        return Storage::disk($this->disk)->delete($path);
    }

    public function exists(string $path): bool
    {
        return Storage::disk($this->disk)->exists($path);
    }

    public function url(string $path): string
    {
        return rtrim($this->config['url'] ?? '', '/') . '/' . ltrim($path, '/');
    }

    public function size(string $path): int
    {
        return Storage::disk($this->disk)->size($path);
    }

    public function get(string $path): ?string
    {
        return Storage::disk($this->disk)->get($path);
    }

    public function copy(string $from, string $to): bool
    {
        return Storage::disk($this->disk)->copy($from, $to);
    }

    public function move(string $from, string $to): bool
    {
        return Storage::disk($this->disk)->move($from, $to);
    }

    protected function generateFilename(UploadedFile $file): string
    {
        return md5(uniqid() . $file->getClientOriginalName()) . '.' . $file->getClientOriginalExtension();
    }
}
