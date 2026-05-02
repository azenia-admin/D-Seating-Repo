/**
 * Curved-row seat position calculations.
 * Direct port of arcGeometry.ts from SeatingPlanSoftware.
 */

/**
 * @typedef {{ x: number, y: number, angle: number }} SeatPosition
 */

/**
 * Compute local positions for all seats in a row, centred on (0, 0).
 * For straight rows every seat sits on the X-axis.
 * For curved rows seats follow a circular arc; each position also carries
 * the tangent angle (radians) so chairs can be rotated to face the arc centre.
 *
 * @param {{ seat_count?: number|null, seat_spacing?: number|null, curve?: number|null }} row
 * @returns {SeatPosition[]}
 */
export function computeRowSeatPositions(row) {
    const seatCount  = (row.seat_count  != null ? row.seat_count  : 1);
    const spacing    = (row.seat_spacing != null ? row.seat_spacing : 1.67);
    const curve      = (row.curve        != null ? row.curve        : 0);

    if (seatCount <= 0) return [];

    if (curve <= 0) {
        // ── Straight line ─────────────────────────────────────────
        const totalWidth = (seatCount - 1) * spacing;
        const startX = -totalWidth / 2;
        return Array.from({ length: seatCount }, (_, i) => ({
            x: startX + i * spacing,
            y: 0,
            angle: 0,
        }));
    }

    // ── Circular arc ──────────────────────────────────────────────
    const straightLength   = (seatCount - 1) * spacing;
    const normalizedCurve  = curve * 0.1;
    const radius           = straightLength / normalizedCurve;
    const totalAngle       = straightLength / radius;   // radians

    const centerX = 0;
    const centerY = radius;  // arc centre is *below* the row in local space

    if (seatCount === 1) {
        return [{ x: 0, y: 0, angle: 0 }];
    }

    const startAngle = -totalAngle / 2;
    const angleStep  = totalAngle / (seatCount - 1);

    return Array.from({ length: seatCount }, (_, i) => {
        const a = startAngle + i * angleStep;
        return {
            x: centerX + radius * Math.sin(a),
            y: centerY - radius * Math.cos(a),
            angle: a,
        };
    });
}
