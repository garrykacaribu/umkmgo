<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = User::where('role', 'customer')
            ->withCount('orders')
            ->withMax('orders', 'created_at')
            ->with(['orders' => fn ($q) => $q->whereNotNull('paid_at')])
            ->orderByDesc('orders_max_created_at')
            ->get();
        return view('admin.customers', compact('customers'));
    }
}
