import { readSeatPlannerConfig } from './planner-config.js';

/**
 * @param {HTMLSelectElement | null | undefined} selectEl
 * @param {string | null | undefined} selectedId
 */
export function fillTicketTypeSelect(selectEl, selectedId) {
    if (!selectEl) {
        return;
    }
    const cfg = readSeatPlannerConfig();
    /** @type {{ id: string, name: string, color_hex?: string }[]} */
    const types = Array.isArray(cfg?.ticketTypes) ? cfg.ticketTypes : [];

    selectEl.replaceChildren();
    const empty = document.createElement('option');
    empty.value = '';
    empty.textContent = 'No ticket type assigned';
    selectEl.appendChild(empty);

    for (const t of types) {
        if (!t?.id) {
            continue;
        }
        const opt = document.createElement('option');
        opt.value = t.id;
        opt.textContent = t.name || 'Unnamed';
        selectEl.appendChild(opt);
    }

    const sel = selectedId && types.some((x) => x.id === selectedId) ? selectedId : '';
    selectEl.value = sel;
}
