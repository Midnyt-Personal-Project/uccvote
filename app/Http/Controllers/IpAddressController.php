<?php

namespace App\Http\Controllers;

use App\Models\IpAddress;
use App\Models\Setting;
use Illuminate\Http\Request;

/** Campus network allow-list used when "campus network only" is switched on. */
class IpAddressController extends Controller
{
    // A full IP, or an IPv4 pattern with * for whole octets (e.g. 10.10.*.*).
    private const ADDRESS_RULE = ['required', 'string', 'max:45', 'regex:/^((\d{1,3}|\*)\.){3}(\d{1,3}|\*)$|^[0-9a-fA-F:]+$/'];

    public function index(Request $request)
    {
        return view('admin.network', [
            'ipAddresses' => IpAddress::orderByDesc('active')->orderBy('label')->get(),
            'restricted' => (bool) optional(Setting::first())->school_network_restriction && ! optional(Setting::first())->normal_mode,
            'myIp' => $request->ip(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['address' => [...self::ADDRESS_RULE, 'unique:ip_addresses,address'], 'label' => 'required|string|max:255']);

        IpAddress::create($data + ['active' => true, 'date_added' => now(), 'last_active' => now()]);

        return back()->with('success', 'Address added and switched on.');
    }

    public function update(Request $request, IpAddress $ipAddress)
    {
        $data = $request->validate(['address' => [...self::ADDRESS_RULE, 'unique:ip_addresses,address,'.$ipAddress->id], 'label' => 'required|string|max:255']);
        $ipAddress->update($data);

        return back()->with('success', 'Address updated.');
    }

    public function destroy(IpAddress $ipAddress)
    {
        $ipAddress->delete();

        return back()->with('success', 'Address removed.');
    }

    public function toggleActive(IpAddress $ipAddress)
    {
        $ipAddress->update(['active' => ! $ipAddress->active]);

        return back()->with('success', $ipAddress->active ? 'Address switched on.' : 'Address switched off.');
    }
}
