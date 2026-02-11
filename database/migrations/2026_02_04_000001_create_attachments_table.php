<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->comment('上传用户');
            $table->string('group', 32)->nullable()->comment('分组: avatar, product, article');
            $table->string('driver', 16)->default('local')->comment('存储驱动');
            $table->string('type', 16)->comment('类型: image, video, audio, document');
            $table->string('name')->comment('原始文件名');
            $table->string('path')->comment('存储路径');
            $table->string('url')->comment('访问URL');
            $table->unsignedInteger('size')->comment('文件大小(字节)');
            $table->string('mime_type', 64)->nullable();
            $table->string('extension', 16)->nullable();
            $table->string('hash', 32)->nullable()->comment('文件MD5');
            $table->json('thumbnails')->nullable()->comment('缩略图');
            $table->json('meta')->nullable()->comment('元信息');
            $table->timestamps();

            $table->index(['user_id', 'group']);
            $table->index(['type', 'created_at']);
            $table->index('hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
