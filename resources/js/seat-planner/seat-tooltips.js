import { store } from './store.js';

export function attachSeatTooltips(group) {
    group.find('.seat').forEach((seat) => {
        seat.off('mouseenter.seat mouseleave.seat mousemove.seat');
        seat.on('mouseenter.seat', () => {
            if (store.activeTool) {
                return;
            }
            const tip = document.getElementById('seat-tooltip');
            if (!tip) {
                return;
            }
            let rowGroup = seat.getParent();
            if (rowGroup?.name?.() === 'seat-unit') {
                rowGroup = rowGroup.getParent();
            }
            const seats = rowGroup?.find?.('.seat') ?? [];
            const seatIndex = seats.indexOf(seat);
            tip.textContent = `Seat ${seatIndex + 1}`;
            tip.classList.remove('d-none');
        });
        seat.on('mouseleave.seat', () => {
            document.getElementById('seat-tooltip')?.classList.add('d-none');
        });
        seat.on('mousemove.seat', (e) => {
            const tip = document.getElementById('seat-tooltip');
            if (!tip) {
                return;
            }
            tip.style.left = `${e.evt.clientX + 12}px`;
            tip.style.top = `${e.evt.clientY + 12}px`;
        });
    });
}
