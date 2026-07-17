<?php

namespace App\Jobs;

use App\Models\WifiSession;
use App\Services\MikrotikService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class DisconnectMikrotikUser implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public string $sessionId,
    ) {}

    public function handle(MikrotikService $mikrotikService): void
    {
        $session = WifiSession::find($this->sessionId);

        if (! $session) {
            Log::warning('MikroTik disconnect skipped because session was not found', [
                'session_id' => $this->sessionId,
            ]);

            return;
        }

        $mikrotikService->disconnectUser($session);
    }
}
