<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SettingType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingUpdateRequest;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingsService $settingsService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(): View
    {
        $settingsByGroup = Setting::query()
            ->where('group', '!=', 'cms')
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->groupBy('group');

        return view('admin.settings.index', [
            'settingsByGroup' => $settingsByGroup,
        ]);
    }

    public function update(SettingUpdateRequest $request): RedirectResponse
    {
        $submitted = $request->validated('settings', []);
        $changedKeys = [];

        foreach (Setting::query()->get() as $setting) {
            if (! in_array($setting->type, [SettingType::String, SettingType::Integer, SettingType::Boolean], true)) {
                continue;
            }

            if (! isset($submitted[$setting->group]) || ! array_key_exists($setting->key, $submitted[$setting->group])) {
                continue;
            }

            $value = $submitted[$setting->group][$setting->key];

            if ($setting->type === SettingType::Boolean) {
                $value = (bool) $value;
            }

            $current = $this->settingsService->get("{$setting->group}.{$setting->key}");
            if ((string) $current === (string) $value || ($setting->type === SettingType::Boolean && (bool) $current === $value)) {
                continue;
            }

            $this->settingsService->set($setting->group, $setting->key, $value, $setting->type);
            $changedKeys[] = "{$setting->group}.{$setting->key}";
        }

        if ($changedKeys !== []) {
            $this->activityLogger->log(
                logName: 'settings',
                event: 'updated',
                description: 'Updated settings: '.implode(', ', $changedKeys),
                causer: $request->user('admin'),
                properties: ['keys' => $changedKeys],
            );
        }

        return back()->with('status', 'Settings saved.');
    }
}
