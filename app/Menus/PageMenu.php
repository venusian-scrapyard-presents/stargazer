<?php

namespace App\Menus;

use Closure;

/**
 * The page on show's own menu items. A page that adds items to the menu bar says here what runs
 * when one is chosen; the next page to do so takes its place. Items a page added leave the menu
 * bar with the page, so nothing of a page that has gone can be chosen.
 */
final class PageMenu
{
    /** @var ?Closure(string): void run with a chosen item's id */
    private ?Closure $chosen = null;

    /**
     * @param Closure(string): void $chosen
     */
    public function claim(Closure $chosen): void
    {
        $this->chosen = $chosen;
    }

    /** A menu item was chosen: the page on show hears its id. */
    public function choose(string $id): void
    {
        if (! is_null($this->chosen)) {
            ($this->chosen)($id);
        }
    }
}
