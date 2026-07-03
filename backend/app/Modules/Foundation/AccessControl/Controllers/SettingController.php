<?php

namespace App\Modules\Foundation\AccessControl\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Foundation\AccessControl\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /** GET /settings */
    public function index()
    {
        return response()->json(Setting::orderBy('group')->orderBy('id')->get());
    }

    /** GET /settings/{key} */
    public function show(string $key)
    {
        $setting = Setting::where('key', $key)->firstOrFail();
        return response()->json($setting);
    }

    /** PUT /settings — bulk update */
    public function bulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string|exists:settings,key',
            'settings.*.value' => 'nullable',
        ]);

        foreach ($validated['settings'] as $item) {
            Setting::where('key', $item['key'])->update([
                'value' => is_array($item['value'] ?? null) ? json_encode($item['value']) : (string) ($item['value'] ?? ''),
            ]);
        }

        return response()->json([
            'message' => 'Settings updated successfully',
            'settings' => Setting::getAll(),
        ]);
    }

    /** PUT /settings/{key} — single update */
    public function update(Request $request, string $key)
    {
        $setting = Setting::where('key', $key)->firstOrFail();

        $validated = $request->validate([
            'value' => 'nullable',
            'label' => 'sometimes|string',
        ]);

        $setting->update([
            'value' => is_array($validated['value'] ?? null) ? json_encode($validated['value']) : (string) ($validated['value'] ?? ''),
            'label' => $validated['label'] ?? $setting->label,
        ]);

        return response()->json($setting);
    }
}