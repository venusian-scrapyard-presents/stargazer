<?php

namespace Tests\Support;

/** What the archives answer: a row of NASA's list of candidates, and a file of a star's light. */
final class Archive
{
    /**
     * A clear dip nobody has settled, changed by what $but says.
     *
     * @param array<string, mixed> $but
     * @return array<string, mixed>
     */
    public static function row(array $but = []): array
    {
        return [
            'toi' => '100.01', 'tid' => 5000, 'tfopwg_disp' => 'PC', 'pl_orbper' => 2.0, 'pl_tranmid' => 2459000.5,
            'pl_trandep' => 10000.0, 'pl_trandurh' => 2.5, 'pl_rade' => 12.0, 'st_rad' => 1.0, 'st_raderr1' => 0.05,
            'st_logg' => 4.438, 'st_loggerr1' => 0.08, 'st_teff' => 5800.0, 'st_tmag' => 9.0, 'st_dist' => 100.0,
            'rowupdate' => '2026-05-01 12:00:00', ...$but,
        ];
    }

    /**
     * A FITS file with TESS's columns of time, flux and faults.
     *
     * @param list<array{float, float, int}> $readings
     */
    public static function light(array $readings): string
    {
        $body = implode('', array_map(static fn (array $reading): string => pack('E', $reading[0]).pack('G', $reading[1]).pack('N', $reading[2]), $readings));

        return self::header(['SIMPLE' => 'T', 'BITPIX' => '8', 'NAXIS' => '0'])
            .self::header([
                'XTENSION' => "'BINTABLE'", 'BITPIX' => '8', 'NAXIS' => '2', 'NAXIS1' => '16', 'NAXIS2' => (string) count($readings), 'TFIELDS' => '3',
                'TTYPE1' => "'TIME    '", 'TFORM1' => "'D       '", 'TTYPE2' => "'PDCSAP_FLUX'", 'TFORM2' => "'E       '", 'TTYPE3' => "'QUALITY '", 'TFORM3' => "'J       '",
            ]).$body;
    }

    /** @param array<string, string> $cards */
    private static function header(array $cards): string
    {
        $written = array_map(static fn (string $key, string $value): string => str_pad(str_pad($key, 8).'= '.$value, 80), array_keys($cards), $cards);

        return str_pad(implode('', $written).str_pad('END', 80), (int) ceil((count($cards) + 1) * 80 / 2880) * 2880);
    }
}
