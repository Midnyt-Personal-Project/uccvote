<?php

namespace App\Http\Controllers;

use App\Models\Election_coalition;
use App\Models\IpAddress;
use App\Models\Poll;
use App\Models\Setting;
use App\Models\UserActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SettingController extends Controller
{
    public function index()
    {
        return view('admin.settings', [
            'settings' => Setting::first() ?? new Setting(['normal_mode' => true, 'notification' => 'email']),
            'polls' => Poll::whereIn('status', ['active', 'inactive'])->orderBy('start_date')->get(),
            'activeIps' => IpAddress::where('active', true)->count(),
            'archivable' => Poll::where('status', 'complete')->whereNotIn('id', Election_coalition::pluck('id'))->count(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'access' => 'required|in:open,campus',
            'notification' => 'required|in:email,sms',
        ]);

        if ($data['access'] === 'campus' && ! IpAddress::where('active', true)->exists()) {
            return back()->with('error', 'Add and activate at least one campus network address first, or nobody will be able to reach the site.');
        }

        $settings = Setting::first() ?? new Setting();
        $settings->fill([
            'normal_mode' => $data['access'] === 'open',
            'school_network_restriction' => $data['access'] === 'campus',
            'notification' => $data['notification'],
        ])->save();

        $this->audit('Settings updated', "Access: {$data['access']}, notifications: {$data['notification']}");

        return back()->with('success', 'Settings saved.');
    }

    private function audit(string $action, string $details): void
    {
        $user = Auth::user();
        UserActivity::create(['session_id' => session()->getId(), 'user_id' => $user->id, 'school_id' => $user->school_id, 'action' => $action, 'details' => $details]);
    }
}
