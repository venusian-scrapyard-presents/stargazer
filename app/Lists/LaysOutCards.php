<?php

namespace App\Lists;

/**
 * A page's list of picture cards, laid out in rows of as many cards as the list's width holds:
 * three at the app's usual size, then two, then one as the window narrows (config/interface.php).
 * Every card in a row is the same width, and its picture's height follows that width, so a row is
 * the same shape at every size. For a page's script; the page keeps the rows on screen ($first,
 * $last) and says how many cards it has (cardCount()).
 */
trait LaysOutCards
{
    /** Cards in a row. */
    public int $columns = 3;

    /** The list's width in points; 0 until it has been laid out. */
    public int $listWidth = 0;

    /** How many cards the page has to show. */
    abstract protected function cardCount(): int;

    /**
     * The list was laid out at a width, or scrolled: the cards a row holds follow the width. When
     * that changes, the rows on screen are counted again from the card that was at the top.
     */
    public function fitted(int $width, int $height): void
    {
        if ($width === $this->listWidth || $width <= 0) {
            return;
        }
        $this->listWidth = $width;

        $columns = $this->columnsFor($width);
        if ($columns !== $this->columns) {
            $top = $this->first * $this->columns;
            $this->columns = $columns;
            $this->first = intdiv($top, $columns);
            $this->last = $this->first + $this->firstRows() - 1;
        }
    }

    /** Rows of cards there are. */
    public function rows(): int
    {
        return intdiv($this->cardCount() + $this->columns - 1, $this->columns);
    }

    /** The row a card is in, by the card's place in the list. */
    public function rowOf(int $card): int
    {
        return intdiv($card, $this->columns);
    }

    /**
     * The empty places at the end of a row that is not full, so its cards keep their width.
     *
     * @return list<int>
     */
    public function blanks(int $cards): array
    {
        return $cards >= $this->columns ? [] : range($cards, $this->columns - 1);
    }

    /** A card picture's height in points: the card's width at the shape config gives it. */
    public function pictureHeight(): int
    {
        $width = $this->listWidth > 0 ? $this->listWidth : (int) config('interface.lists.usual_width', 756);
        $gap = (int) config('interface.lists.gap', 24);
        $card = ($width - $gap * ($this->columns - 1)) / $this->columns;

        return (int) max(
            (int) config('interface.lists.picture.least_height', 120),
            min((int) config('interface.lists.picture.most_height', 320), round($card * (float) config('interface.lists.picture.shape', 0.62))),
        );
    }

    /** A row's height in points: the picture, the gap under it, and the card's two lines of text. */
    public function rowHeight(): int
    {
        return $this->pictureHeight() + (int) config('interface.lists.caption_height', 76);
    }

    /** Rows built before the list first reports where it is scrolled. */
    protected function firstRows(): int
    {
        return (int) config('interface.lists.first_rows', 8);
    }

    /** As many cards as fit side by side at their least width, between one and the most a row holds. */
    private function columnsFor(int $width): int
    {
        $gap = (int) config('interface.lists.gap', 24);
        $least = (int) config('interface.lists.least_card_width', 220);

        return max(1, min((int) config('interface.lists.most_columns', 3), intdiv($width + $gap, $least + $gap)));
    }
}
