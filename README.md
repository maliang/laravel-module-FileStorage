# FileStorage 文件存储模块

## 模块简介

FileStorage 是一个通用的文件存储模块，提供统一的文件上传、存储和管理接口。支持多种存储驱动（本地、阿里云 OSS、腾讯云 COS、七牛云等），自动生成图片缩略图，并记录完整的文件元信息。

**模块类型**: Foundation（基础层）  
**优先级**: 20  
**关键词**: storage, upload, file, image

## 核心功能

- ✅ 文件上传（表单上传、Base64 上传）
- ✅ 多驱动支持（本地、OSS、COS、七牛云）
- ✅ 图片自动缩略图生成
- ✅ 文件类型验证和大小限制
- ✅ 文件元信息记录（MIME、尺寸、哈希值）
- ✅ 文件分组管理
- ✅ 用户文件关联

## 安装

### 1. 启用模块

```bash
php artisan module:enable FileStorage
```

### 2. 运行迁移

```bash
php artisan module:migrate FileStorage
```

### 3. 发布配置（可选）

```bash
php artisan vendor:publish --tag=filestorage-config
```

## 配置说明

配置文件位置：`config/filestorage.php`

### 外部模型配置

本模块的用户关联支持配置化，可通过环境变量或配置文件自定义：

**通过环境变量**：

```env
# .env
FILESTORAGE_USER_MODEL=App\Models\User
```

**通过配置文件**：

```php
// config/filestorage.php
'models' => [
    'user' => App\Models\User::class,
],
'fields' => [
    'user' => [
        'name' => 'name',      // 用户名称字段
        'display' => 'name',   // 用户显示名称字段
    ],
],
```

这使得 FileStorage 模块可以独立部署，无需依赖 Member 模块。

### 基础配置

```php
return [
    // 默认存储驱动
    'default' => env('FILESTORAGE_DRIVER', 'local'),
    
    // 驱动配置
    'drivers' => [
        'local' => [
            'driver' => 'local',
            'url' => env('APP_URL') . '/storage',
        ],
        'oss' => [
            'driver' => 'oss',
            'access_key' => env('OSS_ACCESS_KEY'),
            'secret_key' => env('OSS_SECRET_KEY'),
            'bucket' => env('OSS_BUCKET'),
            'endpoint' => env('OSS_ENDPOINT'),
            'url' => env('OSS_URL'),
        ],
    ],
    
    // 上传配置
    'upload' => [
        'max_size' => 10 * 1024 * 1024, // 10MB
        'allowed_extensions' => [
            'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'video' => ['mp4', 'avi', 'mov'],
            'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
            'other' => ['zip', 'rar'],
        ],
        'path_format' => '{type}/{year}/{month}/{day}',
    ],
    
    // 图片配置
    'image' => [
        'quality' => 85,
        'thumbnails' => [
            'small' => ['width' => 150, 'height' => 150],
            'medium' => ['width' => 300, 'height' => 300],
            'large' => ['width' => 800, 'height' => 800],
        ],
    ],
];
```

### 环境变量

```env
# 本地存储
FILESTORAGE_DRIVER=local

# 阿里云 OSS
FILESTORAGE_DRIVER=oss
OSS_ACCESS_KEY=your_access_key
OSS_SECRET_KEY=your_secret_key
OSS_BUCKET=your_bucket
OSS_ENDPOINT=oss-cn-hangzhou.aliyuncs.com
OSS_URL=https://your-bucket.oss-cn-hangzhou.aliyuncs.com
```

## 使用示例

### 1. 文件上传（表单）

```php
use Modules\FileStorage\Services\FileStorageService;

class YourController extends Controller
{
    protected FileStorageService $storage;
    
    public function __construct(FileStorageService $storage)
    {
        $this->storage = $storage;
    }
    
    public function upload(Request $request)
    {
        $attachment = $this->storage->upload(
            $request->file('file'),
            auth()->id(),        // 用户 ID
            'avatar',            // 分组（可选）
            'oss'                // 驱动（可选，默认使用配置的驱动）
        );
        
        return response()->json([
            'id' => $attachment->id,
            'url' => $attachment->url,
            'name' => $attachment->name,
            'size' => $attachment->human_size,
        ]);
    }
}
```

### 2. Base64 图片上传

```php
public function uploadBase64(Request $request)
{
    $attachment = $this->storage->uploadBase64(
        $request->input('image'),  // data:image/png;base64,iVBORw0KG...
        auth()->id(),
        'editor'
    );
    
    return response()->json([
        'url' => $attachment->url,
    ]);
}
```

### 3. 获取文件信息

```php
use Modules\FileStorage\Models\Attachment;

$attachment = Attachment::find($id);

// 基本信息
echo $attachment->name;          // 文件名
echo $attachment->url;           // 访问 URL
echo $attachment->size;          // 字节大小
echo $attachment->human_size;    // 人类可读大小（如 "2.5 MB"）
echo $attachment->mime_type;     // MIME 类型
echo $attachment->extension;     // 扩展名

// 图片信息
if ($attachment->isImage()) {
    echo $attachment->width;     // 宽度
    echo $attachment->height;    // 高度
    
    // 获取缩略图
    echo $attachment->getThumbnailUrl('small');
    echo $attachment->getThumbnailUrl('medium');
    echo $attachment->getThumbnailUrl('large');
}

// 用户关联
$user = $attachment->user;
```

### 4. 删除文件

```php
$attachment = Attachment::find($id);
$this->storage->delete($attachment);  // 同时删除存储文件和数据库记录
```

### 5. 查询用户文件

```php
// 获取用户所有文件
$attachments = Attachment::where('user_id', $userId)->get();

// 按分组查询
$avatars = Attachment::where('user_id', $userId)
    ->where('group', 'avatar')
    ->get();

// 按类型查询
$images = Attachment::where('user_id', $userId)
    ->where('type', 'image')
    ->get();
```

### 6. 直接使用驱动

```php
use Modules\FileStorage\Services\FileStorageService;

$storage = app(FileStorageService::class);

// 获取驱动实例
$driver = $storage->driver('oss');

// 上传文件
$result = $driver->upload($file, 'uploads/2024/01');

// 检查文件是否存在
if ($driver->exists('path/to/file.jpg')) {
    // ...
}

// 获取文件内容
$content = $driver->get('path/to/file.txt');

// 删除文件
$driver->delete('path/to/file.jpg');

// 复制文件
$driver->copy('from/path.jpg', 'to/path.jpg');

// 移动文件
$driver->move('from/path.jpg', 'to/path.jpg');
```

## API 路由

### 前台 API

```
POST /api/upload              - 文件上传
POST /api/upload/base64       - Base64 图片上传
```

### 后台 API

```
GET    /admin/attachments           - 附件列表
GET    /admin/attachments/{id}      - 附件详情
DELETE /admin/attachments/{id}      - 删除附件
```

## 数据库表结构

### attachments 表

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| user_id | bigint | 用户 ID |
| group | string | 分组标识 |
| driver | string | 存储驱动 |
| type | string | 文件类型（image/video/document/other） |
| name | string | 原始文件名 |
| path | string | 存储路径 |
| url | string | 访问 URL |
| size | bigint | 文件大小（字节） |
| mime_type | string | MIME 类型 |
| extension | string | 文件扩展名 |
| hash | string | 文件哈希值（MD5） |
| thumbnails | json | 缩略图信息 |
| meta | json | 元信息（宽度、高度等） |
| created_at | timestamp | 创建时间 |
| updated_at | timestamp | 更新时间 |

## 扩展开发

### 自定义存储驱动

1. 创建驱动类实现 `StorageDriver` 接口：

```php
namespace App\Drivers;

use Modules\FileStorage\Contracts\StorageDriver;
use Illuminate\Http\UploadedFile;

class CustomDriver implements StorageDriver
{
    public function upload(UploadedFile $file, string $path, array $options = []): array
    {
        // 实现上传逻辑
        return [
            'path' => $storedPath,
            'url' => $publicUrl,
            'size' => $fileSize,
        ];
    }
    
    // 实现其他接口方法...
}
```

2. 在 `FileStorageService::createDriver()` 中注册驱动：

```php
protected function createDriver(string $name, array $config): StorageDriver
{
    return match ($driver) {
        'custom' => new \App\Drivers\CustomDriver($config),
        // ...
    };
}
```

## 常见问题

### 1. 上传失败：文件大小超出限制

检查配置文件中的 `upload.max_size` 设置，同时确保 PHP 配置：

```ini
upload_max_filesize = 10M
post_max_size = 10M
```

### 2. 图片缩略图未生成

确保已安装 `intervention/image` 包：

```bash
composer require intervention/image
```

### 3. OSS 上传失败

检查环境变量配置是否正确，确保 Access Key 有写入权限。

## 依赖模块

- **Member**: 用户关联（可选）

## 技术栈

- Laravel Storage
- Intervention Image（图片处理）
- 多云存储 SDK（OSS/COS/七牛云）
