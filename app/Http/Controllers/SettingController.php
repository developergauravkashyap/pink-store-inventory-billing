<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $users = User::orderBy('role')->orderBy('name')->get();
        return view('settings.index', compact('settings', 'users'));
    }

    public function update(Request $request)
    {
        $allowedKeys = [
            'store_name' => 'store',
            'store_tagline' => 'store',
            'store_address' => 'store',
            'store_phone' => 'store',
            'store_email' => 'store',
            'store_gst' => 'store',
            'currency_symbol' => 'billing',
            'invoice_prefix' => 'billing',
            'default_tax_rate' => 'billing',
            'receipt_footer' => 'billing',
            'thermal_width' => 'printing',
            'barcode_label_width' => 'printing',
            'barcode_label_height' => 'printing',
        ];

        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:120'],
            'store_tagline' => ['nullable', 'string', 'max:180'],
            'store_address' => ['nullable', 'string', 'max:300'],
            'store_phone' => ['nullable', 'string', 'max:50'],
            'store_email' => ['nullable', 'email', 'max:120'],
            'store_gst' => ['nullable', 'string', 'max:30'],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'invoice_prefix' => ['required', 'string', 'max:10'],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'receipt_footer' => ['nullable', 'string', 'max:300'],
            'thermal_width' => ['nullable', 'in:58mm,80mm'],
            'barcode_label_width' => ['nullable', 'string', 'max:20'],
            'barcode_label_height' => ['nullable', 'string', 'max:20'],
        ]);

        foreach ($allowedKeys as $key => $group) {
            if (array_key_exists($key, $data)) {
                Setting::setValue($key, (string) ($data[$key] ?? ''), $group);
            }
        }

        return back()->with('success', 'Store settings updated successfully.');
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', 'in:admin,cashier'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        return back()->with('success', 'Staff user account created.');
    }

    public function toggleUser(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        $user->is_active = !$user->is_active;
        $user->save();
        return back()->with('success', "User {$user->name} " . ($user->is_active ? 'activated' : 'deactivated') . '.');
    }
}
