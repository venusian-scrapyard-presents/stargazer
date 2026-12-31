<?php

namespace App\Worlds\Gigs;

use RuntimeException;
use App\Models\WorldCandidate;
use Voyager\Contracts\IOPools\WorkerPools\ShouldPool;

/**
 * The archive's rows in a file, kept in the database by a worker: a new dip is added, one that is
 * there already is brought up to date. A few hundred at a time, so the app's own writes never wait
 * long for theirs.
 */
final readonly class KeepCandidates implements ShouldPool
{
    /**
     * @param string $file the archive's answer as JSON, packed (.gz) or not
     * @param bool $once the file was downloaded for this: it is deleted
     */
    public function __construct(public string $file, public bool $once = false) {}

    /** @return int how many rows the file had */
    public function handle(): int
    {
        $sent = (string) file_get_contents($this->file);
        $rows = json_decode(str_ends_with($this->file, '.gz') ? (string) gzdecode($sent) : $sent, true);
        if ($this->once) {
            unlink($this->file);
        }
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new RuntimeException('The archive did not answer with a list of candidates.');
        }

        $measurable = (array) config('worlds.measurable');
        foreach (array_chunk($rows, 300) as $some) {
            WorldCandidate::query()->upsert(array_map(static fn (array $row): array => WorldCandidate::row($row, $measurable), $some), ['toi']);
        }

        return count($rows);
    }
}
