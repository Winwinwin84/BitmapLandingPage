<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Notice;
use App\Models\PortalSetting;
use App\Models\Service;
use App\Models\User;
use App\Services\StaffImportService;
use Database\Seeders\StaffHubSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PDO;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        return view('admin', [
            'settings' => PortalSetting::current(),
            'services' => Service::ordered()->get(),
            'notices' => Notice::sorted()->get(),
            'bookmarks' => Bookmark::ordered()->get(),
            'users' => $request->user()?->is_admin ? User::orderBy('id')->get() : collect(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'office_name' => 'required|string|max:60',
            'tagline' => 'nullable|string|max:90',
            'office_locations' => 'nullable|array',
            'office_locations.*.name' => 'nullable|string|max:60',
            'office_locations.*.address' => 'nullable|string|max:180',
            'wifi_ssid' => 'nullable|string|max:64',
            'wifi_password' => 'nullable|string|max:64',
            'wifi_encryption' => 'nullable|string|in:WPA,WEP,nopass',
            'theme' => 'nullable|in:day,night',
            'wallpaper_enabled' => 'sometimes|boolean',
            'wallpaper_mode' => 'required|in:picsum,custom',
            'wallpaper_custom_urls' => 'nullable',
            'wallpaper_interval' => 'required|integer|min:0',
            'wallpaper_blur' => 'required|integer|min:0|max:60',
            'wallpaper_veil' => 'required|integer|min:0|max:90',
        ]);

        $setting = PortalSetting::current();

        if (array_key_exists('office_locations', $data)) {
            $data['office_locations'] = collect($data['office_locations'])
                ->take(PortalSetting::LOCATION_SLOTS)
                ->map(fn (array $location): array => [
                    'name' => trim((string) ($location['name'] ?? '')),
                    'address' => trim((string) ($location['address'] ?? '')),
                ])
                ->values()
                ->all();
        }

        if (isset($data['wallpaper_custom_urls'])) {
            if (is_string($data['wallpaper_custom_urls'])) {
                $lines = array_map('trim', explode("\n", $data['wallpaper_custom_urls']));
                $data['wallpaper_custom_urls'] = array_values(array_filter($lines));
            } elseif (! is_array($data['wallpaper_custom_urls'])) {
                $data['wallpaper_custom_urls'] = [];
            }
        }

        $data['wallpaper_enabled'] = $request->boolean('wallpaper_enabled');

        $setting->update($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'settings' => $setting]);
        }

        return back()->with('status', 'Settings updated successfully.');
    }

    public function storeService(Request $request)
    {
        $data = $request->validate([
            'icon' => 'nullable|string|max:16',
            'name' => 'required|string|max:40',
            'description' => 'nullable|string|max:90',
            'url' => 'required|url|max:255',
            'status' => 'nullable|in:online,offline',
        ]);

        $maxOrder = Service::max('sort_order') ?? 0;
        $data['sort_order'] = $maxOrder + 1;
        $data['icon'] = $data['icon'] ?: '🔧';

        if (empty($data['status'])) {
            $data['status'] = Service::pingUrl($data['url']);
        }

        $service = Service::create($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'service' => $service], 201);
        }

        return back()->with('status', 'Service added.');
    }

    public function updateService(Request $request, Service $service)
    {
        $data = $request->validate([
            'icon' => 'nullable|string|max:16',
            'name' => 'required|string|max:40',
            'description' => 'nullable|string|max:90',
            'url' => 'required|url|max:255',
            'status' => 'nullable|in:online,offline',
            'sort_order' => 'nullable|integer',
        ]);

        $data['icon'] = $data['icon'] ?: '🔧';

        if (empty($data['status']) && isset($data['url'])) {
            $data['status'] = Service::pingUrl($data['url']);
        }

        $service->update($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'service' => $service]);
        }

        return back()->with('status', 'Service updated.');
    }

    public function destroyService(Request $request, Service $service)
    {
        $service->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Service removed.');
    }

    public function reorderServices(Request $request)
    {
        $data = $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer|exists:services,id',
        ]);

        foreach ($data['order'] as $index => $id) {
            Service::where('id', $id)->update(['sort_order' => $index + 1]);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Services reordered.');
    }

    public function storeNotice(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:80',
            'body' => 'nullable|string|max:400',
            'category' => 'required|in:general,it,reminder',
            'priority' => 'required|in:normal,high',
            'pinned' => 'sometimes|boolean',
        ]);

        $data['pinned'] = $request->boolean('pinned');
        $notice = Notice::create($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'notice' => $notice], 201);
        }

        return back()->with('status', 'Notice published.');
    }

    public function updateNotice(Request $request, Notice $notice)
    {
        $data = $request->validate([
            'title' => 'sometimes|required|string|max:80',
            'body' => 'nullable|string|max:400',
            'category' => 'sometimes|required|in:general,it,reminder',
            'priority' => 'sometimes|required|in:normal,high',
            'pinned' => 'sometimes|boolean',
        ]);

        if ($request->has('pinned')) {
            $data['pinned'] = $request->boolean('pinned');
        }

        $notice->update($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'notice' => $notice]);
        }

        return back()->with('status', 'Notice updated.');
    }

    public function destroyNotice(Request $request, Notice $notice)
    {
        $notice->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Notice deleted.');
    }

    public function storeBookmark(Request $request)
    {
        $data = $request->validate([
            'label' => 'required|string|max:40',
            'url' => ['required', 'string', 'max:255', 'regex:#^(https?://.+|/.+)#'],
        ]);

        $maxOrder = Bookmark::max('sort_order') ?? 0;
        $data['sort_order'] = $maxOrder + 1;

        $bookmark = Bookmark::create($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'bookmark' => $bookmark], 201);
        }

        return back()->with('status', 'Bookmark added.');
    }

    public function updateBookmark(Request $request, Bookmark $bookmark)
    {
        $data = $request->validate([
            'label' => 'required|string|max:40',
            'url' => ['required', 'string', 'max:255', 'regex:#^(https?://.+|/.+)#'],
            'sort_order' => 'nullable|integer',
        ]);

        $bookmark->update($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'bookmark' => $bookmark]);
        }

        return back()->with('status', 'Bookmark updated.');
    }

    public function destroyBookmark(Request $request, Bookmark $bookmark)
    {
        $bookmark->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Bookmark removed.');
    }

    public function exportConfig()
    {
        $setting = PortalSetting::current();
        $services = Service::ordered()->get()->map(fn ($s) => [
            'id' => (string) $s->id,
            'icon' => $s->icon,
            'name' => $s->name,
            'desc' => $s->description,
            'url' => $s->url,
            'status' => $s->status,
        ]);

        $notices = Notice::sorted()->get()->map(fn ($n) => [
            'id' => (string) $n->id,
            'title' => $n->title,
            'body' => $n->body,
            'category' => $n->category,
            'priority' => $n->priority,
            'pinned' => (bool) $n->pinned,
            'ts' => $n->created_at ? $n->created_at->getTimestampMs() : now()->getTimestampMs(),
        ]);

        $bookmarks = Bookmark::ordered()->get()->map(fn ($b) => [
            'id' => (string) $b->id,
            'label' => $b->label,
            'url' => $b->url,
        ]);

        $payload = [
            'version' => 1,
            'office' => $setting->office_name,
            'tagline' => $setting->tagline,
            'offices' => $setting->locations(),
            'wifi' => [
                'ssid' => $setting->wifi_ssid,
                'password' => $setting->wifi_password,
                'encryption' => $setting->wifi_encryption,
            ],
            'theme' => $setting->theme,
            'wallpaper' => [
                'enabled' => (bool) $setting->wallpaper_enabled,
                'mode' => $setting->wallpaper_mode,
                'customUrls' => $setting->wallpaper_custom_urls ?? [],
                'interval' => $setting->wallpaper_interval,
                'blur' => $setting->wallpaper_blur,
                'veil' => $setting->wallpaper_veil,
            ],
            'services' => $services,
            'notices' => $notices,
            'bookmarks' => $bookmarks,
        ];

        $filename = 'intranet-portal-'.date('Y-m-d').'.json';

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function importConfig(Request $request)
    {
        $request->validate([
            'config_file' => 'required|file',
        ]);

        $content = file_get_contents($request->file('config_file')->getRealPath());
        $data = json_decode($content, true);

        if (! is_array($data)) {
            return back()->withErrors(['config_file' => 'Invalid JSON config file.']);
        }

        DB::transaction(function () use ($data) {
            $setting = PortalSetting::current();
            $wp = $data['wallpaper'] ?? [];
            $wifi = $data['wifi'] ?? [];

            $setting->update([
                'office_name' => $data['office'] ?? $data['office_name'] ?? $setting->office_name,
                'tagline' => $data['tagline'] ?? $setting->tagline,
                'wifi_ssid' => $wifi['ssid'] ?? $data['wifi_ssid'] ?? $setting->wifi_ssid,
                'wifi_password' => $wifi['password'] ?? $data['wifi_password'] ?? $setting->wifi_password,
                'wifi_encryption' => $wifi['encryption'] ?? $data['wifi_encryption'] ?? $setting->wifi_encryption,
                'theme' => $data['theme'] ?? $setting->theme,
                'wallpaper_enabled' => isset($wp['enabled']) ? (bool) $wp['enabled'] : $setting->wallpaper_enabled,
                'wallpaper_mode' => $wp['mode'] ?? $setting->wallpaper_mode,
                'wallpaper_custom_urls' => $wp['customUrls'] ?? $wp['wallpaper_custom_urls'] ?? $setting->wallpaper_custom_urls,
                'wallpaper_interval' => $wp['interval'] ?? $setting->wallpaper_interval,
                'wallpaper_blur' => $wp['blur'] ?? $setting->wallpaper_blur,
                'wallpaper_veil' => $wp['veil'] ?? $setting->wallpaper_veil,
            ]);

            if (isset($data['offices']) && is_array($data['offices'])) {
                $setting->update([
                    'office_locations' => collect($data['offices'])
                        ->take(PortalSetting::LOCATION_SLOTS)
                        ->map(fn (array $office): array => [
                            'name' => trim((string) ($office['name'] ?? '')),
                            'address' => trim((string) ($office['address'] ?? '')),
                        ])
                        ->values()
                        ->all(),
                ]);
            }

            if (isset($data['services']) && is_array($data['services'])) {
                Service::truncate();
                foreach ($data['services'] as $idx => $s) {
                    Service::create([
                        'icon' => $s['icon'] ?? '🔧',
                        'name' => $s['name'] ?? 'Service',
                        'description' => $s['desc'] ?? $s['description'] ?? '',
                        'url' => $s['url'] ?? '#',
                        'status' => in_array($s['status'] ?? '', ['online', 'offline']) ? $s['status'] : Service::pingUrl($s['url'] ?? ''),
                        'sort_order' => $idx + 1,
                    ]);
                }
            }

            if (isset($data['notices']) && is_array($data['notices'])) {
                Notice::truncate();
                foreach ($data['notices'] as $n) {
                    $createdAt = isset($n['ts']) ? now()->setTimestamp((int) ($n['ts'] / 1000)) : now();
                    Notice::create([
                        'title' => $n['title'] ?? 'Notice',
                        'body' => $n['body'] ?? '',
                        'category' => in_array($n['category'] ?? '', ['general', 'it', 'reminder']) ? $n['category'] : 'general',
                        'priority' => in_array($n['priority'] ?? '', ['normal', 'high']) ? $n['priority'] : 'normal',
                        'pinned' => ! empty($n['pinned']),
                        'created_at' => $createdAt,
                    ]);
                }
            }

            if (isset($data['bookmarks']) && is_array($data['bookmarks'])) {
                Bookmark::truncate();
                foreach ($data['bookmarks'] as $idx => $b) {
                    Bookmark::create([
                        'label' => $b['label'] ?? 'Bookmark',
                        'url' => $b['url'] ?? '#',
                        'sort_order' => $idx + 1,
                    ]);
                }
            }
        });

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Configuration imported successfully.');
    }

    public function resetDefaults(Request $request)
    {
        $seeder = new StaffHubSeeder;
        $seeder->run();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Portal reset to default settings.');
    }

    /**
     * Create a new portal user (admin only).
     */
    public function storeUser(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()?->is_admin, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'max:40', 'alpha_dash', Rule::unique('users', 'username')],
            'staff_id' => ['nullable', 'string', 'max:40', 'alpha_dash', Rule::unique('users', 'staff_id')],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6'],
            'is_admin' => ['sometimes', 'boolean'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'staff_id' => $data['staff_id'] ?? null,
            'email' => $data['email'],
            'password' => $data['password'],
            'is_admin' => $request->boolean('is_admin'),
            'active' => true,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'user' => $user], 201);
        }

        return back()->with('status', 'User created successfully.');
    }

    /**
     * Update a staff directory entry (admin only).
     */
    public function updateUser(Request $request, User $user): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()?->is_admin, 403);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'email' => ['sometimes', 'required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'staff_id' => ['nullable', 'string', 'max:40', 'alpha_dash', Rule::unique('users', 'staff_id')->ignore($user->id)],
            'is_admin' => ['sometimes', 'boolean'],
            'active' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        // Never let an admin lock themselves out by demoting or deactivating their own account.
        if ($request->user()->is($user)) {
            unset($data['is_admin'], $data['active']);
        }

        if (array_key_exists('password', $data) && empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'user' => $user]);
        }

        return back()->with('status', 'User updated successfully.');
    }

    /**
     * Delete a portal user (admin only).
     */
    public function destroyUser(Request $request, User $user): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()?->is_admin, 403);

        if ($request->user()?->is($user)) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'You cannot delete your own account.'], 422);
            }

            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        $user->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'User removed.');
    }

    /**
     * Temporary migration tool: import staff users from the ticketing system
     * database (admin only). Remove once the one-time migration is done.
     */
    public function importTicketingStaff(Request $request, StaffImportService $importer): RedirectResponse
    {
        abort_unless($request->user()?->is_admin, 403);

        $data = $request->validate([
            'source' => ['required', Rule::in(['pgsql', 'sqlite'])],
            'host' => ['required_if:source,pgsql', 'nullable', 'string', 'max:120'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'database' => ['required_if:source,pgsql', 'nullable', 'string', 'max:120'],
            'db_user' => ['required_if:source,pgsql', 'nullable', 'string', 'max:80'],
            'db_password' => ['nullable', 'string', 'max:200'],
            'path' => ['required_if:source,sqlite', 'nullable', 'string', 'max:500'],
            'dry_run' => ['sometimes', 'boolean'],
        ]);

        $dryRun = $request->boolean('dry_run');

        try {
            $pdo = $data['source'] === 'sqlite'
                ? new PDO('sqlite:'.$data['path'])
                : new PDO(
                    sprintf('pgsql:host=%s;port=%s;dbname=%s', $data['host'], $data['port'] ?? 5432, $data['database']),
                    $data['db_user'],
                    $data['db_password'] ?? '',
                );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $summary = $importer->importFrom($pdo, $dryRun);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['import' => 'Import failed: '.$e->getMessage()]);
        }

        $verb = $dryRun ? 'Dry run — would create' : 'Imported';

        return back()->with('status', sprintf(
            '%s %d staff, updated %d, skipped %d.',
            $verb,
            $summary['created'],
            $summary['updated'],
            $summary['skipped'],
        ).($summary['lines'] ? ' Details: '.implode(' | ', $summary['lines']) : ''));
    }
}
