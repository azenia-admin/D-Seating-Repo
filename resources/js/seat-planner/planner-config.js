/**
 * @typedef {{ id: string, name: string, color_hex?: string }} TicketTypeOption
 * @typedef {{
 *   saveUrl?: string,
 *   publishUrl?: string,
 *   initialLayout?: object | null,
 *   ticketTypes?: TicketTypeOption[],
 *   readOnly?: boolean,
 *   eventCapacity?: number | null,
 *   initialSeatCount?: number,
 * }} SeatPlannerConfig
 */

/**
 * @returns {SeatPlannerConfig | null}
 */
export function readSeatPlannerConfig() {
    const el = document.getElementById('seat-planner-config');
    if (!el?.textContent) {
        return null;
    }
    try {
        return JSON.parse(el.textContent.trim());
    } catch (e) {
        // eslint-disable-next-line no-console
        console.error('Seat planner: seat-planner-config JSON is invalid', e);
        return null;
    }
}

export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}
