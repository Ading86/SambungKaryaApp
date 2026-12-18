<?php

namespace App\Console\Commands;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Console\Command;

class CloseExpiredProjects extends Command
{
    protected $signature = 'projects:close-expired';
    protected $description = 'Tutup proyek yang batas lamarannya lewat: ada talenta diterima -> dikerjakan, belum ada -> ditutup.';

    public function handle(ProjectService $service): int
    {
        $n = 0;
        Project::where('status', ProjectStatus::Published->value)->whereDate('apply_until', '<', today())->each(function ($p) use ($service, &$n) {
            $service->closeRecruitment($p);
            $n++;
        });
        $this->info("$n proyek diproses.");

        return self::SUCCESS;
    }
}
