<?php

namespace App\Theme;

/**
 * Reads one toolkit's system colours. A toolkit's file in config/toolkits names its reader.
 */
interface SystemTheme
{
    /**
     * A system colour by the toolkit's name for it, as #RRGGBB or #RRGGBBAA; null when the
     * toolkit has no colour of that name.
     */
    public function hex(string $name): ?string;
}
