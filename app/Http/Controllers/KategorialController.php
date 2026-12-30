<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Kategorial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategorialController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $query = Kategorial::query()->orderBy('name');

        if (in_array($status, [Kategorial::STATUS_ACTIVE, Kategorial::STATUS_INACTIVE], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return view('kategorials.index', [
            'kategorials' => $query->get(),
            'currentStatus' => $status,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('kategorials.form', [
            'kategorial' => new Kategorial(['status' => Kategorial::STATUS_ACTIVE]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateKategorial($request);

        Kategorial::query()->create($validated);

        return redirect()
            ->route('kategorials.index')
            ->with('status', "Kategorial \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function edit(Kategorial $kategorial): View
    {
        return view('kategorials.form', [
            'kategorial' => $kategorial,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Kategorial $kategorial): RedirectResponse
    {
        $validated = $this->validateKategorial($request, $kategorial);

        $kategorial->update($validated);

        return redirect()
            ->route('kategorials.index')
            ->with('status', "Data kategorial \"{$kategorial->name}\" berhasil diperbarui.");
    }

    public function destroy(Kategorial $kategorial): RedirectResponse
    {
        if (Booking::query()->where('kategori', $kategorial->code)->exists()) {
            return back()->withErrors([
                'kategorial' => "Kategorial \"{$kategorial->name}\" tidak dapat dihapus karena sudah digunakan pada pemesanan. Ubah statusnya menjadi Nonaktif jika sudah tidak digunakan.",
            ]);
        }

        $name = $kategorial->name;
        $kategorial->delete();

        return redirect()
            ->route('kategorials.index')
            ->with('status', "Kategorial \"{$name}\" berhasil dihapus.");
    }

    private function validateKategorial(Request $request, ?Kategorial $kategorial = null): array
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('kategorials', 'code')->ignore($kategorial?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in([Kategorial::STATUS_ACTIVE, Kategorial::STATUS_INACTIVE])],
        ], [
            'code.required' => 'Kode kategorial wajib diisi.',
            'code.unique' => 'Kode kategorial sudah digunakan.',
            'name.required' => 'Nama kategorial wajib diisi.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['name'] = trim($validated['name']);

        return $validated;
    }
}
