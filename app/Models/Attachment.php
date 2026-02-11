<?php

namespace Modules\FileStorage\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{

    protected $table = 'attachments';

    protected $fillable = [
        'user_id',
        'group',
        'driver',
        'type',
        'name',
        'path',
        'url',
        'size',
        'mime_type',
        'extension',
        'hash',
        'thumbnails',
        'meta',
    ];

    protected $casts = [
        'size' => 'integer',
        'thumbnails' => 'array',
        'meta' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('filestorage.models.user', \Modules\Member\Models\Member::class), 'user_id');
    }

    /**
     * 获取缩略图URL
     */
    public function getThumbnailUrl(string $size = 'medium'): ?string
    {
        return $this->thumbnails[$size]['url'] ?? $this->url;
    }

    /**
     * 获取人类可读的文件大小
     */
    public function getHumanSizeAttribute(): string
    {
        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * 是否为图片
     */
    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    /**
     * 是否为视频
     */
    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    /**
     * 获取图片宽度
     */
    public function getWidthAttribute(): ?int
    {
        return $this->meta['width'] ?? null;
    }

    /**
     * 获取图片高度
     */
    public function getHeightAttribute(): ?int
    {
        return $this->meta['height'] ?? null;
    }
}
