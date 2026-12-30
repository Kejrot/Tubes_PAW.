<?php

namespace App\Http\Controllers;

use App\Models\RiwayatAktivitas;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $items = Supplier::latest()->paginate(12);

        return view('suppliers.index', compact('items'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_supplier' => 'required|string|max:100',
            'alamat' => 'nullable|string',
            'no_telepon' => 'nullable|string|max:25',
            'harga_per_kg' => 'nullable|numeric|min:0',
        ]);

        Supplier::create($data);
        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Menambahkan data Supplier',
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Data berhasil ditambahkan.');
    }

    public function edit(Supplier $item)
    {
        return view('suppliers.edit', compact('item'));
    }

    public function update(Request $request, Supplier $item)
    {
        $data = $request->validate([
            'nama_supplier' => 'required|string|max:100',
            'alamat' => 'nullable|string',
            'no_telepon' => 'nullable|string|max:25',
            'harga_per_kg' => 'nullable|numeric|min:0',
        ]);

        $item->update($data);
        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Mengubah data Supplier',
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(Supplier $item)
    {
        $item->delete();
        RiwayatAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Menghapus data Supplier',
        ]);

        return back()->with('success', 'Data berhasil dihapus.');
    }
}
