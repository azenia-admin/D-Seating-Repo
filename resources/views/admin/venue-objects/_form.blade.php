@php
    $isEdit = $venueObject->exists;
    $objType = old('object_type', $venueObject->object_type);

    $inputBase =
        'block h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-800 focus:ring-2 focus:ring-sky-800/15';
    $selectBase = $inputBase;
    $err = 'border-red-500 focus:border-red-500 focus:ring-red-200';
@endphp

<div class="space-y-10">
    <div class="space-y-6">
        <div class="space-y-2">
            <h3 class="text-base font-semibold tracking-tight text-slate-900">{{ __('Basic Info') }}</h3>
            <p class="text-sm leading-relaxed text-slate-600">{{ __('Choose layout/category and define type and labels.') }}</p>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div class="space-y-2">
                <label for="venue_layout_id" class="block text-sm font-medium text-slate-700">{{ __('Venue layout ID') }}</label>
                <input
                    id="venue_layout_id"
                    name="venue_layout_id"
                    type="text"
                    value="{{ old('venue_layout_id', $venueObject->venue_layout_id) }}"
                    placeholder="{{ __('Venue layout UUID') }}"
                    class="{{ $inputBase }} @error('venue_layout_id') {{ $err }} @enderror"
                    required
                />
                @error('venue_layout_id') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-2">
                <label for="ticket_type_id" class="block text-sm font-medium text-slate-700">{{ __('Ticket type ID') }}</label>
                <input
                    id="ticket_type_id"
                    name="ticket_type_id"
                    type="text"
                    value="{{ old('ticket_type_id', $venueObject->ticket_type_id) }}"
                    placeholder="{{ __('Ticket type UUID (optional)') }}"
                    class="{{ $inputBase }} @error('ticket_type_id') {{ $err }} @enderror"
                />
                @error('ticket_type_id') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-2">
                <label for="object_type" class="block text-sm font-medium text-slate-700">{{ __('Object type') }}</label>
                <select
                    id="object_type"
                    name="object_type"
                    class="{{ $selectBase }} @error('object_type') {{ $err }} @enderror"
                    required
                >
                    <option value="" disabled @selected(empty($objType))>{{ __('Select type') }}</option>
                    <option value="row" @selected($objType === 'row')>{{ __('Row') }}</option>
                    <option value="table" @selected($objType === 'table')>{{ __('Table') }}</option>
                    <option value="shape" @selected($objType === 'shape')>{{ __('Shape') }}</option>
                </select>
                @error('object_type') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-2">
                <label for="label" class="block text-sm font-medium text-slate-700">{{ __('Label') }}</label>
                <input
                    id="label"
                    name="label"
                    type="text"
                    value="{{ old('label', $venueObject->label) }}"
                    placeholder="{{ __('Optional label...') }}"
                    class="{{ $inputBase }} @error('label') {{ $err }} @enderror"
                />
                @error('label') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2 space-y-2">
                <label for="section_label" class="block text-sm font-medium text-slate-700">{{ __('Section label') }}</label>
                <input
                    id="section_label"
                    name="section_label"
                    type="text"
                    value="{{ old('section_label', $venueObject->section_label) }}"
                    placeholder="{{ __('Optional section...') }}"
                    class="{{ $inputBase }} @error('section_label') {{ $err }} @enderror"
                />
                @error('section_label') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="space-y-6 border-t border-slate-200 pt-10">
        <div class="space-y-2">
            <h3 class="text-base font-semibold tracking-tight text-slate-900">{{ __('Position & Transform') }}</h3>
            <p class="text-sm leading-relaxed text-slate-600">{{ __('Set coordinates and rotation for placement.') }}</p>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            <div class="space-y-2">
                <label for="x_pos" class="block text-sm font-medium text-slate-700">{{ __('X position') }}</label>
                <input
                    id="x_pos"
                    name="x_pos"
                    type="number"
                    step="0.0001"
                    value="{{ old('x_pos', $venueObject->x_pos ?? 0) }}"
                    class="{{ $inputBase }} @error('x_pos') {{ $err }} @enderror"
                    required
                />
                @error('x_pos') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-2">
                <label for="y_pos" class="block text-sm font-medium text-slate-700">{{ __('Y position') }}</label>
                <input
                    id="y_pos"
                    name="y_pos"
                    type="number"
                    step="0.0001"
                    value="{{ old('y_pos', $venueObject->y_pos ?? 0) }}"
                    class="{{ $inputBase }} @error('y_pos') {{ $err }} @enderror"
                    required
                />
                @error('y_pos') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-2">
                <label for="rotation" class="block text-sm font-medium text-slate-700">{{ __('Rotation') }}</label>
                <input
                    id="rotation"
                    name="rotation"
                    type="number"
                    step="0.01"
                    value="{{ old('rotation', $venueObject->rotation ?? 0) }}"
                    class="{{ $inputBase }} @error('rotation') {{ $err }} @enderror"
                    required
                />
                @error('rotation') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="border-t border-slate-200 pt-10">
        <details class="group">
            <summary class="flex cursor-pointer list-none items-center justify-between rounded-md border border-slate-200 bg-slate-50/80 px-4 py-3 transition-colors hover:bg-slate-100/80">
                <div class="min-w-0 space-y-0.5">
                    <div class="text-sm font-semibold text-slate-900">{{ __('Row Settings') }}</div>
                    <div class="text-xs leading-relaxed text-slate-600">{{ __('Optional section. Applicable when object type is row.') }}</div>
                </div>
                <svg class="h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200 group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.06 1.06l-4.24 4.24a.75.75 0 01-1.06 0L5.21 8.29a.75.75 0 01.02-1.08z" clip-rule="evenodd" />
                </svg>
            </summary>

            <div class="mt-5 space-y-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="space-y-2">
                        <label for="row_seat_count" class="block text-sm font-medium text-slate-700">{{ __('Row seat count') }}</label>
                        <input id="row_seat_count" name="row_seat_count" type="number" min="0" max="65535" value="{{ old('row_seat_count', $venueObject->row_seat_count) }}" class="{{ $inputBase }} @error('row_seat_count') {{ $err }} @enderror" />
                        @error('row_seat_count') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="row_curve" class="block text-sm font-medium text-slate-700">{{ __('Row curve') }}</label>
                        <input id="row_curve" name="row_curve" type="number" step="0.01" value="{{ old('row_curve', $venueObject->row_curve) }}" class="{{ $inputBase }} @error('row_curve') {{ $err }} @enderror" />
                        @error('row_curve') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="row_spacing" class="block text-sm font-medium text-slate-700">{{ __('Row spacing') }}</label>
                        <input id="row_spacing" name="row_spacing" type="number" step="0.01" value="{{ old('row_spacing', $venueObject->row_spacing) }}" class="{{ $inputBase }} @error('row_spacing') {{ $err }} @enderror" />
                        @error('row_spacing') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 bg-slate-50/80 p-4">
                <input type="hidden" name="row_label_enabled" value="0" />
                <input type="checkbox" name="row_label_enabled" value="1" @checked(old('row_label_enabled', $venueObject->row_label_enabled)) class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20" />
                <span class="min-w-0 space-y-0.5">
                    <span class="block text-sm font-medium text-slate-900">{{ __('Row label enabled') }}</span>
                    <span class="block text-xs leading-relaxed text-slate-600">{{ __('Show labels for rows.') }}</span>
                </span>
            </label>
            <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 bg-slate-50/80 p-4">
                <input type="hidden" name="seat_label_enabled" value="0" />
                <input type="checkbox" name="seat_label_enabled" value="1" @checked(old('seat_label_enabled', $venueObject->seat_label_enabled)) class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20" />
                <span class="min-w-0 space-y-0.5">
                    <span class="block text-sm font-medium text-slate-900">{{ __('Seat label enabled') }}</span>
                    <span class="block text-xs leading-relaxed text-slate-600">{{ __('Show labels for seats.') }}</span>
                </span>
            </label>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="space-y-2">
                        <label for="row_label_format" class="block text-sm font-medium text-slate-700">{{ __('Row label format') }}</label>
                        <input id="row_label_format" name="row_label_format" type="text" value="{{ old('row_label_format', $venueObject->row_label_format) }}" class="{{ $inputBase }} @error('row_label_format') {{ $err }} @enderror" />
                        @error('row_label_format') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="row_label_start" class="block text-sm font-medium text-slate-700">{{ __('Row label start') }}</label>
                        <input id="row_label_start" name="row_label_start" type="number" value="{{ old('row_label_start', $venueObject->row_label_start) }}" class="{{ $inputBase }} @error('row_label_start') {{ $err }} @enderror" />
                        @error('row_label_start') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="row_label_direction" class="block text-sm font-medium text-slate-700">{{ __('Row label direction') }}</label>
                        <input id="row_label_direction" name="row_label_direction" type="text" value="{{ old('row_label_direction', $venueObject->row_label_direction) }}" class="{{ $inputBase }} @error('row_label_direction') {{ $err }} @enderror" />
                        @error('row_label_direction') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="seat_label_format" class="block text-sm font-medium text-slate-700">{{ __('Seat label format') }}</label>
                        <input id="seat_label_format" name="seat_label_format" type="text" value="{{ old('seat_label_format', $venueObject->seat_label_format) }}" class="{{ $inputBase }} @error('seat_label_format') {{ $err }} @enderror" />
                        @error('seat_label_format') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="seat_label_start" class="block text-sm font-medium text-slate-700">{{ __('Seat label start') }}</label>
                        <input id="seat_label_start" name="seat_label_start" type="number" value="{{ old('seat_label_start', $venueObject->seat_label_start) }}" class="{{ $inputBase }} @error('seat_label_start') {{ $err }} @enderror" />
                        @error('seat_label_start') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="seat_label_direction" class="block text-sm font-medium text-slate-700">{{ __('Seat label direction') }}</label>
                        <input id="seat_label_direction" name="seat_label_direction" type="text" value="{{ old('seat_label_direction', $venueObject->seat_label_direction) }}" class="{{ $inputBase }} @error('seat_label_direction') {{ $err }} @enderror" />
                        @error('seat_label_direction') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </details>
    </div>

    <div class="border-t border-slate-200 pt-10">
        <details class="group">
            <summary class="flex cursor-pointer list-none items-center justify-between rounded-md border border-slate-200 bg-slate-50/80 px-4 py-3 transition-colors hover:bg-slate-100/80">
                <div class="min-w-0 space-y-0.5">
                    <div class="text-sm font-semibold text-slate-900">{{ __('Table Settings') }}</div>
                    <div class="text-xs leading-relaxed text-slate-600">{{ __('Optional section. Applicable when object type is table.') }}</div>
                </div>
                <svg class="h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200 group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.06 1.06l-4.24 4.24a.75.75 0 01-1.06 0L5.21 8.29a.75.75 0 01.02-1.08z" clip-rule="evenodd" />
                </svg>
            </summary>

            <div class="mt-5 space-y-6">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="space-y-2">
                        <label for="table_shape" class="block text-sm font-medium text-slate-700">{{ __('Table shape') }}</label>
                        <select id="table_shape" name="table_shape" class="{{ $selectBase }} @error('table_shape') {{ $err }} @enderror">
                            @php $ts = old('table_shape', $venueObject->table_shape); @endphp
                            <option value="">{{ __('(none)') }}</option>
                            <option value="round" @selected($ts === 'round')>{{ __('Round') }}</option>
                            <option value="rectangle" @selected($ts === 'rectangle')>{{ __('Rectangle') }}</option>
                        </select>
                        @error('table_shape') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="table_chair_count" class="block text-sm font-medium text-slate-700">{{ __('Chair count') }}</label>
                        <input id="table_chair_count" name="table_chair_count" type="number" min="0" max="65535" value="{{ old('table_chair_count', $venueObject->table_chair_count) }}" class="{{ $inputBase }} @error('table_chair_count') {{ $err }} @enderror" />
                        @error('table_chair_count') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="table_open_spaces" class="block text-sm font-medium text-slate-700">{{ __('Open spaces') }}</label>
                        <input id="table_open_spaces" name="table_open_spaces" type="number" min="0" max="65535" value="{{ old('table_open_spaces', $venueObject->table_open_spaces) }}" class="{{ $inputBase }} @error('table_open_spaces') {{ $err }} @enderror" />
                        @error('table_open_spaces') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="table_width_ft" class="block text-sm font-medium text-slate-700">{{ __('Width (ft)') }}</label>
                        <input id="table_width_ft" name="table_width_ft" type="number" step="0.01" value="{{ old('table_width_ft', $venueObject->table_width_ft) }}" class="{{ $inputBase }} @error('table_width_ft') {{ $err }} @enderror" />
                        @error('table_width_ft') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="table_depth_ft" class="block text-sm font-medium text-slate-700">{{ __('Depth (ft)') }}</label>
                        <input id="table_depth_ft" name="table_depth_ft" type="number" step="0.01" value="{{ old('table_depth_ft', $venueObject->table_depth_ft) }}" class="{{ $inputBase }} @error('table_depth_ft') {{ $err }} @enderror" />
                        @error('table_depth_ft') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="table_diameter_ft" class="block text-sm font-medium text-slate-700">{{ __('Diameter (ft)') }}</label>
                        <input id="table_diameter_ft" name="table_diameter_ft" type="number" step="0.01" value="{{ old('table_diameter_ft', $venueObject->table_diameter_ft) }}" class="{{ $inputBase }} @error('table_diameter_ft') {{ $err }} @enderror" />
                        @error('table_diameter_ft') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 bg-slate-50/80 p-4">
                        <input type="hidden" name="table_auto_radius" value="0" />
                        <input type="checkbox" name="table_auto_radius" value="1" @checked(old('table_auto_radius', $venueObject->table_auto_radius)) class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20" />
                        <span class="min-w-0 space-y-0.5">
                            <span class="block text-sm font-medium text-slate-900">{{ __('Auto radius') }}</span>
                            <span class="block text-xs leading-relaxed text-slate-600">{{ __('Let system calculate radius automatically.') }}</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 bg-slate-50/80 p-4">
                        <input type="hidden" name="table_label_visible" value="0" />
                        <input type="checkbox" name="table_label_visible" value="1" @checked(old('table_label_visible', $venueObject->table_label_visible)) class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-900/20" />
                        <span class="min-w-0 space-y-0.5">
                            <span class="block text-sm font-medium text-slate-900">{{ __('Table label visible') }}</span>
                            <span class="block text-xs leading-relaxed text-slate-600">{{ __('Show label on the table.') }}</span>
                        </span>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="space-y-2">
                        <label for="chair_label_start" class="block text-sm font-medium text-slate-700">{{ __('Chair label start') }}</label>
                        <input id="chair_label_start" name="chair_label_start" type="number" value="{{ old('chair_label_start', $venueObject->chair_label_start) }}" class="{{ $inputBase }} @error('chair_label_start') {{ $err }} @enderror" />
                        @error('chair_label_start') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="chair_label_direction" class="block text-sm font-medium text-slate-700">{{ __('Chair label direction') }}</label>
                        <input id="chair_label_direction" name="chair_label_direction" type="text" value="{{ old('chair_label_direction', $venueObject->chair_label_direction) }}" class="{{ $inputBase }} @error('chair_label_direction') {{ $err }} @enderror" />
                        @error('chair_label_direction') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </details>
    </div>

    <div class="border-t border-slate-200 pt-10">
        <details class="group">
            <summary class="flex cursor-pointer list-none items-center justify-between rounded-md border border-slate-200 bg-slate-50/80 px-4 py-3 transition-colors hover:bg-slate-100/80">
                <div class="min-w-0 space-y-0.5">
                    <div class="text-sm font-semibold text-slate-900">{{ __('Shape Settings') }}</div>
                    <div class="text-xs leading-relaxed text-slate-600">{{ __('Optional section. Applicable when object type is shape.') }}</div>
                </div>
                <svg class="h-4 w-4 shrink-0 text-slate-500 transition-transform duration-200 group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.06 1.06l-4.24 4.24a.75.75 0 01-1.06 0L5.21 8.29a.75.75 0 01.02-1.08z" clip-rule="evenodd" />
                </svg>
            </summary>

            <div class="mt-5">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <div class="space-y-2">
                        <label for="shape_type" class="block text-sm font-medium text-slate-700">{{ __('Shape type') }}</label>
                        <select id="shape_type" name="shape_type" class="{{ $selectBase }} @error('shape_type') {{ $err }} @enderror">
                            @php $st = old('shape_type', $venueObject->shape_type); @endphp
                            <option value="">{{ __('(none)') }}</option>
                            <option value="circle" @selected($st === 'circle')>{{ __('Circle') }}</option>
                            <option value="square" @selected($st === 'square')>{{ __('Square') }}</option>
                            <option value="triangle" @selected($st === 'triangle')>{{ __('Triangle') }}</option>
                        </select>
                        @error('shape_type') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="shape_width" class="block text-sm font-medium text-slate-700">{{ __('Shape width') }}</label>
                        <input id="shape_width" name="shape_width" type="number" step="0.0001" value="{{ old('shape_width', $venueObject->shape_width) }}" class="{{ $inputBase }} @error('shape_width') {{ $err }} @enderror" />
                        @error('shape_width') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2">
                        <label for="shape_height" class="block text-sm font-medium text-slate-700">{{ __('Shape height') }}</label>
                        <input id="shape_height" name="shape_height" type="number" step="0.0001" value="{{ old('shape_height', $venueObject->shape_height) }}" class="{{ $inputBase }} @error('shape_height') {{ $err }} @enderror" />
                        @error('shape_height') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div class="space-y-2 md:col-span-3 lg:col-span-1">
                        <label for="shape_color" class="block text-sm font-medium text-slate-700">{{ __('Shape color') }}</label>
                        <input id="shape_color" name="shape_color" type="text" value="{{ old('shape_color', $venueObject->shape_color) }}" placeholder="#RRGGBB" class="{{ $inputBase }} @error('shape_color') {{ $err }} @enderror" />
                        @error('shape_color') <p class="text-sm text-red-600" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </details>
    </div>
</div>

<div class="mt-10 flex flex-col-reverse gap-3 border-t border-slate-200 pt-8 sm:flex-row sm:justify-end">
    <a
        href="{{ route('admin.venue-objects.index') }}"
        class="inline-flex h-10 items-center justify-center rounded-md border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 shadow-sm transition-colors hover:bg-slate-50 sm:min-w-[7.5rem]"
    >
        {{ __('Cancel') }}
    </a>
    <button
        type="submit"
        class="inline-flex h-10 items-center justify-center rounded-md bg-slate-900 px-5 text-sm font-medium text-white shadow-sm transition-colors hover:bg-slate-800 sm:min-w-[10rem]"
    >
        {{ $isEdit ? __('Update venue object') : __('Create venue object') }}
    </button>
</div>

