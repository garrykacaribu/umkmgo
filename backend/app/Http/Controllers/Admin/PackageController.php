<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PackageController extends Controller
{
    public function index()
    {
        return view('admin.packages.index', [
            'packages' => Package::withCount('orders')->orderBy('sort')->orderBy('price')->get(),
            'addons' => Addon::orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.packages.form', ['package' => new Package([
            'est_days' => 7, 'revisions' => 2, 'renewal_price' => 300000, 'domain_ext' => '.com', 'features' => [], 'is_visible' => true,
        ])]);
    }

    public function edit(Package $package)
    {
        return view('admin.packages.form', ['package' => $package->loadCount('orders')]);
    }

    private function validated(Request $request, ?Package $package = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('packages', 'name')->ignore($package?->id)],
            'tagline' => ['required', 'string', 'max:200'],
            'price' => ['required', 'integer', 'min:50000'],
            'est_days' => ['required', 'integer', 'between:1,90'],
            'revisions' => ['required', 'integer', 'between:0,10'],
            'renewal_price' => ['required', 'integer', 'min:0'],
            'domain_ext' => ['required', Rule::in(['.my.id', '.com'])],
            'features' => ['required', 'string'],
        ], [
            'price.min' => 'Harga minimal Rp50.000. Isi angka tanpa titik.',
            'name.unique' => 'Nama paket sudah dipakai. Gunakan nama lain.',
        ], ['name' => 'nama paket', 'tagline' => 'deskripsi', 'price' => 'harga', 'est_days' => 'estimasi', 'revisions' => 'jumlah revisi', 'renewal_price' => 'perpanjangan', 'features' => 'isi paket']);

        $features = collect(preg_split('/\r\n|\r|\n/', $data['features']))->map(fn ($s) => trim($s))->filter()->values()->all();
        if (count($features) < 2) {
            throw ValidationException::withMessages(['features' => 'Tulis minimal 2 poin, satu poin per baris.']);
        }
        $data['features'] = $features;
        $data['is_visible'] = $request->boolean('is_visible');
        $data['is_recommended'] = $request->boolean('is_recommended');
        return $data;
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $slug = Str::slug($data['name']) ?: 'paket';
        while (Package::where('slug', $slug)->exists()) {
            $slug .= '-2';
        }
        DB::transaction(function () use ($data, $slug) {
            if ($data['is_recommended']) {
                Package::query()->update(['is_recommended' => false]);
            }
            Package::create($data + ['slug' => $slug, 'pages_label' => 'Sesuai kebutuhan', 'products_label' => 'Sesuai kebutuhan', 'sort' => 99]);
        });
        return redirect()->route('admin.packages.index')->with('ok', "Paket {$data['name']} disimpan.");
    }

    public function update(Request $request, Package $package)
    {
        $data = $this->validated($request, $package);
        DB::transaction(function () use ($data, $package) {
            if ($data['is_recommended']) {
                Package::where('id', '!=', $package->id)->update(['is_recommended' => false]);
            }
            $package->update($data);
        });
        return redirect()->route('admin.packages.index')->with('ok', "Paket {$package->name} disimpan. Perubahan langsung tampil di halaman Paket & Harga.");
    }

    public function toggle(Package $package)
    {
        $package->update(['is_visible' => ! $package->is_visible]);
        return back()->with('info', "Paket {$package->name} ".($package->is_visible ? 'tampil di' : 'disembunyikan dari').' situs.');
    }

    public function destroy(Package $package)
    {
        if ($package->orders()->exists()) {
            return back()->withErrors(['package' => "Paket {$package->name} dipakai di pesanan. Sembunyikan saja agar tidak bisa dipesan lagi."]);
        }
        $package->delete();
        return redirect()->route('admin.packages.index')->with('info', "Paket {$package->name} dihapus.");
    }

    public function editAddon(Addon $addon)
    {
        return view('admin.packages.addon', compact('addon'));
    }

    public function updateAddon(Request $request, Addon $addon)
    {
        $data = $request->validate([
            'price' => ['required', 'integer', 'min:10000'],
            'description' => ['required', 'string', 'min:10', 'max:500'],
        ], ['price.min' => 'Harga minimal Rp10.000, isi angka tanpa titik.'], ['description' => 'deskripsi', 'price' => 'harga']);
        $addon->update($data);
        return redirect()->route('admin.packages.index')->with('ok', "{$addon->name} disimpan.");
    }
}
