<?php

namespace App\Zoom;

use Closure;
use NSEvent;
use NSObject;
use NSEventMask;
use Surface\Toolkits\Presentation;

/**
 * A trackpad pinch in the app's window, on AppKit: one local monitor for magnify events, and at
 * most one listener, the open picture's. Each event gives the listener the scale it asks for
 * (1 + AppKit's magnification); with no listener the event goes on as AppKit's own. Bound by
 * the app's provider only when the toolkit is AppKit.
 */
final class Pinch
{
    private ?NSObject $monitor = null;

    /** @var (Closure(float): void)|null */
    private ?Closure $listener = null;

    /**
     * Give the pinches to $listener, in place of whichever had them; null gives them back to
     * AppKit.
     *
     * @param (Closure(float): void)|null $listener
     */
    public function listen(?Closure $listener): void
    {
        $this->listener = $listener;

        $this->monitor ??= NSEvent::addLocalMonitorForEventsMatchingMaskHandler(NSEventMask::MAGNIFY, function (NSEvent $event): ?NSEvent {
            if (is_null($this->listener) || $event->windowNumber() !== Presentation::driver()->window()?->native()?->windowNumber()) {
                return $event;
            }
            ($this->listener)(1.0 + $event->magnification());

            return null;
        });
    }
}
