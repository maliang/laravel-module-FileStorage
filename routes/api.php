<?php

use Illuminate\Support\Facades\Route;
use Modules\FileStorage\Http\Controllers\Admin\AttachmentController;
use Modules\FileStorage\Http\Controllers\UploadController;

/*
|--------------------------------------------------------------------------
| 后台管理 API 路由
|--------------------------------------------------------------------------
*/
Route::prefix('api/admin/filestorage')->middleware(['auth:admin', \Lartrix\Middleware\Authenticate::class])->group(function () {
    Route::resource('attachments', AttachmentController::class)->parameters(['attachments' => 'id'])->except(['create', 'edit']);
});

/*
|--------------------------------------------------------------------------
| 通用上传 API
|--------------------------------------------------------------------------
*/
Route::prefix('api/filestorage')->middleware(['auth:member'])->group(function () {
    Route::post('upload', [UploadController::class, 'upload']);
    Route::post('upload/base64', [UploadController::class, 'uploadBase64']);
});
