<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use Illuminate\Http\Request;

class NotificationSettingsController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $categories = NotificationPreference::CATEGORIES;
        $preferences = NotificationPreference::getForUser($user->id);

        return view('admin.notifications.settings', compact('user', 'categories', 'preferences'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        $validated = $request->validate(['prefs' => 'nullable|array']);

        foreach (NotificationPreference::CATEGORIES as $key => $label) {
            $inApp = !empty($validated['prefs'][$key]['in_app']);
            $email = !empty($validated['prefs'][$key]['email']);

            NotificationPreference::updateOrCreate(
                ['user_id' => $user->id, 'category' => $key],
                ['in_app_enabled' => $inApp, 'email_enabled' => $email]
            );
        }

        return back()->with('success', 'Notification preferences updated.');
    }
}