<?php

namespace Modules\FileStorage\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class Uninstall extends Command
{
    protected $signature = 'filestorage:uninstall {--force : 强制执行}';
    protected $description = '卸载 FileStorage 模块';

    protected array $tables = [
        'attachments',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling FileStorage module...');

        if (!$this->option('force') && !$this->confirm('This will delete all attachment data. Continue?')) {
            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        $this->info('FileStorage module uninstalled successfully!');
        return self::SUCCESS;
    }
}
