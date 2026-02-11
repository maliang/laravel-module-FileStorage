<?php

namespace Modules\FileStorage\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\FileStorage\Services\FileStorageService;

class UploadController extends Controller
{
    protected FileStorageService $storage;

    public function __construct(FileStorageService $storage)
    {
        $this->storage = $storage;
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'group' => 'nullable|string|max:32',
        ]);

        try {
            $attachment = $this->storage->upload(
                $request->file('file'),
                auth()->guard('member')->id(),
                $request->input('group')
            );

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
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function uploadBase64(Request $request)
    {
        $request->validate([
            'image' => 'required|string',
            'group' => 'nullable|string|max:32',
        ]);

        try {
            $attachment = $this->storage->uploadBase64(
                $request->input('image'),
                auth()->guard('member')->id(),
                $request->input('group')
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $attachment->id,
                    'url' => $attachment->url,
                    'name' => $attachment->name,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
