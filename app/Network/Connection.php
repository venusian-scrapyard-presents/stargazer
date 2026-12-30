<?php

namespace App\Network;

use Throwable;

/**
 * The one place that answers "is there a connection": the address in config/network.php
 * answers a HEAD request in time. A yes stands for network.check.remember seconds.
 */
final class Connection
{
    /** When the standing yes was given (microtime); null when none stands. */
    private ?float $confirmed = null;

    /**
     * There is a connection: the standing yes, or the address asked now.
     */
    public function available(): bool
    {
        $remember = (float) config('network.check.remember');
        if (! is_null($this->confirmed) && microtime(true) - $this->confirmed < $remember) {
            return true;
        }

        return $this->check();
    }

    /**
     * Ask the address now, whatever answer stands.
     */
    public function check(): bool
    {
        try {
            app('http')->timeout((int) config('network.check.timeout'))->head((string) config('network.check.url'));
        } catch (Throwable) {
            $this->confirmed = null;

            return false;
        }

        $this->confirmed = microtime(true);

        return true;
    }

    /**
     * A request failed after the yes: the next ask goes to the address.
     */
    public function forget(): void
    {
        $this->confirmed = null;
    }
}
