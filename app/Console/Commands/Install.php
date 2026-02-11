<?php

namespace Modules\FileStorage\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class Install extends Command
{
    protected $signature = 'filestorage:install {--force : 强制执行，跳过确认}';

    protected $description = '安装 FileStorage 模块';

    public function handle(): int
    {
        $this->info('Installing FileStorage module...');
        $this->line('');

        // 1. 运行迁移
        $this->info('Step 1: Running migrations...');
        Artisan::call('migrate', [
            '--path' => 'Modules/FileStorage/database/migrations',
            '--force' => $this->option('force'),
        ]);
        $this->line(Artisan::output());

        // 2. 发布配置文件
        $this->info('Step 2: Publishing config...');
        Artisan::call('vendor:publish', [
            '--tag' => 'filestorage-config',
            '--force' => $this->option('force'),
        ]);
        $this->line('  Config published.');

        $this->line('');
        $this->info('FileStorage module installed successfully!');

        return self::SUCCESS;
    }
}
