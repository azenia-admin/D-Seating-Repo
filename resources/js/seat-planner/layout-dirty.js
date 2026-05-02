/** Notifies listeners when the canvas history changes (after initial load). */

let notificationsEnabled = false;

export function enableSeatPlannerLayoutDirtyNotifications() {
    notificationsEnabled = true;
}

export function notifySeatPlannerLayoutDirty() {
    if (!notificationsEnabled || typeof document === 'undefined') {
        return;
    }
    document.dispatchEvent(new CustomEvent('seat-planner-layout-changed'));
}
