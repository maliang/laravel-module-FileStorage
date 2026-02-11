<?php

namespace Modules\FileStorage\Contracts;

use Illuminate\Http\UploadedFile;

/**
 * 存储驱动接口
 */
interface StorageDriver
{
    /**
     * 上传文件
     *
     * @param UploadedFile $file 上传的文件
     * @param string $path 存储路径
     * @param array $options 选项
     * @return array{path: string, url: string, size: int}
     */
    public function upload(UploadedFile $file, string $path, array $options = []): array;

    /**
     * 从内容上传
     *
     * @param string $content 文件内容
     * @param string $path 存储路径
     * @param array $options 选项
     * @return array{path: string, url: string, size: int}
     */
    public function put(string $content, string $path, array $options = []): array;

    /**
     * 删除文件
     */
    public function delete(string $path): bool;

    /**
     * 检查文件是否存在
     */
    public function exists(string $path): bool;

    /**
     * 获取文件URL
     */
    public function url(string $path): string;

    /**
     * 获取文件大小
     */
    public function size(string $path): int;

    /**
     * 获取文件内容
     */
    public function get(string $path): ?string;

    /**
     * 复制文件
     */
    public function copy(string $from, string $to): bool;

    /**
     * 移动文件
     */
    public function move(string $from, string $to): bool;
}
