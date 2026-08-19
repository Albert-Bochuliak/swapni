<?php

namespace App\Services;

class SyncResult
{
    public int $fetched = 0;
    public int $imported = 0;
    public int $skipped = 0;
    public int $failed = 0;

    /**
     * Converts counters to array for logging or API responses.
     *
     * @return array{fetched:int,imported:int,skipped:int,failed:int}
     */
    public function toArray(): array
    {
        return [
            'fetched' => $this->fetched,
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'failed' => $this->failed,
        ];
    }

    /**
     * Returns process exit code based on failed counter.
     *
     * @return int 0 when successful, 1 when there are failures.
     */
    public function getExitCode(): int
    {
        return $this->failed > 0 ? 1 : 0;
    }
}
