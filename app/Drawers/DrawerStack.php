<?php

namespace App\Drawers;

/**
 * Drawers over a page, bottom first, each sliding in over the one before; back closes the top
 * one. A closed drawer stays only while it slides out, so it is seen sliding out: the page
 * calls remove() with its key once the slide is over, and the drawer is gone with everything
 * it showed (a video or a recording stops with its view). Each drawer's entry holds what the
 * page keeps for it, with its key, whether it is open, and when it closed.
 */
final class DrawerStack
{
    /** @var list<array<string, mixed>> */
    private array $entries = [];

    private int $opened = 0;

    /** How long a drawer takes to slide in (config/interface.php). */
    public static function inSeconds(): float
    {
        return (float) config('interface.drawers.in_seconds', 0.75);
    }

    /** How long a drawer takes to slide out (config/interface.php). */
    public static function outSeconds(): float
    {
        return (float) config('interface.drawers.out_seconds', 0.65);
    }

    /**
     * Open a drawer on top holding $data; its key comes back.
     *
     * @param array<string, mixed> $data
     */
    public function open(array $data): int
    {
        $now = microtime(true);
        $out = self::outSeconds();
        $this->entries = array_values(array_filter(
            $this->entries,
            static fn (array $entry): bool => $entry['open'] || $now - $entry['closed_at'] < $out,
        ));

        $key = ++$this->opened;
        $this->entries[] = [...$data, 'key' => $key, 'open' => true, 'closed_at' => null];

        return $key;
    }

    /** Close the open drawer on top; its key comes back, null when none is open. */
    public function close(): ?int
    {
        for ($i = count($this->entries) - 1; $i >= 0; $i--) {
            if ($this->entries[$i]['open']) {
                $this->entries[$i]['open'] = false;
                $this->entries[$i]['closed_at'] = microtime(true);

                return $this->entries[$i]['key'];
            }
        }

        return null;
    }

    /** Drop a closed drawer, its slide out over; whether it was there. */
    public function remove(int $key): bool
    {
        $kept = array_values(array_filter(
            $this->entries,
            static fn (array $entry): bool => $entry['open'] || $entry['key'] !== $key,
        ));
        $dropped = count($kept) !== count($this->entries);
        $this->entries = $kept;

        return $dropped;
    }

    /**
     * The open drawer on top; null when none is.
     *
     * @return array<string, mixed>|null
     */
    public function top(): ?array
    {
        foreach (array_reverse($this->entries) as $entry) {
            if ($entry['open']) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * The drawer with $key, open or sliding out; null once it is gone.
     *
     * @return array<string, mixed>|null
     */
    public function entry(int $key): ?array
    {
        foreach ($this->entries as $entry) {
            if ($entry['key'] === $key) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Change what a drawer holds, while it is there.
     *
     * @param array<string, mixed> $change
     */
    public function update(int $key, array $change): void
    {
        foreach ($this->entries as $i => $entry) {
            if ($entry['key'] === $key) {
                $this->entries[$i] = [...$entry, ...$change];
            }
        }
    }

    /**
     * Every drawer, bottom first, the closed ones still sliding out included.
     *
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        return $this->entries;
    }
}
