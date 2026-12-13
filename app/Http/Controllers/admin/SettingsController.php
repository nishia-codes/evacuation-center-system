<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\Household;
use App\Models\HouseholdMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user =$request->user();
        abort_unless($user &&$user->barangay_id, 403, 'Your account is not assigned to a barangay.');

        $barangayId = (int)$user->barangay_id;
        $barangay = Barangay::findOrFail($barangayId);
        $activeTab =$request->get('tab', 'account');
        if (!in_array($activeTab, ['account', 'system', 'barangay', 'purok'], true)) {$activeTab = 'account';
        }

        $systemSettings = $this->getSystemSettings($barangay);
        $purokConfigs =$this->getPurokConfigs($barangay,$barangayId);

        $latestBackupAt = Cache::get("barangay_{$barangayId}_last_backup_at");

        return view('admin.settings', compact(
            'user',
            'barangay',
            'activeTab',
            'systemSettings',
            'purokConfigs',
            'latestBackupAt'
        ));
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user =$request->user();
        abort_unless($user, 403);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        if (Schema::hasColumn('users', 'username')) {
            $rules['username'] = [
                'nullable',
                'string',
                'max:100',
                Rule::unique('users', 'username')->ignore($user->id),
            ];
        }

        if (Schema::hasColumn('users', 'contact_number')) {
            $rules['contact_number'] = ['nullable', 'string', 'max:30'];
        }

        $validated = $request->validate($rules);

        if (!empty($validated['password'])) {
            if (empty($validated['current_password']) || !Hash::check($validated['current_password'],$user->password)) {
                return redirect()
                    ->route('admin.settings', ['tab' => 'account'])
                    ->withErrors(['current_password' => 'Your current password is incorrect.'])
                    ->withInput();
            }
        }

        $payload = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
        ];

        if (Schema::hasColumn('users', 'username') && array_key_exists('username', $validated)) {
            $payload['username'] = trim((string)$validated['username']) ?: null;
        }

        if (Schema::hasColumn('users', 'contact_number') && array_key_exists('contact_number', $validated)) {
            $payload['contact_number'] = trim((string)$validated['contact_number']) ?: null;
        }

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()
            ->route('admin.settings', ['tab' => 'account'])
            ->with('status', 'Account settings updated successfully.');
    }

    public function updateSystem(Request $request): RedirectResponse
    {
        $user =$request->user();
        abort_unless($user &&$user->barangay_id, 403);
        $barangay = Barangay::findOrFail((int)$user->barangay_id);

        if ($request->has('restore_defaults')) {$defaults = $this->defaultSystemSettings();$this->saveSystemSettings($barangay,$defaults);

            return redirect()
                ->route('admin.settings', ['tab' => 'system'])
                ->with('status', 'System settings restored to default values.');
        }

        $validated =$request->validate([
            'system_display_name' => ['required', 'string', 'max:150'],
            'language' => ['required', 'string', Rule::in(['English (Philippines)', 'Tagalog / Filipino', 'Surigaonon'])],
            'date_format' => ['required', 'string', Rule::in(['MMM DD, YYYY', 'YYYY-MM-DD', 'MM/DD/YYYY'])],
            'time_format' => ['required', 'string', Rule::in(['12-Hour (AM/PM)', '24-Hour'])],
            'default_timezone' => ['required', 'string', Rule::in(['Asia/Manila (GMT+8)'])],
            'table_row_density' => ['required', 'string', Rule::in(['10 rows per page', '15 rows per page', '25 rows per page', '50 rows per page'])],
            'audit_log_retention' => ['required', 'string', Rule::in(['30 Days', '90 Days', '180 Days', '365 Days'])],
            'notification_sound' => ['required', 'string', Rule::in(['Enabled (Standard Chime)', 'Silent / Visual Only'])],
        ]);

        $this->saveSystemSettings($barangay,$validated);

        return redirect()
            ->route('admin.settings', ['tab' => 'system'])
            ->with('status', 'System settings saved successfully.');
    }

    public function triggerBackup(Request $request): RedirectResponse
    {
        $user =$request->user();
        abort_unless($user &&$user->barangay_id, 403);
        $barangayId = (int)$user->barangay_id;

        $timestamp = now()->format('F d, Y \a\t h:i A');
        Cache::put("barangay_{$barangayId}_last_backup_at", $timestamp, now()->addDays(30));

        return redirect()
            ->route('admin.settings', ['tab' => 'system'])
            ->with('status', "Backup checkpoint recorded on {$timestamp}.");
    }

    public function updateBarangay(Request $request): RedirectResponse
    {
        $user =$request->user();
        abort_unless($user &&$user->barangay_id, 403);
        $barangay = Barangay::findOrFail((int)$user->barangay_id);

        $validated =$request->validate([
            'barangay_name' => ['required', 'string', 'max:255'],
            'municipality' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'hall_address' => ['nullable', 'string', 'max:500'],
            'contact_number' => ['nullable', 'string', 'max:50'],
            'zip_code' => ['nullable', 'string', 'max:20'],
            'official_email' => ['nullable', 'email', 'max:255'],
            'barangay_captain' => ['nullable', 'string', 'max:255'],
            'latitude_bounds' => ['nullable', 'string', 'max:100'],
            'longitude_bounds' => ['nullable', 'string', 'max:100'],
            'estimated_population' => ['nullable', 'string', 'max:100'],
        ]);

        $columnMap = [
            'barangay_name' => ['barangay_name', 'name'],
            'municipality' => ['municipality'],
            'province' => ['province'],
            'hall_address' => ['hall_address', 'address', 'complete_address'],
            'contact_number' => ['contact_number', 'phone'],
            'zip_code' => ['zip_code', 'postal_code'],
            'official_email' => ['official_email', 'email'],
            'barangay_captain' => ['barangay_captain', 'captain_name', 'punong_barangay'],
            'latitude_bounds' => ['latitude_bounds', 'latitude'],
            'longitude_bounds' => ['longitude_bounds', 'longitude'],
            'estimated_population' => ['estimated_population', 'population'],
        ];

        $updateData = [];$extraMeta = [];

        foreach ($columnMap as$inputKey => $candidates) {$val = isset($validated[$inputKey]) ? trim((string) $validated[$inputKey]) : null;
            $matchedCol = null;

            foreach ($candidates as$col) {
                if (Schema::hasColumn('barangays', $col)) {
                    $matchedCol =$col;
                    break;
                }
            }

            if ($matchedCol) {$updateData[$matchedCol] =$val;
            } else {
                $extraMeta[$inputKey] =$val;
            }
        }

        if (Schema::hasColumn('barangays', 'meta_info')) {
            $existingMeta = is_array($barangay->meta_info)
                ? $barangay->meta_info
                : (json_decode((string) ($barangay->meta_info ?? '{}'), true) ?: []);
            $updateData['meta_info'] = json_encode(array_merge($existingMeta,$extraMeta));
        } elseif (!empty($extraMeta)) {
            $currentMeta = Cache::get("barangay_{$barangay->id}_info_meta", []);
            Cache::put("barangay_{$barangay->id}_info_meta", array_merge($currentMeta,$extraMeta), now()->addDays(365));
        }

        if (!empty($updateData)) {
            $barangay->update($updateData);
        }

        return redirect()
            ->route('admin.settings', ['tab' => 'barangay'])
            ->with('status', 'Barangay information saved successfully.');
    }

    public function updatePuroks(Request $request): RedirectResponse
    {
        $user =$request->user();
        abort_unless($user &&$user->barangay_id, 403);
        $barangay = Barangay::findOrFail((int)$user->barangay_id);

        $validated =$request->validate([
            'puroks' => ['required', 'array', 'min:1', 'max:50'],
            'puroks.*.key' => ['required', 'string', 'max:100'],
            'puroks.*.title' => ['required', 'string', 'max:150'],
            'puroks.*.leader' => ['nullable', 'string', 'max:150'],
        ]);

        $cleaned = [];
        foreach (array_values($validated['puroks']) as $idx =>$item) {
            $num =$idx + 1;
            $key = trim((string) ($item['key'] ?? "Purok {$num}")) ?: "Purok {$num}";
            $title = trim((string) ($item['title'] ?? $key)) ?:$key;
            $leader = trim((string) ($item['leader'] ?? '')) ?: 'Unassigned';

            $cleaned[] = [
                'number' => $num,
                'key' => $key,
                'title' => $title,
                'leader' => $leader,
            ];
        }

        $purokNamesOnly = array_map(fn ($p) => $p['key'],$cleaned);

        if (Schema::hasColumn('barangays', 'purok_configs')) {
            $barangay->update(['purok_configs' => json_encode($cleaned)]);
        } else {
            Cache::put("barangay_{$barangay->id}_purok_configs", $cleaned, now()->addDays(365));
        }

        if (Schema::hasColumn('barangays', 'puroks')) {
            $barangay->update(['puroks' => json_encode($purokNamesOnly)]);
        }

        return redirect()
            ->route('admin.settings', ['tab' => 'purok'])
            ->with('status', 'Purok configuration updated successfully.');
    }

    private function defaultSystemSettings(): array
    {
        return [
            'system_display_name' => 'Barangay Disaster Evacuation System',
            'language' => 'English (Philippines)',
            'date_format' => 'MMM DD, YYYY',
            'time_format' => '12-Hour (AM/PM)',
            'default_timezone' => 'Asia/Manila (GMT+8)',
            'table_row_density' => '10 rows per page',
            'audit_log_retention' => '90 Days',
            'notification_sound' => 'Enabled (Standard Chime)',
        ];
    }

    private function getSystemSettings(Barangay $barangay): array
    {
        $defaults =$this->defaultSystemSettings();

        if (Schema::hasColumn('barangays', 'system_settings') && !empty($barangay->system_settings)) {
            $decoded = is_array($barangay->system_settings)
                ? $barangay->system_settings
                : json_decode((string) $barangay->system_settings, true);
            if (is_array($decoded)) {
                return array_merge($defaults,$decoded);
            }
        }

        $cached = Cache::get("barangay_{$barangay->id}_system_settings", []);
        return is_array($cached) ? array_merge($defaults, $cached) :$defaults;
    }

    private function saveSystemSettings(Barangay $barangay, array$data): void
    {
        if (Schema::hasColumn('barangays', 'system_settings')) {
            $barangay->update(['system_settings' => json_encode($data)]);
        } else {
            Cache::put("barangay_{$barangay->id}_system_settings", $data, now()->addDays(365));
        }
    }

    private function getPurokConfigs(Barangay $barangay, int$barangayId): array
    {
        $savedConfigs = null;

        if (Schema::hasColumn('barangays', 'purok_configs') && !empty($barangay->purok_configs)) {
            $decoded = is_array($barangay->purok_configs)
                ? $barangay->purok_configs
                : json_decode((string) $barangay->purok_configs, true);
            if (is_array($decoded) && !empty($decoded)) {
                $savedConfigs =$decoded;
            }
        }

        if (!$savedConfigs) {
            $cached = Cache::get("barangay_{$barangayId}_purok_configs");
            if (is_array($cached) && !empty($cached)) {
                $savedConfigs =$cached;
            }
        }

        if (!$savedConfigs) {
            $baseList = method_exists($barangay, 'getConfiguredPuroks')
                ? array_values($barangay->getConfiguredPuroks())
                : ['Purok 1', 'Purok 2', 'Purok 3'];

            $savedConfigs = [];
            foreach ($baseList as $i =>$pName) {
                $num =$i + 1;
                $savedConfigs[] = [
                    'number' => $num,
                    'key' => (string) $pName,
                    'title' => (string) $pName,
                    'leader' => 'Unassigned',
                ];
            }
        }

        // Compute registered population per purok directly from database
        $households = Household::with('members')
            ->where('barangay_id', $barangayId)
            ->where('status', 'approved')
            ->get();

        $popByPurok = [];
        foreach ($households as $hh) {$pKey = strtolower(trim((string) $hh->purok));$memberCount = $hh->members->count();$popByPurok[$pKey] = ($popByPurok[$pKey] ?? 0) + max(1,$memberCount);
        }

        return array_map(function ($cfg, $idx) use ($popByPurok) {
            $num =$idx + 1;
            $key = trim((string) ($cfg['key'] ?? "Purok {$num}")) ?: "Purok {$num}";
            $title = trim((string) ($cfg['title'] ?? $key)) ?:$key;
            $leader = trim((string) ($cfg['leader'] ?? 'Unassigned')) ?: 'Unassigned';

            $matchedPop = $popByPurok[strtolower($key)]
                ?? $popByPurok[strtolower($title)]
                ?? $popByPurok[(string)$num]
                ?? 0;

            return [
                'number' => $num,
                'key' => $key,
                'title' => $title,
                'leader' => $leader,
                'registered_population' => (int) $matchedPop,
            ];
        }, $savedConfigs, array_keys($savedConfigs));
    }
}