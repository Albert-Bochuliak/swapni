<?php

namespace App\Console\Commands;

use App\Services\OrderSyncService;

class SyncOrdersCommand
{
    /**
     * @param OrderSyncService $syncService Service that executes order synchronization.
     */
    public function __construct(private OrderSyncService $syncService)
    {}

    /**
     * Executes CLI synchronization command.
     *
     * @return int Process exit code (0 for success, 1 for errors).
     */
    public function handle(): int
    {
        $this->line('Starting order synchronization...');
        $this->line('');

        $result = $this->syncService->sync();

        $this->displayResults($result);

        return $result->getExitCode();
    }

    /**
     * Prints synchronization summary to console.
     *
     * @param \App\Services\SyncResult $result Aggregated synchronization counters.
     * @return void
     */
    private function displayResults(\App\Services\SyncResult $result): void
    {
        $this->line('');
        $this->line("\033[36mSynchronization Summary:\033[0m");
        $this->line('  ' . "\033[32mFetched:\033[0m" . ' ' . $result->fetched);
        $this->line('  ' . "\033[32mImported:\033[0m" . ' ' . $result->imported);
        $this->line('  ' . "\033[33mSkipped:\033[0m" . ' ' . $result->skipped);
        $this->line('  ' . "\033[31mFailed:\033[0m" . ' ' . $result->failed);
        $this->line('');

        if ($result->failed > 0) {
            $this->line("\033[31mSynchronization completed with errors.\033[0m");
        } else {
            $this->line("\033[32mSynchronization completed successfully.\033[0m");
        }
    }

    /**
     * Writes one line to stdout.
     */
    private function line(string $message): void
    {
        fwrite(STDOUT, $message . PHP_EOL);
    }
}