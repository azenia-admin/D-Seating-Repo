<?php

namespace App\Support;

/**
 * Stable accent colour for map seats when no custom fill is set on the layout.
 */
final class SeatMapPalette
{
    /** @var list<string> */
    private const PALETTE = [
        '#2563eb', '#7c3aed', '#db2777', '#dc2626', '#ea580c',
        '#ca8a04', '#16a34a', '#0d9488', '#0891b2', '#4f46e5',
        '#9333ea', '#c026d3',
    ];

    public static function hexForTicketTypeId(string $id): string
    {
        if ($id === '') {
            return '#3B82F6';
        }

        $idx = abs(crc32($id)) % count(self::PALETTE);

        return self::PALETTE[$idx];
    }
}
