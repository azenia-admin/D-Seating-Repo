<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VenueObjectRequest;
use App\Models\VenueObject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VenueObjectController extends Controller
{
    public function index(Request $request): View
    {
        $query = VenueObject::query()->latest('created_at');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('label', 'like', '%'.$search.'%')
                    ->orWhere('section_label', 'like', '%'.$search.'%');
            });
        }

        $objectType = $request->query('object_type');
        if (in_array($objectType, ['row', 'table', 'shape'], true)) {
            $query->where('object_type', $objectType);
        }

        $layoutId = trim((string) $request->query('venue_layout_id', ''));
        if ($layoutId !== '') {
            $query->where('venue_layout_id', $layoutId);
        }

        $venueObjects = $query->paginate(15)->withQueryString();

        return view('admin.venue-objects.index', compact('venueObjects', 'search', 'objectType', 'layoutId'));
    }

    public function create(): View
    {
        $venueObject = new VenueObject([
            'x_pos' => 0,
            'y_pos' => 0,
            'rotation' => 0,
        ]);

        return view('admin.venue-objects.create', compact('venueObject'));
    }

    public function store(VenueObjectRequest $request): RedirectResponse
    {
        VenueObject::create(
            method_exists($request, 'validatedForPersistence') ? $request->validatedForPersistence() : $request->validated()
        );

        return redirect()
            ->route('admin.venue-objects.index')
            ->with('toast_success', __('Venue object created.'));
    }

    public function edit(VenueObject $venueObject): View
    {
        return view('admin.venue-objects.edit', compact('venueObject'));
    }

    public function update(VenueObjectRequest $request, VenueObject $venueObject): RedirectResponse
    {
        $venueObject->update(
            method_exists($request, 'validatedForPersistence') ? $request->validatedForPersistence() : $request->validated()
        );

        return redirect()
            ->route('admin.venue-objects.index')
            ->with('toast_success', __('Venue object updated.'));
    }

    public function destroy(VenueObject $venueObject): RedirectResponse
    {
        $venueObject->delete();

        return redirect()
            ->route('admin.venue-objects.index')
            ->with('toast_success', __('Venue object deleted.'));
    }
}

