# FileStorage 模块 - AI 代理开发指南

## 模块概述

**模块名称**: FileStorage  
**模块别名**: filestorage  
**模块类型**: Foundation（基础层）  
**优先级**: 20  
**描述**: 通用存储模块，提供文件上传、图片处理、多驱动支持

### 核心职责

1. **文件上传管理**: 处理表单上传和 Base64 上传
2. **多驱动支持**: 统一接口支持本地、OSS、COS、七牛云等存储
3. **图片处理**: 自动生成多尺寸缩略图
4. **文件元信息**: 记录文件类型、大小、哈希值、MIME 类型等
5. **文件验证**: 类型白名单、大小限制
6. **用户关联**: 追踪文件所属用户和分组

### 设计原则

- **驱动抽象**: 通过 `StorageDriver` 接口统一不同存储服务
- **自动化处理**: 图片自动生成缩略图，自动计算哈希值
- **灵活配置**: 支持运行时指定驱动，支持多驱动并存
- **完整记录**: 数据库记录所有文件元信息，便于管理和审计

## 目录结构

```
FileStorage/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── Install.php              # 模块安装命令
│   │       └── Uninstall.php            # 模块卸载命令
│   ├── Contracts/
│   │   └── StorageDriver.php            # 存储驱动接口
│   ├── Drivers/
│   │   ├── LocalDriver.php              # 本地存储驱动
│   │   ├── OssDriver.php                # 阿里云 OSS 驱动（待实现）
│   │   ├── CosDriver.php                # 腾讯云 COS 驱动（待实现）
│   │   └── QiniuDriver.php              # 七牛云驱动（待实现）
│   ├── Http/
│   │   └── Controllers/
│   │       ├── UploadController.php     # 前台上传控制器
│   │       └── Admin/
│   │           └── AttachmentController.php  # 后台附件管理
│   ├── Models/
│   │   └── Attachment.php               # 附件模型
│   ├── Providers/
│   │   └── FileStorageServiceProvider.php    # 服务提供者
│   └── Services/
│       └── FileStorageService.php       # 文件存储服务
├── config/
│   └── filestorage.php                  # 配置文件（待创建）
├── database/
│   └── migrations/
│       └── create_attachments_table.php # 附件表迁移
├── routes/
│   ├── api.php                          # API 路由
│   └── admin.php                        # 后台路由
└── module.json                          # 模块配置
```

## 数据模型

### Attachment（附件模型）

**表名**: `attachments`

**字段说明**:

| 字段 | 类型 | 索引 | 说明 |
|------|------|------|------|
| id | bigint | PK | 主键 |
| user_id | bigint | INDEX | 用户 ID |
| group | string(32) | INDEX | 分组标识（avatar/editor/product 等） |
| driver | string(32) | - | 存储驱动（local/oss/cos/qiniu） |
| type | string(32) | INDEX | 文件类型（image/video/document/other） |
| name | string(255) | - | 原始文件名 |
| path | string(500) | - | 存储路径 |
| url | string(500) | - | 访问 URL |
| size | bigint | - | 文件大小（字节） |
| mime_type | string(100) | - | MIME 类型 |
| extension | string(20) | - | 文件扩展名 |
| hash | string(64) | INDEX | 文件哈希值（MD5，用于去重） |
| thumbnails | json | - | 缩略图信息 `{"small": {"url": "...", "width": 150, "height": 150}}` |
| meta | json | - | 元信息 `{"width": 1920, "height": 1080}` |
| created_at | timestamp | - | 创建时间 |
| updated_at | timestamp | - | 更新时间 |

**关联关系**:

- `belongsTo(Member::class, 'user_id')` - 所属用户

**访问器**:

- `human_size` - 人类可读的文件大小（如 "2.5 MB"）
- `width` - 图片宽度（从 meta 中提取）
- `height` - 图片高度（从 meta 中提取）

**方法**:

- `getThumbnailUrl(string $size)` - 获取指定尺寸的缩略图 URL
- `isImage()` - 是否为图片
- `isVideo()` - 是否为视频

## 核心接口

### StorageDriver 接口

所有存储驱动必须实现的接口：

```php
interface StorageDriver
{
    // 上传文件
    public function upload(UploadedFile $file, string $path, array $options = []): array;
    
    // 从内容上传
    public function put(string $content, string $path, array $options = []): array;
    
    // 删除文件
    public function delete(string $path): bool;
    
    // 检查文件是否存在
    public function exists(string $path): bool;
    
    // 获取文件 URL
    public function url(string $path): string;
    
    // 获取文件大小
    public function size(string $path): int;
    
    // 获取文件内容
    public function get(string $path): ?string;
    
    // 复制文件
    public function copy(string $from, string $to): bool;
    
    // 移动文件
    public function move(string $from, string $to): bool;
}
```

**返回格式**:

`upload()` 和 `put()` 方法返回：

```php
[
    'path' => 'uploads/2024/01/abc123.jpg',  // 存储路径
    'url' => 'https://cdn.example.com/...',  // 访问 URL
    'size' => 102400,                         // 文件大小（字节）
]
```

### FileStorageService 服务

**主要方法**:

```php
// 获取驱动实例
public function driver(?string $name = null): StorageDriver

// 上传文件
public function upload(
    UploadedFile $file,
    ?int $userId = null,
    ?string $group = null,
    ?string $driver = null
): Attachment

// 上传 Base64 图片
public function uploadBase64(
    string $base64,
    ?int $userId = null,
    ?string $group = null,
    ?string $driver = null
): Attachment

// 删除附件
public function delete(Attachment $attachment): bool
```

**内部方法**:

- `validateFile()` - 验证文件类型和大小
- `getFileType()` - 根据扩展名判断文件类型
- `generatePath()` - 生成存储路径（支持日期格式化）
- `generateThumbnails()` - 生成图片缩略图
- `getImageMeta()` - 获取图片元信息（宽高）

## API 端点

### 前台 API

```
POST /api/upload
  - 参数: file (文件), group (分组，可选)
  - 认证: member guard
  - 返回: {success, data: {id, url, name, size, type, thumbnails}}

POST /api/upload/base64
  - 参数: image (Base64 字符串), group (分组，可选)
  - 认证: member guard
  - 返回: {success, data: {id, url, name}}
```

### 后台 API

```
GET    /admin/attachments           - 附件列表
GET    /admin/attachments/{id}      - 附件详情
DELETE /admin/attachments/{id}      - 删除附件
```

## 配置项

### 驱动配置

```php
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
]
```

### 上传配置

```php
'upload' => [
    'max_size' => 10 * 1024 * 1024,  // 最大文件大小
    'allowed_extensions' => [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'video' => ['mp4', 'avi', 'mov'],
        'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx'],
        'other' => ['zip', 'rar'],
    ],
    'path_format' => '{type}/{year}/{month}/{day}',  // 路径格式
]
```

### 图片配置

```php
'image' => [
    'quality' => 85,  // 压缩质量
    'thumbnails' => [
        'small' => ['width' => 150, 'height' => 150],
        'medium' => ['width' => 300, 'height' => 300],
        'large' => ['width' => 800, 'height' => 800],
    ],
]
```

## 开发规范

### 添加新的存储驱动

1. **创建驱动类**:

```php
namespace Modules\FileStorage\Drivers;

use Modules\FileStorage\Contracts\StorageDriver;

class OssDriver implements StorageDriver
{
    protected array $config;
    
    public function __construct(array $config)
    {
        $this->config = $config;
    }
    
    // 实现接口方法...
}
```

2. **注册驱动**:

在 `FileStorageService::createDriver()` 中添加：

```php
return match ($driver) {
    'oss' => new OssDriver($config),
    // ...
};
```

3. **添加配置**:

在配置文件的 `drivers` 数组中添加驱动配置。

### 扩展文件类型

在配置文件的 `upload.allowed_extensions` 中添加：

```php
'allowed_extensions' => [
    'audio' => ['mp3', 'wav', 'flac'],  // 新增音频类型
    // ...
]
```

### 自定义缩略图尺寸

在配置文件的 `image.thumbnails` 中添加：

```php
'thumbnails' => [
    'tiny' => ['width' => 50, 'height' => 50],
    // ...
]
```

### 文件去重

通过 `hash` 字段可以实现文件去重：

```php
$existingFile = Attachment::where('hash', $hash)->first();
if ($existingFile) {
    // 复用已存在的文件
}
```

## 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

### 配置文件

`config/filestorage.php`

### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.user | Modules\Member\Models\Member | 用户模型 |

### 字段映射配置

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| fields.user.name | nickname | 用户名称字段 |
| fields.user.display | nickname | 用户显示名称字段 |

### 环境变量

| 变量名 | 说明 | 示例 |
|--------|------|------|
| FILESTORAGE_USER_MODEL | 自定义用户模型类 | App\Models\User |

### 可配置关联的模型

- `Attachment` - user() 关联通过 `config()` 配置，支持自定义用户模型

### 配置示例

**独立部署时自定义用户模型**：

```php
// config/filestorage.php
return [
    'models' => [
        'user' => App\Models\User::class,
    ],
    'fields' => [
        'user' => [
            'name' => 'name',      // 如果用户模型使用 name 字段
            'display' => 'name',
        ],
    ],
];
```

或通过环境变量：

```env
FILESTORAGE_USER_MODEL=App\Models\User
```

## 依赖关系

### 依赖的模块

- **Member**: 用户关联（软依赖，可配置）

### 被依赖的模块

- **Shop**: 商品图片上传
- **Member**: 用户头像上传
- **Content**: 文章图片上传
- 其他需要文件上传功能的模块

### 外部依赖

- `intervention/image`: 图片处理库（可选，用于生成缩略图）
- 各云存储 SDK（按需安装）:
  - `aliyuncs/oss-sdk-php`: 阿里云 OSS
  - `qcloud/cos-sdk-v5`: 腾讯云 COS
  - `qiniu/php-sdk`: 七牛云

## 工作流程

### 文件上传流程

```
1. 接收上传请求（表单或 Base64）
   ↓
2. 验证文件（类型、大小）
   ↓
3. 确定文件类型（image/video/document/other）
   ↓
4. 生成存储路径（按日期分组）
   ↓
5. 调用驱动上传文件
   ↓
6. 如果是图片，生成缩略图
   ↓
7. 计算文件哈希值
   ↓
8. 保存附件记录到数据库
   ↓
9. 返回附件信息
```

### 文件删除流程

```
1. 查询附件记录
   ↓
2. 获取对应驱动
   ↓
3. 删除原文件
   ↓
4. 删除所有缩略图
   ↓
5. 删除数据库记录
```

## 测试要点

### 单元测试

- 驱动接口实现测试
- 文件类型判断测试
- 路径生成测试
- 文件验证测试

### 集成测试

- 文件上传完整流程
- Base64 上传流程
- 缩略图生成测试
- 文件删除测试
- 多驱动切换测试

### 边界测试

- 超大文件上传
- 不支持的文件类型
- 无效的 Base64 数据
- 驱动连接失败处理

## 性能优化

1. **异步处理**: 缩略图生成可以放入队列异步处理
2. **CDN 加速**: 使用云存储的 CDN 功能
3. **文件去重**: 通过哈希值避免重复存储
4. **延迟加载**: 附件列表不加载完整 meta 和 thumbnails 数据
5. **批量删除**: 提供批量删除接口减少数据库查询

## 安全考虑

1. **文件类型验证**: 严格的扩展名白名单
2. **MIME 类型检查**: 验证文件真实类型
3. **文件大小限制**: 防止恶意上传大文件
4. **路径遍历防护**: 禁止 `../` 等路径操作
5. **权限控制**: 验证用户是否有权删除文件
6. **病毒扫描**: 集成病毒扫描服务（可选）

## 故障排查

### 上传失败

1. 检查文件大小是否超限
2. 检查文件类型是否在白名单
3. 检查存储驱动配置是否正确
4. 检查存储空间是否充足
5. 检查网络连接（云存储）

### 缩略图未生成

1. 检查是否安装 `intervention/image`
2. 检查 GD 或 Imagick 扩展是否启用
3. 检查图片格式是否支持
4. 查看日志中的异常信息

### URL 无法访问

1. 检查驱动配置中的 `url` 设置
2. 检查云存储的访问权限（公开读）
3. 检查 CDN 配置
4. 检查防火墙规则
