<?php

namespace App\Worlds\Catalog;

use App\Worlds\Star;
use App\Worlds\Observatory;

/**
 * A page's search of NASA's list of candidates: what is looked for, how many there are, and the rows
 * on screen, which are all that is read. For a page's script.
 */
trait ListsCandidates
{
    /** What the search field holds. */
    public string $words = '';

    /** The place in each control: a Settled, a Size, a Year and an Order. */
    public int $settled = 0;

    public int $size = 0;

    public int $year = 0;

    public int $order = 0;

    /** Only dips that can be told by eye. */
    public bool $measurable = true;

    /** The rows on screen, first to last. */
    public int $first = 0;

    public int $last = 11;

    /** Counted up at every new search, so the list begins at its top. */
    public int $searches = 0;

    private ?int $count = null;

    /** @var ?array{int, int, array<int, Star|string>} the rows read, and what they are */
    private ?array $read = null;

    /** Anything about the search changed: its list from the top. */
    public function seek(string $what, string|int|bool $to): void
    {
        $this->{$what} = $to;
        [$this->first, $this->last] = [0, 11];
        $this->searches++;
        $this->stale();
    }

    /** The list scrolled to other rows: those are read now. */
    public function scrolled(int $first, int $last): void
    {
        [$this->first, $this->last] = [$first, $last];
    }

    /** What is listed has changed: it is read again. */
    public function stale(): void
    {
        [$this->count, $this->read] = [null, null];
    }

    public function count(): int
    {
        return $this->count ??= $this->search()->count();
    }

    /** "641 dips", "1 dip". */
    public function countText(): string
    {
        return number_format($this->count()).($this->count() === 1 ? ' dip' : ' dips');
    }

    /** @return array<int, Star|string> the star of each row on screen, by row; its name alone where the list lacks what measuring it needs */
    public function listed(): array
    {
        if (is_null($this->read) || $this->read[0] !== $this->first || $this->read[1] !== $this->last) {
            $stars = [];
            foreach ($this->search()->some($this->first, $this->last - $this->first + 1) as $i => $candidate) {
                $stars[$this->first + $i] = app(Observatory::class)->listed($candidate) ?? "TOI-{$candidate->toi}";
            }
            $this->read = [$this->first, $this->last, $stars];
        }

        return $this->read[2];
    }

    private function search(): Search
    {
        return new Search($this->words, Settled::from($this->settled), Size::from($this->size), Year::from($this->year), Order::from($this->order), $this->measurable);
    }
}
