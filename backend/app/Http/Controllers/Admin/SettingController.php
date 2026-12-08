<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['s' => Setting::all_values()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email'],
            'wa' => ['required', 'string', 'max:30'],
            'hours' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:200'],
            'bank' => ['required', 'string', 'max:60'],
            'acc_no' => ['required', 'string', 'max:40'],
            'acc_name' => ['required', 'string', 'max:80'],
        ], [], ['name' => 'nama bisnis', 'wa' => 'WhatsApp', 'hours' => 'jam layanan', 'address' => 'alamat', 'bank' => 'nama bank', 'acc_no' => 'nomor rekening', 'acc_name' => 'atas nama']);
        $data['qris'] = $request->boolean('qris') ? '1' : '0';
        Setting::put($data);
        return back()->with('ok', 'Pengaturan disimpan. Footer dan halaman pembayaran ikut berubah.');
    }
}
