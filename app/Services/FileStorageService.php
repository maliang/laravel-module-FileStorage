<?php

namespace Modules\FileStorage\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Modules\FileStorage\Contracts\StorageDriver;
use Modules\FileStorage\Drivers\LocalDriver;
use Modules\FileStorage\Models\Attachment;
use Intervention\Image\ImageManager;

class FileStorageService
{
    protected array $drivers = [];
    protected ?string $defaultDriver = null;

    public function __construct()
    {
        $this->defaultDriver = config('filestorage.default', 'local');
        $this->initDrivers();
    }

    protected function initDrivers(): void
    {
        $configs = config('filestorage.drivers', []);

        foreach ($configs as $name => $config) {
            $this->drivers[$name] = $this->createDriver($name, $config);
        }
    }

    protected function createDriver(string $name, array $config): StorageDriver
    {
        $driver = $config['driver'] ?? $name;

        return match ($driver) {
            'local' => new LocalDriver($config),
            'oss' => new \Modules\FileStorage\Drivers\OssDriver($config),
            'cos' => new \Modules\FileStorage\Drivers\CosDriver($config),
            'qiniu' => new \Modules\FileStorage\Drivers\QiniuDriver($config),
            default => new LocalDriver($config),
        };
    }

    public function driver(?string $name = null): StorageDriver
    {
        $name = $name ?? $this->defaultDriver;
        return $this->drivers[$name] ?? $this->drivers['local'];
    }

    /**
     * 上传文件
     */
    public function upload(
        UploadedFile $file,
        ?int $userId = null,
        ?string $group = null,
        ?string $driver = null
    ): Attachment {
        $this->validateFile($file);

        $type = $this->getFileType($file);
        $path = $this->generatePath($type);
        $storageDriver = $this->driver($driver);

        $result = $storageDriver->upload($file, $path);

        // 如果是图片，生成缩略图
        $thumbnails = [];
        if ($type === 'image') {
            $thumbnails = $this->generateThumbnails($file, $path, $storageDriver);
        }

        return Attachment::create([
            'user_id' => $userId,
            'group' => $group,
            'driver' => $driver ?? $this->defaultDriver,
            'type' => $type,
            'name' => $file->getClientOriginalName(),
            'path' => $result['path'],
            'url' => $result['url'],
            'size' => $result['size'],
            'mime_type' => $file->getMimeType(),
            'extension' => $file->getClientOriginalExtension(),
            'hash' => md5_file($file->getRealPath()),
            'thumbnails' => $thumbnails ?: null,
            'meta' => $type === 'image' ? $this->getImageMeta($file) : null,
        ]);
    }

    /**
     * 上传Base64图片
     */
    public function uploadBase64(
        string $base64,
        ?int $userId = null,
        ?string $group = null,
        ?string $driver = null
    ): Attachment {
        if (preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
            $extension = $matches[1];
            $base64 = substr($base64, strpos($base64, ',') + 1);
        } else {
            $extension = 'png';
        }

        $content = base64_decode($base64);
        $filename = md5(uniqid()) . '.' . $extension;
        $path = $this->generatePath('image') . '/' . $filename;

        $storageDriver = $this->driver($driver);
        $result = $storageDriver->put($content, $path);

        return Attachment::create([
            'user_id' => $userId,
            'group' => $group,
            'driver' => $driver ?? $this->defaultDriver,
            'type' => 'image',
            'name' => $filename,
            'path' => $result['path'],
            'url' => $result['url'],
            'size' => $result['size'],
            'mime_type' => 'image/' . $extension,
            'extension' => $extension,
            'hash' => md5($content),
        ]);
    }

    /**
     * 删除附件
     */
    public function delete(Attachment $attachment): bool
    {
        $driver = $this->driver($attachment->driver);

        // 删除原文件
        $driver->delete($attachment->path);

        // 删除缩略图
        if ($attachment->thumbnails) {
            foreach ($attachment->thumbnails as $thumb) {
                $driver->delete($thumb['path']);
            }
        }

        return $attachment->delete();
    }

    /**
     * 验证文件
     */
    protected function validateFile(UploadedFile $file): void
    {
        $maxSize = config('filestorage.upload.max_size', 10 * 1024 * 1024);
        if ($file->getSize() > $maxSize) {
            throw new \Exception('文件大小超出限制');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $allowed = config('filestorage.upload.allowed_extensions', []);
        $allAllowed = array_merge(...array_values($allowed));

        if (!in_array($extension, $allAllowed)) {
            throw new \Exception('不支持的文件类型');
        }
    }

    /**
     * 获取文件类型
     */
    protected function getFileType(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $allowed = config('filestorage.upload.allowed_extensions', []);

        foreach ($allowed as $type => $extensions) {
            if (in_array($extension, $extensions)) {
                return $type;
            }
        }

        return 'other';
    }

    /**
     * 生成存储路径
     */
    protected function generatePath(string $type): string
    {
        $format = config('filestorage.upload.path_format', '{type}/{year}/{month}/{day}');

        return str_replace(
            ['{type}', '{year}', '{month}', '{day}'],
            [$type, date('Y'), date('m'), date('d')],
            $format
        );
    }

    /**
     * 生成缩略图
     */
    protected function generateThumbnails(UploadedFile $file, string $basePath, StorageDriver $driver): array
    {
        $thumbnails = [];
        $configs = config('filestorage.image.thumbnails', []);

        if (empty($configs) || !class_exists(ImageManager::class)) {
            return $thumbnails;
        }

        try {
            $manager = new ImageManager(['driver' => 'gd']);
            $image = $manager->make($file->getRealPath());

            foreach ($configs as $name => $size) {
                $thumb = clone $image;
                $thumb->fit($size['width'], $size['height']);

                $filename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $file->getClientOriginalExtension();
                $thumbFilename = $filename . '_' . $name . '.' . $extension;
                $thumbPath = $basePath . '/thumbs/' . $thumbFilename;

                $content = $thumb->encode($extension, config('filestorage.image.quality', 85))->getEncoded();
                $result = $driver->put($content, $thumbPath);

                $thumbnails[$name] = [
                    'path' => $result['path'],
                    'url' => $result['url'],
                    'width' => $size['width'],
                    'height' => $size['height'],
                ];
            }
        } catch (\Exception $e) {
            // 缩略图生成失败不影响主流程
        }

        return $thumbnails;
    }

    /**
     * 获取图片元信息
     */
    protected function getImageMeta(UploadedFile $file): array
    {
        $size = getimagesize($file->getRealPath());

        return [
            'width' => $size[0] ?? 0,
            'height' => $size[1] ?? 0,
        ];
    }
}
