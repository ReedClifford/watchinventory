<?php

namespace App\Http\Controllers;

use App\Models\Watch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class WatchController
{
    private const STATUS_LABELS = [
        'on_hand' => 'On hand',
        'in_transit' => 'In transit',
        'reserved' => 'Reserved',
        'sold' => 'Sold',
    ];

    private const TRANSITIONS = [
        'in_transit' => ['on_hand'],
        'on_hand' => ['reserved', 'sold'],
        'reserved' => ['on_hand', 'sold'],
        'sold' => [],
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $canManage = $user?->can('manage-inventory') ?? false;
        $fields = ['id', 'brand', 'name', 'status', 'eta', 'received_on', 'reseller_price', 'remarks', 'reference_number'];
        if ($user) {
            $fields = [...$fields, 'serial', 'rfid'];
        }
        if ($canManage) {
            $fields = [...$fields, 'reserved_by', 'buyer_name', 'owner_name'];
        }

        return Inertia::render('Inventory', [
            'watches' => Watch::latest('id')->get()->map(fn (Watch $watch) => [
                ...$watch->only($fields),
                'photo_url' => $watch->photo_path ? route('watches.photo', $watch, absolute: false) : null,
            ]),
            'saved' => session('watch_saved'),
            'signedIn' => $user !== null,
            'canManage' => $canManage,
            'catalogCsrfToken' => $canManage ? $request->session()->token() : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->details($request);
        $path = $this->upload($request);

        try {
            Watch::create([...$data, 'photo_path' => $path]);
        } catch (Throwable $error) {
            $this->discardPhoto($path);
            throw $error;
        }

        return to_route('inventory')->with('watch_saved', 'Watch added to inventory.');
    }

    public function update(Request $request, Watch $watch)
    {
        if ($request->input('from_status') !== $watch->status) {
            $this->rejectStatusChange();
        }

        $data = $this->details($request, $watch);
        $path = $this->upload($request);

        try {
            $previous = DB::transaction(function () use ($watch, $data, $path) {
                $current = Watch::whereKey($watch->id)->lockForUpdate()->firstOrFail();
                if ($current->status !== $watch->status) {
                    $this->rejectStatusChange();
                }

                $previous = $current->photo_path;
                $current->update($path ? [...$data, 'photo_path' => $path] : $data);

                return $previous;
            });
        } catch (Throwable $error) {
            $this->discardPhoto($path);
            throw $error;
        }

        if ($path) {
            $this->discardPhoto($previous);
        }

        return to_route('inventory')->with('watch_saved', 'Watch details updated.');
    }

    public function status(Request $request, Watch $watch)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::TRANSITIONS[$watch->status])],
            'from_status' => ['required', Rule::in([$watch->status])],
            'reserved_by' => 'exclude_unless:status,reserved|required|string|max:120',
            'buyer_name' => 'exclude_unless:status,sold|required|string|max:120',
        ]);
        $changes = array_intersect_key($data, array_flip(['status', 'reserved_by', 'buyer_name']));
        if ($watch->status === 'in_transit') {
            $changes['received_on'] = now('Asia/Manila')->toDateString();
        }
        if ($watch->status === 'reserved' && $data['status'] === 'on_hand') {
            $changes['reserved_by'] = null;
        }

        if (! Watch::whereKey($watch->id)->where('status', $data['from_status'])->update($changes)) {
            $this->rejectStatusChange();
        }

        return to_route('inventory')->with('watch_saved', 'Watch marked '.strtolower(self::STATUS_LABELS[$data['status']]).'.');
    }

    public function photo(Watch $watch)
    {
        abort_unless($watch->photo_path && Storage::disk('local')->exists($watch->photo_path), 404);

        return Storage::disk('local')->response($watch->photo_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function export()
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fwrite($output, chr(239).chr(187).chr(191));
            fputcsv($output, ['Brand', 'Watch name', 'Serial number', 'RFID', 'Reseller price (PHP)', 'Status', 'ETA', 'Received on'], ',', '"', '');

            foreach (Watch::lazyById() as $watch) {
                $identifiers = array_map(
                    fn (string $value) => preg_match('/^[\s\x00-\x1F]*[=+@-]|^[\t\r\n]/', $value) ? "'".$value : $value,
                    [$watch->brand, $watch->name, $watch->serial ?? '', $watch->rfid ?? ''],
                );
                fputcsv($output, [
                    ...$identifiers, $watch->reseller_price, self::STATUS_LABELS[$watch->status],
                    $watch->eta, $watch->received_on,
                ], ',', '"', '');
            }

            fclose($output);
        }, 'watch-inventory.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function details(Request $request, ?Watch $watch = null): array
    {
        $status = $watch?->status ?? $request->input('status');
        $data = $request->validate([
            'brand' => 'required|string|max:80',
            'name' => 'required|string|max:100',
            'serial' => ['nullable', 'string', 'max:100', Rule::unique('watches')->ignore($watch?->id)],
            'rfid' => ['nullable', 'string', 'max:100', Rule::unique('watches')->ignore($watch?->id)],
            'reseller_price' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'status' => $watch ? 'exclude' : 'required|in:on_hand,in_transit',
            'eta' => $status === 'in_transit' ? 'required|date_format:Y-m-d' : 'exclude',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:20480',
            'owner_name' => 'nullable|string|max:120',
            'remarks' => 'nullable|string|max:1000',
            'reference_number' => 'nullable|string|max:100',
            'reserved_by' => $watch && in_array($status, ['reserved', 'sold'], true)
                ? ($status === 'reserved' ? 'required|string|max:120' : 'nullable|string|max:120')
                : 'exclude',
            'buyer_name' => $watch && $status === 'sold' ? 'required|string|max:120' : 'exclude',
        ]);

        unset($data['photo']);

        return $data;
    }

    private function upload(Request $request): ?string
    {
        $path = $request->file('photo')?->store('watch-photos', 'local');
        abort_if($path === false, 500, 'The photo could not be saved.');

        return $path;
    }

    private function discardPhoto(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    private function rejectStatusChange(): never
    {
        throw ValidationException::withMessages(['status' => 'The stock status changed. Refresh the inventory and try again.']);
    }
}
