<?php

namespace App\Livewire;

use App\Models\Sale;
use App\Services\SyncService;
use Livewire\Component;

class SyncStatus extends Component
{
    public string $statusMessage = '';
    public string $statusType = ''; // 'success' | 'error'

    public function sync(SyncService $syncService): void
    {
        $this->statusMessage = '';
        $this->statusType = '';

        try {
            $result = $syncService->syncAll();
            $pushed = $result['push']['synced'] ?? 0;
            $products = $result['pull']['products'] ?? 0;
            $errorsCount = count($result['push']['errors'] ?? []);

            $this->statusType = $errorsCount > 0 ? 'error' : 'success';
            $this->statusMessage = $errorsCount > 0
                ? "Synced {$pushed} sales, {$products} products ({$errorsCount} errors)."
                : "Synced {$pushed} sales, {$products} products.";

            $this->js('setTimeout(() => window.location.reload(), 600)');
        } catch (\Throwable $e) {
            $this->statusType = 'error';
            $this->statusMessage = $e->getMessage();
        }
    }

    public function render()
    {
        $pendingCount = Sale::whereNull('synced_at')->count();

        return view('livewire.sync-status', [
            'pendingCount' => $pendingCount,
        ]);
    }
}
