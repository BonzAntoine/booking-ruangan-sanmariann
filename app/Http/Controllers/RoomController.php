<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $query = Room::query()->orderBy('name');

        if (in_array($status, [Room::STATUS_ACTIVE, Room::STATUS_MAINTENANCE, Room::STATUS_INACTIVE], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        return view('rooms.index', [
            'rooms' => $query->get(),
            'currentStatus' => $status,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('rooms.form', [
            'room' => new Room(['status' => Room::STATUS_ACTIVE]),
            'defaultFacilities' => Room::DEFAULT_FACILITIES,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRoom($request);

        Room::query()->create($validated);

        return redirect()
            ->route('rooms.index')
            ->with('status', "Ruangan \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function edit(Room $room): View
    {
        return view('rooms.form', [
            'room' => $room,
            'defaultFacilities' => Room::DEFAULT_FACILITIES,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $validated = $this->validateRoom($request, $room);

        $room->update($validated);

        return redirect()
            ->route('rooms.index')
            ->with('status', "Data ruangan \"{$room->name}\" berhasil diperbarui.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->bookings()->exists()) {
            return back()->withErrors([
                'room' => "Ruangan \"{$room->name}\" tidak dapat dihapus karena sudah memiliki riwayat pemesanan. Ubah statusnya menjadi Nonaktif jika sudah tidak digunakan.",
            ]);
        }

        $name = $room->name;
        $room->delete();

        return redirect()
            ->route('rooms.index')
            ->with('status', "Ruangan \"{$name}\" berhasil dihapus.");
    }

    private function validateRoom(Request $request, ?Room $room = null): array
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('rooms', 'code')->ignore($room?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in([Room::STATUS_ACTIVE, Room::STATUS_MAINTENANCE, Room::STATUS_INACTIVE])],
        ], [
            'code.required' => 'Kode ruangan wajib diisi.',
            'code.unique' => 'Kode ruangan sudah digunakan.',
            'name.required' => 'Nama ruangan wajib diisi.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['name'] = trim($validated['name']);
        $validated['facilities'] = array_values($validated['facilities'] ?? []);

        return $validated;
    }
}
