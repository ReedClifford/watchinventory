<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Watch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class WatchInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_accepts_on_hand_and_in_transit_watches(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        Storage::fake('local');
        $watch = ['brand' => 'Tissot', 'name' => 'PRX', 'serial' => 'PRX-001',
            'rfid' => 'TAG-001', 'reseller_price' => '24000.50', 'status' => 'on_hand', 'owner_name' => 'Original Owner', 'remarks' => 'Box included',
            'reference_number' => 'T137.407.11.041.00'];

        $this->post('/watches', $watch)->assertRedirect('/');
        $this->assertDatabaseHas('watches', [...$watch, 'eta' => null, 'photo_path' => null]);
        $this->post('/watches', $watch)->assertSessionHasErrors(['serial', 'rfid']);

        $incoming = [...$watch, 'serial' => 'PRX-002', 'rfid' => 'TAG-002', 'status' => 'in_transit'];
        $this->post('/watches', $incoming)->assertSessionHasErrors(['eta']);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aGmQAAAAASUVORK5CYII=');
        $oversizedPhoto = UploadedFile::fake()->createWithContent('watch.png', $png)->size(20481);
        $this->post('/watches', [...$incoming, 'eta' => '2026-12-01', 'photo' => $oversizedPhoto])
            ->assertSessionHasErrors('photo');
        $photo = UploadedFile::fake()->createWithContent('watch.png', $png)->size(20480);
        $this->post('/watches', [...$incoming, 'eta' => '2026-12-01', 'photo' => $photo])->assertRedirect('/');
        $this->assertDatabaseHas('watches', [...$incoming, 'eta' => '2026-12-01']);

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Inventory')
            ->has('watches', 2)
            ->where('watches.0.eta', '2026-12-01')
            ->where('watches.0.status', 'in_transit')
            ->where('watches.1.status', 'on_hand')
            ->where('watches.1.owner_name', 'Original Owner')
            ->where('watches.1.remarks', 'Box included')
            ->where('watches.1.reference_number', 'T137.407.11.041.00')
        );

        $saved = Watch::where('serial', 'PRX-002')->firstOrFail();
        Storage::disk('local')->assertExists($saved->photo_path);
        $this->get(route('watches.photo', $saved))->assertOk()->assertHeader('Content-Type', 'image/png');

        $url = '/watches/'.$saved->id;
        $this->patch($url.'/status', ['from_status' => 'in_transit', 'status' => 'on_hand'])->assertRedirect('/');
        $this->assertDatabaseHas('watches', ['id' => $saved->id, 'status' => 'on_hand', 'received_on' => now('Asia/Manila')->toDateString()]);
        $this->patch($url, [...$incoming, 'brand' => '=Tissot', 'from_status' => 'on_hand', 'owner_name' => 'Updated Owner', 'remarks' => 'Box and extra links'])->assertRedirect('/');
        $this->assertDatabaseHas('watches', ['id' => $saved->id, 'brand' => '=Tissot', 'photo_path' => $saved->photo_path, 'owner_name' => 'Updated Owner', 'remarks' => 'Box and extra links']);
        $this->patch($url.'/status', ['from_status' => 'on_hand', 'status' => 'reserved'])->assertSessionHasErrors('reserved_by');
        $this->patch($url.'/status', ['from_status' => 'on_hand', 'status' => 'reserved', 'reserved_by' => 'Test Reservation'])->assertRedirect('/');
        $this->patch($url.'/status', ['from_status' => 'reserved', 'status' => 'sold'])->assertSessionHasErrors('buyer_name');
        $this->patch($url.'/status', ['from_status' => 'reserved', 'status' => 'sold', 'buyer_name' => 'Test Buyer'])->assertRedirect('/');
        $this->assertDatabaseHas('watches', ['id' => $saved->id, 'status' => 'sold', 'reserved_by' => 'Test Reservation', 'buyer_name' => 'Test Buyer']);
        $export = $this->get('/watches/export')->assertOk()->assertDownload('watch-inventory.csv');
        $this->assertStringContainsString("'=Tissot,PRX,PRX-002,TAG-002,24000.50,Sold", $export->streamedContent());

        $date = now('Asia/Manila')->toDateString();
        $pdf = $this->get('/watches/report')->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('watch-inventory-'.$date.'.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $this->post('/watches', [...$watch, 'serial' => 'PRX-004', 'rfid' => ''])->assertRedirect('/');
        $withoutRfid = array_diff_key($watch, ['rfid' => true]);
        $this->post('/watches', [...$withoutRfid, 'serial' => 'PRX-005'])->assertRedirect('/');
        $this->assertDatabaseHas('watches', ['serial' => 'PRX-004', 'rfid' => null]);
        $this->assertDatabaseHas('watches', ['serial' => 'PRX-005', 'rfid' => null]);
        $csv = $this->get('/watches/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('PRX-005,,24000.50', $csv);

        $withoutSerial = array_diff_key($watch, ['serial' => true, 'rfid' => true]);
        $this->post('/watches', [...$withoutSerial, 'name' => 'No serial'])->assertRedirect('/');
        $this->assertDatabaseHas('watches', ['name' => 'No serial', 'serial' => null, 'rfid' => null]);
        $this->patch($url, [...$withoutSerial, 'from_status' => 'sold', 'serial' => '', 'rfid' => 'TAG-002',
            'reserved_by' => 'Test Reservation', 'buyer_name' => 'Test Buyer'])->assertRedirect('/');
        $this->assertDatabaseHas('watches', ['id' => $saved->id, 'serial' => null, 'rfid' => 'TAG-002']);
        $csv = $this->get('/watches/export')->assertOk()->streamedContent();
        $this->assertStringContainsString(',,TAG-002,24000.50', $csv);
    }

    public function test_viewers_can_sign_in_and_view_but_cannot_manage_inventory(): void
    {
        $viewer = User::factory()->create();
        $watch = Watch::create([
            'brand' => 'Tissot', 'name' => 'PRX', 'serial' => 'PRX-003',
            'rfid' => 'TAG-003', 'reseller_price' => '12000.00', 'status' => 'sold',
            'reserved_by' => 'Test Reservation', 'buyer_name' => 'Test Buyer', 'owner_name' => 'Private Owner', 'remarks' => 'Box included',
            'reference_number' => 'T137.407.11.041.00',
        ]);
        $url = '/watches/'.$watch->id;

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('signedIn', false)
            ->where('canManage', false)
            ->where('watches.0.name', 'PRX')
            ->missing('watches.0.serial')
            ->missing('watches.0.rfid')
            ->where('watches.0.reseller_price', '12000.00')
            ->missing('watches.0.reserved_by')
            ->missing('watches.0.buyer_name')
            ->missing('watches.0.owner_name')
            ->where('watches.0.remarks', 'Box included')
            ->where('watches.0.reference_number', 'T137.407.11.041.00')
        );
        $this->get('/watches/report')->assertRedirect('/login');
        $this->post('/login', ['email' => $viewer->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $viewer->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($viewer);
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('signedIn', true)
            ->where('canManage', false)
            ->where('watches.0.serial', 'PRX-003')
            ->missing('watches.0.reserved_by')
            ->missing('watches.0.buyer_name')
            ->missing('watches.0.owner_name')
            ->where('watches.0.remarks', 'Box included')
            ->where('watches.0.reference_number', 'T137.407.11.041.00')
        );
        $this->post('/watches')->assertForbidden();
        $this->patch($url)->assertForbidden();
        $this->patch($url.'/status')->assertForbidden();
        $this->get('/watches/export')->assertForbidden();
        $this->get('/watches/report')->assertForbidden();
        $this->postJson('/watches/catalog', ['watch_ids' => [$watch->id]])->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_catalog_exports_only_current_on_hand_selections(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $details = [
            'brand' => 'Tissot', 'name' => 'PRX', 'reseller_price' => '12000.00',
        ];
        $available = Watch::create([...$details, 'serial' => 'PRX-010', 'rfid' => 'TAG-010', 'status' => 'on_hand']);
        $reserved = Watch::create([...$details, 'serial' => 'PRX-011', 'rfid' => 'TAG-011', 'status' => 'reserved']);

        $this->postJson('/watches/catalog', ['watch_ids' => []])->assertUnprocessable()->assertJsonValidationErrors('watch_ids');
        $this->postJson('/watches/catalog', ['watch_ids' => [$available->id, $reserved->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('watch_ids');

        $date = now('Asia/Manila')->toDateString();
        $pdf = $this->postJson('/watches/catalog', ['watch_ids' => [$available->id]])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('reseller-catalog-'.$date.'.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }
}
