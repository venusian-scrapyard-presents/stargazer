<?php

namespace App\Worlds\Catalog;

use App\Models\WorldCandidate;
use Voyager\Database\Instrument\Builder;

/** What somebody is looking for in the catalog. */
final readonly class Search
{
    /**
     * @param string $words a candidate's number or its star's, or the beginning of one: "TOI 7561", "4601.01"
     * @param bool $measurable only dips that can be told by eye
     */
    public function __construct(
        public string $words = '',
        public Settled $settled = Settled::ALL,
        public Size $size = Size::ANY,
        public Year $year = Year::ANY,
        public Order $order = Order::UPDATED,
        public bool $measurable = true,
    ) {}

    public function count(): int
    {
        return $this->found()->count();
    }

    /** @return list<WorldCandidate> */
    public function some(int $from, int $most): array
    {
        [$column, $way] = $this->order->by();

        // A row without what it is ordered by comes last, whichever way the order goes.
        return $this->found()->orderByRaw("{$column} is null")->orderBy($column, $way)->orderBy('toi')->skip($from)->take($most)->get()->all();
    }

    private function found(): Builder
    {
        $query = WorldCandidate::query();
        $number = preg_replace('/[^0-9.]/', '', $this->words);

        if (trim($this->words) !== '') {
            // Words with no number in them name nothing on a list of numbers.
            $number === '' ? $query->whereRaw('0 = 1') : $query->where(static fn (Builder $either) => $either->where('toi', 'like', "{$number}%")->orWhere('tic', 'like', "{$number}%"));
        }
        if ($this->measurable) {
            $query->where('measurable', true);
        }
        match ($this->settled) {
            Settled::ALL => null,
            Settled::SOLVED => $query->whereNotNull('outcome'),
            Settled::UNSOLVED => $query->whereNull('outcome'),
        };
        foreach (['size' => $this->size->between(), 'hours' => $this->year->between()] as $column => $between) {
            if (! is_null($between)) {
                $query->where($column, '>=', $between[0]);
                is_finite($between[1]) && $query->where($column, '<', $between[1]);
            }
        }

        return $query;
    }
}
