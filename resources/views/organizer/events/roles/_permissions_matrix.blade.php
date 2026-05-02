{{--
  Event role permission picker. Expects:
  - $grouped: from OrganizerPermission::grouped()
  - $permissionSelection: array of selected permission keys (old() or role permissions)

  Parent row = section “module” (no name attribute → not posted). Children = permissions[] only.
--}}
@php
    $selected = $permissionSelection ?? [];
    $totalPerms = 0;
    $initialSelected = 0;
    foreach ($grouped as $perms) {
        $totalPerms += count($perms);
        foreach ($perms as $k => $_) {
            if (in_array($k, $selected, false)) {
                $initialSelected++;
            }
        }
    }
@endphp

<div data-perm-matrix class="perm-matrix flex flex-col gap-5">
    <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-gradient-to-b from-white to-slate-50/90 px-4 py-3 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">
            <span class="font-semibold tabular-nums text-slate-900" data-perm-selected-count>{{ $initialSelected }}</span>
            <span class="text-slate-400" aria-hidden="true">/</span>
            <span class="tabular-nums text-slate-700" data-perm-total-count>{{ $totalPerms }}</span>
            <span class="text-slate-500">{{ __('permissions selected') }}</span>
        </p>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="btn-secondary px-3 py-1.5 text-sm font-medium" data-perm-select-all>
                {{ __('Select all') }}
            </button>
            <button type="button" class="reg-btn reg-btn-ghost px-3 py-1.5 text-sm font-medium" data-perm-clear-all>
                {{ __('Clear all') }}
            </button>
        </div>
    </div>

    @foreach ($grouped as $groupLabel => $permissions)
        @php
            $groupIndex = $loop->index;
            $groupCount = count($permissions);
            $groupSelected = 0;
            foreach ($permissions as $k => $_) {
                if (in_array($k, $selected, false)) {
                    $groupSelected++;
                }
            }
            $isModules = $groupLabel === 'Modules';
        @endphp
        <section
            class="perm-group overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm {{ $isModules ? 'perm-group-modules' : '' }}"
            data-perm-group-root="{{ $groupIndex }}"
            role="group"
            aria-label="{{ $groupLabel }}"
        >
            <div class="flex flex-wrap items-stretch gap-0 border-b border-slate-100 bg-slate-50/95 sm:items-center">
                <label
                    class="perm-group-parent flex min-w-0 flex-1 cursor-pointer items-center gap-3 px-4 py-3.5 text-left transition-colors hover:bg-slate-100/80"
                    for="perm-group-master-{{ $groupIndex }}"
                >
                    <input
                        type="checkbox"
                        id="perm-group-master-{{ $groupIndex }}"
                        class="form-checkbox perm-group-master perm-switch shrink-0"
                        autocomplete="off"
                        aria-controls="perm-children-{{ $groupIndex }}"
                        @checked($groupSelected === $groupCount && $groupCount > 0)
                    />
                    <span class="min-w-0 flex-1 text-sm font-semibold leading-snug text-slate-800">{{ $groupLabel }}</span>
                    <span
                        class="shrink-0 rounded-full bg-slate-200/80 px-2 py-0.5 text-xs font-medium tabular-nums text-slate-700"
                        data-perm-group-count
                    >{{ $groupSelected }}/{{ $groupCount }}</span>
                </label>
                <div class="flex w-full shrink-0 items-center justify-end gap-2 border-t border-slate-100 px-4 py-2 text-xs sm:w-auto sm:border-t-0 sm:px-3 sm:py-0">
                    <button
                        type="button"
                        class="font-semibold text-indigo-600 hover:text-indigo-800"
                        data-perm-group-all
                        data-group="{{ $groupIndex }}"
                    >
                        {{ __('All') }}
                    </button>
                    <span class="text-slate-300" aria-hidden="true">·</span>
                    <button
                        type="button"
                        class="font-medium text-slate-600 hover:text-slate-900"
                        data-perm-group-none
                        data-group="{{ $groupIndex }}"
                    >
                        {{ __('None') }}
                    </button>
                </div>
            </div>

            <div
                id="perm-children-{{ $groupIndex }}"
                class="perm-children grid grid-cols-1 gap-2 p-3 sm:grid-cols-2 sm:gap-3 sm:p-4"
            >
                @foreach ($permissions as $key => $label)
                    <label
                        class="perm-child flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200/90 bg-slate-50/40 px-3 py-2.5 transition-colors hover:border-indigo-200 hover:bg-indigo-50/50"
                    >
                        <input
                            type="checkbox"
                            name="permissions[]"
                            value="{{ $key }}"
                            data-perm-group="{{ $groupIndex }}"
                            class="form-checkbox perm-checkbox perm-switch mt-0.5 shrink-0"
                            autocomplete="off"
                            @checked(in_array($key, $selected, false))
                        />
                        <span class="text-sm leading-snug text-slate-700">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </section>
    @endforeach
</div>

@push('scripts')
<script>
(function () {
    const form = document.getElementById('role-form');
    if (!form || form.dataset.permMatrixBound === '1') {
        return;
    }
    const matrix = form.querySelector('[data-perm-matrix]');
    if (!matrix) {
        return;
    }
    form.dataset.permMatrixBound = '1';

    const allChildCbs = () => [...matrix.querySelectorAll('input.perm-checkbox[name="permissions[]"]')];

    const groupRoot = (idx) => matrix.querySelector(`[data-perm-group-root="${String(idx)}"]`);

    const childCbsForGroup = (idx) => {
        const root = groupRoot(idx);
        if (!root) {
            return [];
        }
        return [...root.querySelectorAll('input.perm-checkbox[name="permissions[]"]')];
    };

    const masterForGroup = (idx) => {
        const root = groupRoot(idx);
        return root?.querySelector('.perm-group-master') ?? null;
    };

    const syncMasterFromChildren = (idx) => {
        const master = masterForGroup(idx);
        const cbs = childCbsForGroup(idx);
        if (!(master instanceof HTMLInputElement) || cbs.length === 0) {
            return;
        }
        const n = cbs.filter((c) => c.checked).length;
        const total = cbs.length;
        master.indeterminate = false;
        if (n === 0) {
            master.checked = false;
        } else if (n === total) {
            master.checked = true;
        } else {
            master.indeterminate = true;
            master.checked = false;
        }
        const root = groupRoot(idx);
        const badge = root?.querySelector('[data-perm-group-count]');
        if (badge) {
            badge.textContent = `${n}/${total}`;
        }
    };

    const updateGlobalCount = () => {
        const cbs = allChildCbs();
        const n = cbs.filter((c) => c.checked).length;
        const sel = matrix.querySelector('[data-perm-selected-count]');
        const tot = matrix.querySelector('[data-perm-total-count]');
        if (sel) {
            sel.textContent = String(n);
        }
        if (tot) {
            tot.textContent = String(cbs.length);
        }
    };

    const syncAllMasters = () => {
        matrix.querySelectorAll('[data-perm-group-root]').forEach((el) => {
            const idx = el.getAttribute('data-perm-group-root');
            if (idx !== null) {
                syncMasterFromChildren(idx);
            }
        });
    };

    const setGroupChildren = (idx, on) => {
        childCbsForGroup(idx).forEach((cb) => {
            cb.checked = on;
        });
        syncMasterFromChildren(idx);
        updateGlobalCount();
    };

    matrix.querySelectorAll('[data-perm-group-root]').forEach((root) => {
        const idx = root.getAttribute('data-perm-group-root');
        if (idx === null) {
            return;
        }
        const master = root.querySelector('.perm-group-master');
        if (!(master instanceof HTMLInputElement)) {
            return;
        }

        master.addEventListener('click', (e) => {
            if (master.indeterminate) {
                e.preventDefault();
                master.indeterminate = false;
                master.checked = true;
                setGroupChildren(idx, true);
            }
        });

        master.addEventListener('change', () => {
            master.indeterminate = false;
            const on = master.checked;
            childCbsForGroup(idx).forEach((cb) => {
                cb.checked = on;
            });
            syncMasterFromChildren(idx);
            updateGlobalCount();
        });
    });

    matrix.querySelector('[data-perm-select-all]')?.addEventListener('click', () => {
        allChildCbs().forEach((cb) => {
            cb.checked = true;
        });
        syncAllMasters();
        updateGlobalCount();
    });

    matrix.querySelector('[data-perm-clear-all]')?.addEventListener('click', () => {
        allChildCbs().forEach((cb) => {
            cb.checked = false;
        });
        syncAllMasters();
        updateGlobalCount();
    });

    matrix.querySelectorAll('[data-perm-group-all]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const g = btn.getAttribute('data-group');
            if (g === null) {
                return;
            }
            setGroupChildren(g, true);
        });
    });

    matrix.querySelectorAll('[data-perm-group-none]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const g = btn.getAttribute('data-group');
            if (g === null) {
                return;
            }
            setGroupChildren(g, false);
        });
    });

    matrix.querySelectorAll('input.perm-checkbox[name="permissions[]"]').forEach((cb) => {
        cb.addEventListener('change', () => {
            const g = cb.getAttribute('data-perm-group');
            if (g !== null) {
                syncMasterFromChildren(g);
            }
            updateGlobalCount();
        });
    });

    syncAllMasters();
    updateGlobalCount();
})();
</script>
@endpush
