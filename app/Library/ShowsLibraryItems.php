<?php

namespace App\Library;

use Closure;
use App\Zoom\Pinch;
use App\Toast\Toaster;
use App\Drawers\DrawerStack;
use Surface\Contracts\Toolkits\Dialogs\SaveRequest;
use Surface\Contracts\Toolkits\Mail\Windows\SaveAnswered;
use ProjectSaturnStudios\Stargazer\ImageLibrary\Enums\ImageMediaType;
use ProjectSaturnStudios\Stargazer\ImageLibrary\DataObjects\ImageMetadata;

/**
 * A page of NASA library items, each opening a drawer over the one before: its picture, video or
 * recording, zoom, the favorite, saved and notes marks, details, the original's download, and a
 * tag's search. For a page's script; the page makes $library, $kept and $drawers in its
 * constructor, keeps $run (the list in hand) and the rows on screen ($first, $last), and says
 * what happens when NASA does not answer (whenAnswered()). The page lays its cards out with
 * App\Lists\LaysOutCards, which says which row a card is in.
 */
trait ShowsLibraryItems
{
    /** @var list<LibraryItem> the items the page shows, in order */
    public array $items = [];

    /** @var array<string, array{liked: bool, saved: bool, noted: bool}> which items are favorites, saved, and have notes, by NASA id */
    public array $marks = [];

    /** The open items, each holding its item, picture, zoom, marks, notes and details. */
    public DrawerStack $drawers;

    private MediaLibrary $library;

    private Marks $kept;

    /**
     * $then runs, at once when NASA $answered; when it did not, the page may take over first (the
     * search opens the offline page in its place), and $then, which says so in the drawer, does
     * not run.
     *
     * @param Closure(): void $then
     */
    abstract protected function whenAnswered(bool $answered, Closure $then): void;

    /** A card was clicked: its drawer opens over the page. */
    public function open(string $id): void
    {
        $item = $this->item($id);
        if (is_null($item)) {
            return;
        }

        $marks = $this->kept->of([$id])[$id] ?? ['liked' => false, 'saved' => false];
        $key = $this->drawers->open([
            'item' => $item, 'picture' => null, 'media' => null, 'playback' => 'loading', 'zoom' => 100, 'details' => 'closed', 'metadata' => null,
            'liked' => $marks['liked'], 'saved' => $marks['saved'], 'notes' => $this->kept->notes($id),
        ]);
        $this->window()->setTitle($item->title);
        $this->pinchTop();

        // A video's or a recording's address comes in on the event loop, from its asset list; the
        // drawer waits on it.
        if ($item->type === ImageMediaType::VIDEO || $item->type === ImageMediaType::AUDIO) {
            $found = function (?string $href, bool $answered) use ($key): void {
                $this->whenAnswered($answered, function () use ($key, $href, $answered): void {
                    $this->drawers->update($key, ['media' => $href, 'playback' => ! is_null($href) ? 'ready' : ($answered ? 'none' : 'unanswered')]);
                    $this->refresh();
                });
            };
            $item->type === ImageMediaType::VIDEO ? $this->library->video($item, $found) : $this->library->audio($item, $found);

            return;
        }

        if ($item->type !== ImageMediaType::IMAGE) {
            return;
        }

        // The larger picture comes in on the event loop; the card's preview shows meanwhile, and
        // stays when NASA does not answer.
        $this->library->picture($item, function (?string $file, bool $answered) use ($key): void {
            $this->whenAnswered($answered, function () use ($key, $file): void {
                if (! is_null($file)) {
                    $this->drawers->update($key, ['picture' => $file]);
                    $this->refresh();
                }
            });
        });
    }

    /** Back on the drawer on top: it slides out, and is removed once it has. */
    public function close(): void
    {
        $closed = $this->drawers->close();
        if (! is_null($closed)) {
            app('event-loop')->at(DrawerStack::outSeconds(), fn () => $this->drawers->remove($closed) ? $this->refresh() : null);
        }
        $this->window()->setTitle($this->drawers->top()['item']->title ?? (string) config('main.title'));
        $this->pinchTop();
    }

    /** The drawer on top's picture zoomed, in percent. */
    public function zoomTo(int $zoom): void
    {
        $top = $this->drawers->top();
        if (! is_null($top)) {
            $this->drawers->update($top['key'], ['zoom' => max(100, min((int) config('library.zoom.max', 300), $zoom))]);
        }
    }

    public function like(): void
    {
        $top = $this->drawers->top();
        if (! is_null($top)) {
            $this->kept->like($top['item'], ! $top['liked']);
            $this->marked($top['key'], $top['item'], ['liked' => ! $top['liked']]);
        }
    }

    public function save(): void
    {
        $top = $this->drawers->top();
        if (! is_null($top)) {
            $this->kept->save($top['item'], ! $top['saved']);
            $this->marked($top['key'], $top['item'], ['saved' => ! $top['saved']]);
        }
    }

    public function writeNotes(string $notes): void
    {
        $top = $this->drawers->top();
        if (! is_null($top)) {
            $this->kept->writeNotes($top['item'], $notes);
            $this->drawers->update($top['key'], ['notes' => $notes]);
            $this->marks[$top['item']->id] = [...$this->marksOf($top['item']->id), 'noted' => trim($notes) !== ''];
            app(Toaster::class)->show('Notes saved.', 'success');
        }
    }

    /** Details opens, fetched the first time; open, it closes. */
    public function details(): void
    {
        $top = $this->drawers->top();
        if (is_null($top) || $top['details'] === 'loading') {
            return;
        }
        if ($top['details'] !== 'closed') {
            $this->drawers->update($top['key'], ['details' => 'closed']);

            return;
        }
        if (! is_null($top['metadata'])) {
            $this->drawers->update($top['key'], ['details' => 'open']);

            return;
        }

        $key = $top['key'];
        $this->drawers->update($key, ['details' => 'loading']);
        $this->library->details($top['item'],
            function (ImageMetadata $metadata) use ($key): void {
                $this->drawers->update($key, ['details' => 'open', 'metadata' => $metadata]);
                $this->refresh();
            },
            function () use ($key): void {
                $this->whenAnswered(false, function () use ($key): void {
                    $this->drawers->update($key, ['details' => 'failed']);
                    $this->refresh();
                });
            },
        );
    }

    /** The original, downloaded where the user chooses in the toolkit's save panel. */
    public function download(): void
    {
        $top = $this->drawers->top();
        if (is_null($top)) {
            return;
        }

        $item = $top['item'];
        $toasts = app(Toaster::class);
        $this->library->original($item, function (?string $href, bool $answered) use ($item, $toasts): void {
            if (is_null($href)) {
                $this->whenAnswered($answered, static fn () => $toasts->show($answered ? 'NASA keeps no original of this picture.' : 'NASA’s library did not answer.', 'error'));

                return;
            }

            $this->saveFile(new SaveRequest(MediaLibrary::fileName($item, $href), title: 'Download the Original'), function (SaveAnswered $answer) use ($href, $toasts): void {
                if (is_null($answer->path)) {
                    return;
                }
                $toasts->show('Downloading the original…');
                $this->library->download($href, $answer->path, fn (bool $done) => $done
                    ? $toasts->show('Original saved.', 'success')
                    : $toasts->show('The original could not be saved.', 'error'));
            });
        });
    }

    /** A tag was clicked: the search for it. */
    public function searchFor(string $tag): void
    {
        $this->window()->setTitle((string) config('main.title'));
        $this->navigator()->go('/search', ['query' => $tag]);
    }

    /**
     * An item's preview is on disk: its card shows it, now when its row is on screen. An answer
     * for a list the page has since replaced ($run, the page's own) is dropped.
     */
    private function pictured(int $run, LibraryItem $pictured): void
    {
        if ($run !== $this->run) {
            return;
        }
        foreach ($this->items as $i => $item) {
            if ($item->id === $pictured->id) {
                $this->items[$i] = $pictured;
                $row = $this->rowOf($i);
                if ($row >= $this->first && $row <= $this->last) {
                    $this->refresh();
                }

                return;
            }
        }
    }

    /** An item the page shows, by its NASA id. */
    private function item(string $id): ?LibraryItem
    {
        foreach ($this->items as $item) {
            if ($item->id === $id) {
                return $item;
            }
        }

        return null;
    }

    /** @return array{liked: bool, saved: bool, noted: bool} */
    private function marksOf(string $id): array
    {
        return $this->marks[$id] ?? ['liked' => false, 'saved' => false, 'noted' => false];
    }

    /**
     * @param array{liked?: bool, saved?: bool} $change
     */
    private function marked(int $key, LibraryItem $item, array $change): void
    {
        $this->drawers->update($key, $change);
        $this->marks[$item->id] = [...$this->marksOf($item->id), ...$change];
    }

    /**
     * The drawer on top takes the pinch while it shows an image: on toolkits that report one
     * (App\Zoom\Pinch is bound on AppKit only).
     */
    private function pinchTop(): void
    {
        if (! app()->has(Pinch::class)) {
            return;
        }
        $top = $this->drawers->top();
        app(Pinch::class)->listen(is_null($top) || $top['item']->type !== ImageMediaType::IMAGE ? null : function (float $scale) use ($top): void {
            $now = $this->drawers->top();
            if (! is_null($now) && $now['key'] === $top['key']) {
                $this->zoomTo((int) round($now['zoom'] * $scale));
                $this->refresh();
            }
        });
    }
}
