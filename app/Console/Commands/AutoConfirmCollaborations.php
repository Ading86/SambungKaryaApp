<?php

namespace App\Console\Commands;

use App\Enums\CollaborationStatus;
use App\Models\Collaboration;
use App\Services\CollaborationService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class AutoConfirmCollaborations extends Command
{
    protected $signature = 'collaborations:auto-confirm';
    protected $description = 'Konfirmasi otomatis hasil kerja yang tidak direspons UMKM selama N hari.';

    public function handle(CollaborationService $service): int
    {
        $n = 0;
        Collaboration::where('status', CollaborationStatus::Submitted->value)->where('auto_confirm_at', '<=', now())->each(function ($c) use ($service, &$n) {
            try {
                $service->complete($c, null);
                $n++;
            } catch (ValidationException) {
                // ada laporan masalah terbuka: ditahan
            }
        });
        $this->info("$n kolaborasi dikonfirmasi otomatis.");

        return self::SUCCESS;
    }
}
