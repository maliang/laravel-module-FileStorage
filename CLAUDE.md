# FileStorage 模块 - Claude 开发指令

## 工作流偏好

### 代码修改流程

1. **先读后写**: 修改代码前必须先用 Read 工具读取文件
2. **理解上下文**: 查看相关的 Model、Service、Controller 理解业务逻辑
3. **检查依赖**: 确认接口实现、类型定义是否完整
4. **小步提交**: 每个功能点完成后立即测试，不要累积修改

### 新增功能流程

1. **查看现有实现**: 先查看类似功能的实现方式
2. **遵循模式**: 保持与现有代码风格一致
3. **接口优先**: 如果涉及驱动扩展，先定义接口
4. **配置外置**: 可配置项放入 config 文件，不要硬编码

### 测试流程

1. **单元测试**: 新增驱动必须编写单元测试
2. **集成测试**: 上传流程需要端到端测试
3. **边界测试**: 测试文件大小限制、类型限制等边界情况

## 特定约束

### 文件操作约束

- ❌ **禁止直接操作文件系统**: 必须通过 StorageDriver 接口
- ❌ **禁止硬编码路径**: 使用配置文件中的路径格式
- ❌ **禁止跳过验证**: 所有上传必须经过 validateFile()
- ✅ **使用驱动抽象**: 通过 `$this->driver()` 获取驱动实例
- ✅ **记录完整信息**: 所有文件操作必须记录到数据库

### 安全约束

- ❌ **禁止信任用户输入**: 文件扩展名、MIME 类型必须验证
- ❌ **禁止执行上传文件**: 上传目录禁止执行权限
- ❌ **禁止暴露内部路径**: 返回的路径必须是相对路径或 URL
- ✅ **使用白名单**: 文件类型采用白名单机制
- ✅ **计算哈希值**: 所有文件必须计算 MD5 哈希

### 性能约束

- ❌ **禁止同步生成缩略图**: 大图片缩略图应放入队列
- ❌ **禁止加载完整 JSON**: 列表查询不要加载 thumbnails 和 meta
- ✅ **使用延迟加载**: 关联关系使用 lazy loading
- ✅ **批量操作**: 提供批量删除、批量查询接口

### 配置约束

- ❌ **禁止在代码中写死配置**: 使用 `config('filestorage.xxx')`
- ❌ **禁止修改默认驱动**: 通过参数传递驱动名称
- ✅ **支持运行时切换**: 允许每次上传指定不同驱动
- ✅ **环境变量优先**: 敏感信息使用 `env()` 读取

## 代码风格

### 命名规范

```php
// 驱动类命名: {Provider}Driver
class OssDriver implements StorageDriver {}
class CosDriver implements StorageDriver {}

// 服务方法命名: 动词开头
public function upload() {}
public function delete() {}
public function generateThumbnails() {}

// 配置键命名: 小写下划线
'max_size' => 10 * 1024 * 1024,
'allowed_extensions' => [],
'path_format' => '{type}/{year}/{month}/{day}',

// 数据库字段: 小写下划线
'user_id', 'mime_type', 'created_at'
```

### 返回格式规范

```php
// 驱动方法返回格式（必须包含这三个键）
return [
    'path' => 'uploads/2024/01/abc.jpg',  // 存储路径
    'url' => 'https://cdn.example.com/...', // 访问 URL
    'size' => 102400,                      // 文件大小（字节）
];

// API 响应格式
return response()->json([
    'success' => true,
    'data' => [
        'id' => $attachment->id,
        'url' => $attachment->url,
        'name' => $attachment->name,
        'size' => $attachment->size,
        'type' => $attachment->type,
        'thumbnails' => $attachment->thumbnails,
    ],
]);

// 错误响应格式
return response()->json([
    'success' => false,
    'message' => '文件大小超出限制',
], 400);
```

### 异常处理规范

```php
// 验证失败抛出异常
if ($file->getSize() > $maxSize) {
    throw new \Exception('文件大小超出限制');
}

// 驱动操作失败捕获异常
try {
    $result = $driver->upload($file, $path);
} catch (\Exception $e) {
    // 记录日志
    \Log::error('文件上传失败', [
        'file' => $file->getClientOriginalName(),
        'error' => $e->getMessage(),
    ]);
    throw $e;
}

// 缩略图生成失败不影响主流程
try {
    $thumbnails = $this->generateThumbnails($file, $path, $driver);
} catch (\Exception $e) {
    // 静默失败，不抛出异常
    $thumbnails = [];
}
```

### 注释规范

```php
/**
 * 上传文件
 *
 * @param UploadedFile $file 上传的文件
 * @param int|null $userId 用户 ID
 * @param string|null $group 分组标识
 * @param string|null $driver 存储驱动名称
 * @return Attachment 附件模型
 * @throws \Exception 文件验证失败或上传失败
 */
public function upload(
    UploadedFile $file,
    ?int $userId = null,
    ?string $group = null,
    ?string $driver = null
): Attachment {
    // ...
}
```

## 常用命令

### 开发命令

```bash
# 启用模块
php artisan module:enable FileStorage

# 运行迁移
php artisan module:migrate FileStorage

# 回滚迁移
php artisan module:migrate-rollback FileStorage

# 生成模型
php artisan module:make-model Attachment FileStorage

# 生成控制器
php artisan module:make-controller UploadController FileStorage

# 生成服务类
php artisan module:make-service FileStorageService FileStorage
```

### 测试命令

```bash
# 运行模块测试
php artisan test --filter=FileStorage

# 运行特定测试
php artisan test Modules/FileStorage/Tests/Unit/FileStorageServiceTest.php

# 生成测试覆盖率报告
php artisan test --coverage --filter=FileStorage
```

### 调试命令

```bash
# 查看路由
php artisan route:list --path=upload

# 清除缓存
php artisan cache:clear
php artisan config:clear

# 查看配置
php artisan config:show filestorage

# 查看日志
tail -f storage/logs/laravel.log
```

## 常见任务

### 添加新的存储驱动

```bash
# 1. 创建驱动类
# Modules/FileStorage/app/Drivers/OssDriver.php

# 2. 实现 StorageDriver 接口的所有方法

# 3. 在 FileStorageService::createDriver() 中注册

# 4. 添加配置到 config/filestorage.php

# 5. 编写单元测试

# 6. 更新文档
```

### 修改上传限制

```php
// config/filestorage.php

'upload' => [
    'max_size' => 20 * 1024 * 1024,  // 改为 20MB
    'allowed_extensions' => [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'],  // 添加 svg
        // ...
    ],
],
```

### 添加新的缩略图尺寸

```php
// config/filestorage.php

'image' => [
    'thumbnails' => [
        'tiny' => ['width' => 50, 'height' => 50],      // 新增
        'small' => ['width' => 150, 'height' => 150],
        'medium' => ['width' => 300, 'height' => 300],
        'large' => ['width' => 800, 'height' => 800],
        'xlarge' => ['width' => 1200, 'height' => 1200], // 新增
    ],
],
```

### 实现文件去重

```php
// 在 FileStorageService::upload() 中添加

$hash = md5_file($file->getRealPath());

// 检查是否已存在相同文件
$existing = Attachment::where('hash', $hash)
    ->where('user_id', $userId)
    ->first();

if ($existing) {
    // 复用已存在的文件
    return $existing;
}

// 继续上传流程...
```

### 异步生成缩略图

```php
// 创建队列任务
php artisan module:make-job GenerateThumbnails FileStorage

// 在 upload() 方法中分发任务
if ($type === 'image') {
    GenerateThumbnails::dispatch($attachment);
}

// 在任务中生成缩略图
public function handle()
{
    $thumbnails = $this->storage->generateThumbnails(...);
    $this->attachment->update(['thumbnails' => $thumbnails]);
}
```

## 故障排查清单

### 上传失败

```bash
# 1. 检查文件权限
ls -la storage/app/public

# 2. 检查存储空间
df -h

# 3. 检查 PHP 配置
php -i | grep upload_max_filesize
php -i | grep post_max_size

# 4. 检查日志
tail -f storage/logs/laravel.log

# 5. 测试驱动连接
php artisan tinker
>>> $storage = app(\Modules\FileStorage\Services\FileStorageService::class);
>>> $driver = $storage->driver('oss');
>>> $driver->exists('test.txt');
```

### 缩略图未生成

```bash
# 1. 检查 intervention/image 是否安装
composer show intervention/image

# 2. 检查 GD 扩展
php -m | grep gd

# 3. 检查图片格式支持
php artisan tinker
>>> $manager = new \Intervention\Image\ImageManager(['driver' => 'gd']);
>>> $image = $manager->make('path/to/image.jpg');

# 4. 查看异常日志
grep "thumbnail" storage/logs/laravel.log
```

### URL 无法访问

```bash
# 1. 检查软链接
ls -la public/storage

# 2. 创建软链接
php artisan storage:link

# 3. 检查云存储配置
php artisan config:show filestorage.drivers.oss

# 4. 测试 URL 可访问性
curl -I https://your-cdn.com/path/to/file.jpg
```

## 注意事项

1. **不要自动提交代码**: 等待用户明确要求时再提交
2. **不要修改核心接口**: StorageDriver 接口变更会影响所有驱动
3. **不要删除配置项**: 可以添加新配置，但不要删除现有配置
4. **不要跳过测试**: 驱动相关修改必须经过测试
5. **不要暴露敏感信息**: Access Key 等信息使用环境变量
6. **不要忽略错误**: 上传失败必须记录日志并返回明确错误信息
7. **不要阻塞请求**: 耗时操作（如大图缩略图）应使用队列
8. **不要信任文件名**: 使用生成的文件名，不要直接使用用户上传的文件名

## 开发检查清单

### 新增驱动

- [ ] 实现 StorageDriver 接口的所有方法
- [ ] 添加驱动配置到 config 文件
- [ ] 在 createDriver() 中注册驱动
- [ ] 编写单元测试
- [ ] 测试上传、删除、URL 访问
- [ ] 更新 README.md 和 AGENTS.md
- [ ] 添加环境变量示例到 .env.example

### 修改上传逻辑

- [ ] 读取现有代码理解流程
- [ ] 确认修改不影响现有功能
- [ ] 更新相关验证逻辑
- [ ] 测试各种文件类型
- [ ] 测试边界情况（大文件、特殊字符等）
- [ ] 更新文档

### 添加新功能

- [ ] 查看类似功能的实现
- [ ] 保持代码风格一致
- [ ] 添加必要的配置项
- [ ] 编写测试用例
- [ ] 更新 API 文档
- [ ] 考虑向后兼容性
