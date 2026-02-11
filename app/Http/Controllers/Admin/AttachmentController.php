<?php

namespace Modules\FileStorage\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Popconfirm, Image, Tag};
use Lartrix\Schema\Components\Business\CrudPage;
use Lartrix\Schema\Actions\{CallAction, FetchAction};
use Modules\FileStorage\Models\Attachment;

class AttachmentController extends CrudController
{
    protected function getModelClass(): string
    {
        return Attachment::class;
    }

    protected function getResourceName(): string
    {
        return '附件';
    }

    protected function getDefaultOrder(): array
    {
        return ['id' => 'desc'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('group')) {
            $query->where('group', $request->input('group'));
        }
    }

    protected function getStoreRules(): array
    {
        return [];
    }

    protected function getUpdateRules(int $id): array
    {
        return [];
    }

    protected function transformItem($item): array
    {
        $data = $item->toArray();
        $data['human_size'] = $item->human_size;
        return $data;
    }

    protected function listUi(): array
    {
        $schema = CrudPage::make('附件管理')
            ->apiPrefix('/api/admin/filestorage/attachments')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'preview', 'title' => '预览', 'width' => 100, 'slot' => [
                    Image::make()->props([
                        'src' => '{{ slotData.row.type === "image" ? slotData.row.url : "" }}',
                        'width' => 60,
                        'height' => 60,
                        'objectFit' => 'cover',
                        'fallbackSrc' => 'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><text y="16" font-size="12">📄</text></svg>',
                    ])->if('{{ slotData.row.type === "image" }}'),
                ]],
                ['key' => 'name', 'title' => '文件名', 'width' => 200, 'ellipsis' => true],
                ['key' => 'type', 'title' => '类型', 'width' => 100, 'slot' => [
                    Tag::make()->props([
                        'type' => "{{ {image:'success',video:'warning',audio:'info',document:'default'}[slotData.row.type] || 'default' }}",
                    ])->text('{{ slotData.row.type }}'),
                ]],
                ['key' => 'human_size', 'title' => '大小', 'width' => 100],
                ['key' => 'driver', 'title' => '存储', 'width' => 80],
                ['key' => 'group', 'title' => '分组', 'width' => 100],
                ['key' => 'created_at', 'title' => '上传时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 120, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', CallAction::make('window.open', ['{{ slotData.row.url }}']))->text('查看'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/filestorage/attachments/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1200)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '文件名', 'clearable' => true])],
                ['类型', 'type', Select::make()->props([
                    'placeholder' => '全部',
                    'clearable' => true,
                    'options' => [
                        ['label' => '图片', 'value' => 'image'],
                        ['label' => '视频', 'value' => 'video'],
                        ['label' => '音频', 'value' => 'audio'],
                        ['label' => '文档', 'value' => 'document'],
                    ],
                ])],
            ])
            ->data([])
            ->methods([]);

        return success($schema->build());
    }
}
