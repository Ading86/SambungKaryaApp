<?php

namespace App\Console\Commands;

use App\Enums\CollaborationStatus;
use App\Models\Collaboration;
use App\Services\CollaborationService;
use Illuminate\Console\Command;

class ReleaseUnpaidCollaborations extends Command
{
    protected $signature = 'collaborations:release-unpaid';
    protected $description = 'Lepas slot talenta yang belum dibayar melewati payment_due_hours.';

    public function handle(CollaborationService $service): int
    {
        $n = 0;
        Collaboration::where('status', CollaborationStatus::AwaitingPayment->value)->where('payment_due_at', '<', now())->each(function ($c) use ($service, &$n) {
            $service->releaseSlot($c, 'Pembayaran tidak dilakukan tepat waktu.');
            $n++;
        });
        $this->info("$n slot dilepas.");

        return self::SUCCESS;
    }
}
