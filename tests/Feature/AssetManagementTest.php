<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssetManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    public function test_asset_records_can_be_searched(): void
    {
        Asset::create([
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'serial_number' => 'LAP-1001',
            'condition' => 'good',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'department' => 'Finance',
        ]);
        Asset::create([
            'name' => 'Meeting Room Display',
            'asset_type' => 'Monitor',
            'serial_number' => 'MON-2001',
            'condition' => 'excellent',
            'status' => 'available',
        ]);

        $this->get(route('assets.index', ['search' => 'Alex Rivera']))
            ->assertOk()
            ->assertViewHas('assets', function ($assets): bool {
                return $assets->pluck('name')->all() === ['Office Laptop'];
            });
    }

    public function test_asset_records_can_be_searched_by_asset_id_and_serial_number(): void
    {
        $asset = Asset::create([
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'serial_number' => 'LAP-1001',
            'condition' => 'good',
            'status' => 'available',
        ]);

        $this->get(route('assets.index', ['search' => 'HA-'.str_pad((string) $asset->id, 6, '0', STR_PAD_LEFT)]))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('id')->all() === [$asset->id]);

        $this->get(route('assets.index', ['search' => 'LAP-1001']))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('id')->all() === [$asset->id]);
    }

    public function test_asset_records_can_be_filtered_by_type_condition_status_and_department(): void
    {
        $matchingAsset = Asset::create([
            'name' => 'Finance Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'assigned',
            'department' => 'Finance',
        ]);
        Asset::create([
            'name' => 'IT Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'assigned',
            'department' => 'IT',
        ]);
        Asset::create([
            'name' => 'Finance Monitor',
            'asset_type' => 'Monitor',
            'condition' => 'good',
            'status' => 'assigned',
            'department' => 'Finance',
        ]);
        $unassignedAsset = Asset::create([
            'name' => 'Unassigned Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'available',
        ]);
        $damagedAsset = Asset::create([
            'name' => 'Damaged Server',
            'asset_type' => 'Server',
            'condition' => 'damaged',
            'status' => 'maintenance',
            'department' => 'Repairs',
        ]);
        $retiredAsset = Asset::create([
            'name' => 'Retired Projector',
            'asset_type' => 'Projector',
            'condition' => 'fair',
            'status' => 'retired',
            'department' => 'Archive',
        ]);

        $this->get(route('assets.index', [
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'assigned',
            'department' => 'department:'.base64_encode('Finance'),
        ]))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('id')->all() === [$matchingAsset->id]);

        $this->get(route('assets.index', ['department' => '__unassigned__']))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('id')->all() === [$unassignedAsset->id]);

        $this->get(route('assets.index', ['condition' => 'damaged']))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('id')->all() === [$damagedAsset->id]);

        $this->get(route('assets.index', ['status' => 'retired']))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('id')->all() === [$retiredAsset->id]);

        $this->get(route('assets.index', ['status' => 'unavailable']))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('id')->all() === [$damagedAsset->id, $retiredAsset->id]);
    }

    public function test_asset_records_can_be_sorted_by_name_date_and_status(): void
    {
        $olderAsset = Asset::create([
            'name' => 'Zulu Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'assigned',
        ]);
        $newerAsset = Asset::create([
            'name' => 'Alpha Monitor',
            'asset_type' => 'Monitor',
            'condition' => 'good',
            'status' => 'available',
        ]);
        DB::table('assets')->where('id', $olderAsset->id)->update(['created_at' => '2026-01-01 00:00:00']);
        DB::table('assets')->where('id', $newerAsset->id)->update(['created_at' => '2026-02-01 00:00:00']);

        $this->get(route('assets.index', ['sort' => 'name_desc']))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('name')->all() === ['Zulu Laptop', 'Alpha Monitor']);

        $this->get(route('assets.index', ['sort' => 'newest']))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('id')->all() === [$newerAsset->id, $olderAsset->id]);

        $this->get(route('assets.index', ['sort' => 'status_asc']))
            ->assertOk()
            ->assertViewHas('assets', fn ($assets): bool => $assets->pluck('status')->all() === ['assigned', 'available']);
    }

    public function test_asset_record_details_show_all_fields_and_separate_assignment_and_status_history(): void
    {
        $this->post(route('assets.store'), [
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'serial_number' => 'LAP-1001',
            'model' => 'Latitude 5420',
            'manufacturer' => 'Dell',
            'purchase_date' => '2026-01-15',
            'purchase_value' => '1500.00',
            'purchase_value_is_estimated' => '1',
            'condition' => 'good',
            'status' => 'assigned',
            'assigned_to' => 'Untrusted direct assignment',
            'location' => 'Manila office',
            'notes' => 'Three-year warranty',
        ])->assertRedirect(route('assets.index'));

        $asset = Asset::query()->firstOrFail();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('assets.assign', $asset), [
                'assignment_type' => 'employee',
                'assignee' => 'Alex Rivera',
                'assignment_date' => '2026-10-30',
            ])->assertRedirect(route('assets.show', $asset));

        $this->patch(route('assets.condition.update', $asset), [
            'condition' => 'fair',
        ])->assertRedirect(route('assets.show', $asset));

        $this->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('HA-000001')
            ->assertSee('LAP-1001')
            ->assertSee('Latitude 5420')
            ->assertSee('Dell')
            ->assertSee('Manila office')
            ->assertSee('Jan 15, 2026')
            ->assertSee('Three-year warranty')
            ->assertSee('Assignment history')
            ->assertSee('Status history')
            ->assertSee('Asset registered')
            ->assertSee('Asset assigned')
            ->assertSee('Condition updated')
            ->assertSee('1,500.00')
            ->assertSee('Estimated')
            ->assertViewHas('assignmentHistories', fn ($histories): bool => $histories->getCollection()->pluck('event')->all() === ['assigned'])
            ->assertViewHas('statusHistories', fn ($histories): bool => $histories->getCollection()->pluck('event')->all() === ['condition_updated', 'registered'])
            ->assertSee('Alex Rivera')
            ->assertSee('Assignment date');
    }

    public function test_assignment_changes_are_recorded_in_asset_history(): void
    {
        $asset = Asset::create([
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'available',
        ]);
        $manager = User::factory()->create(['role' => 'admin']);

        $this->actingAs($manager)
            ->post(route('assets.assign', $asset), [
                'assignment_type' => 'employee',
                'assignee' => 'Alex Rivera',
                'assignment_date' => '2026-10-30',
            ])->assertRedirect(route('assets.show', $asset));

        $this->post(route('assets.return', $asset), [
            'return_status' => 'available',
        ])->assertRedirect(route('assets.show', $asset));

        $this->assertDatabaseCount('asset_assignment_histories', 2);
        $this->assertDatabaseHas('asset_assignment_histories', [
            'asset_id' => $asset->id,
            'event' => 'returned',
            'previous_status' => 'assigned',
            'previous_assigned_to' => 'Alex Rivera',
            'status' => 'available',
            'assignment_date' => '2026-10-30 00:00:00',
            'performed_by' => $manager->id,
        ]);

        $this->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('Asset returned')
            ->assertSee('Alex Rivera');
    }

    public function test_updating_other_asset_fields_does_not_create_assignment_history(): void
    {
        $asset = Asset::create([
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'department' => 'Finance',
        ]);
        $asset->assignmentHistories()->create([
            'event' => 'registered',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'department' => 'Finance',
        ]);

        $this->put(route('assets.update', $asset), [
            'name' => 'Updated Office Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'department' => 'Finance',
            'purchase_value' => '2500.00',
        ])->assertRedirect(route('assets.index'));

        $this->assertDatabaseCount('asset_assignment_histories', 1);
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Updated Office Laptop',
        ]);
    }

    public function test_asset_details_escape_untrusted_names_and_notes(): void
    {
        $name = '<script>alert("asset")</script>';
        $notes = '<img src=x onerror=alert(1)>';
        $asset = Asset::create([
            'name' => $name,
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'available',
            'notes' => $notes,
        ]);

        $this->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee($name)
            ->assertSee($notes)
            ->assertDontSee($name, false)
            ->assertDontSee($notes, false);
    }

    public function test_deleting_an_asset_also_removes_its_assignment_history(): void
    {
        $asset = Asset::create([
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'available',
        ]);
        $asset->assignmentHistories()->create([
            'event' => 'registered',
            'status' => 'available',
        ]);

        $this->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('Permanently delete Office Laptop and its assignment history? This cannot be undone.');

        $this->delete(route('assets.destroy', $asset))
            ->assertRedirect(route('assets.index'))
            ->assertSessionHas('success', 'Asset record removed successfully.');

        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
        $this->assertDatabaseCount('asset_assignment_histories', 0);
    }

    public function test_invalid_sort_fields_are_rejected_instead_of_used_as_sql_identifiers(): void
    {
        $this->from(route('assets.index'))
            ->get(route('assets.index', ['sort' => 'name desc; DROP TABLE assets']))
            ->assertRedirect(route('assets.index'))
            ->assertSessionHasErrors('sort');

        $this->assertDatabaseCount('assets', 0);
    }

    public function test_asset_inventory_displays_hardware_fields_and_actions(): void
    {
        $asset = Asset::create([
            'name' => 'Concrete Mixer',
            'asset_type' => 'Heavy Equipment',
            'condition' => 'good',
            'status' => 'available',
            'location' => 'Main Warehouse',
        ]);

        $this->get(route('assets.index'))
            ->assertOk()
            ->assertSee('Hardware & Asset Management')
            ->assertSee('Add New Hardware / Equipment')
            ->assertSee('Asset ID')
            ->assertSee('Equipment Name')
            ->assertSee('Category')
            ->assertSee('Condition')
            ->assertSee('Location')
            ->assertSee('Availability')
            ->assertSee('Concrete Mixer')
            ->assertSee('HA-'.str_pad((string) $asset->id, 6, '0', STR_PAD_LEFT))
            ->assertSee('Heavy Equipment')
            ->assertSee('Main Warehouse')
            ->assertSee('Available')
            ->assertSee('assets/'.$asset->id)
            ->assertSee('assets/'.$asset->id.'/edit')
            ->assertSee('assets/'.$asset->id)
            ->assertSee(route('assets.index', ['status' => 'unavailable']));
    }

    public function test_empty_asset_inventory_shows_an_add_equipment_action(): void
    {
        $this->get(route('assets.index'))
            ->assertOk()
            ->assertSee('No hardware or equipment registered yet')
            ->assertSee('Add New Hardware / Equipment')
            ->assertDontSee('Asset condition')
            ->assertDontSee('Department distribution');
    }

    public function test_asset_inventory_paginates_equipment_records(): void
    {
        for ($assetNumber = 1; $assetNumber <= 16; $assetNumber++) {
            Asset::create([
                'name' => "Equipment {$assetNumber}",
                'asset_type' => 'Laptop',
                'condition' => 'good',
                'status' => 'available',
            ]);
        }

        $this->get(route('assets.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertViewHas('assets', function ($assets): bool {
                return $assets->count() === 15 && $assets->total() === 16;
            })
            ->assertSee('Equipment 1')
            ->assertDontSee('Equipment 16')
            ->assertSee(route('assets.index', ['sort' => 'oldest', 'page' => 2]));
    }

    public function test_staff_can_view_and_edit_assets_but_cannot_delete_them_from_the_list(): void
    {
        $asset = Asset::create([
            'name' => 'Portable Generator',
            'asset_type' => 'Power Equipment',
            'condition' => 'good',
            'status' => 'available',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->get(route('assets.index'))
            ->assertOk()
            ->assertSee('View')
            ->assertSee('Edit')
            ->assertSee('assets/'.$asset->id.'/edit')
            ->assertDontSee('Delete');
    }

    public function test_registration_sets_damaged_assets_to_maintenance(): void
    {
        $this->post(route('assets.store'), [
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'purchase_value' => '500.00',
            'condition' => 'damaged',
        ])->assertRedirect(route('assets.index'));

        $this->assertDatabaseHas('assets', [
            'name' => 'Office Laptop',
            'condition' => 'damaged',
            'status' => 'maintenance',
            'assigned_to' => null,
            'department' => null,
        ]);
    }

    public function test_registration_requires_name_type_and_condition(): void
    {
        $this->followingRedirects()
            ->from(route('assets.create'))
            ->post(route('assets.store'), [])
            ->assertOk()
            ->assertSee('Please check the information you entered.')
            ->assertSee('Enter an asset name.')
            ->assertSee('Enter an asset type.')
            ->assertSee('Choose an asset condition.')
            ->assertSee('The purchase value field is required.');

        $this->assertDatabaseCount('assets', 0);
    }

    public function test_registration_saves_asset_details_and_displays_generated_asset_id(): void
    {
        $response = $this->post(route('assets.store'), [
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'serial_number' => 'LAP-1001',
            'model' => 'Latitude 5420',
            'manufacturer' => 'Dell',
            'purchase_date' => '2026-01-15',
            'purchase_value' => '1500.00',
            'condition' => 'good',
            'location' => 'Manila office',
            'notes' => 'Three-year warranty',
        ]);

        $response
            ->assertRedirect(route('assets.index'))
            ->assertSessionHas('success', 'Hardware asset added successfully.');

        $this->assertDatabaseHas('assets', [
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'serial_number' => 'LAP-1001',
            'model' => 'Latitude 5420',
            'manufacturer' => 'Dell',
            'purchase_date' => '2026-01-15 00:00:00',
            'purchase_value' => 1500,
            'purchase_value_is_estimated' => false,
            'condition' => 'good',
            'status' => 'available',
            'assigned_to' => null,
            'department' => null,
            'location' => 'Manila office',
            'notes' => 'Three-year warranty',
        ]);

        $asset = Asset::query()->firstOrFail();

        $this->get(route('assets.edit', $asset))
            ->assertOk()
            ->assertSee('HA-000001');
    }

    public function test_registration_rejects_a_duplicate_serial_number(): void
    {
        Asset::create([
            'name' => 'Existing Laptop',
            'asset_type' => 'Laptop',
            'serial_number' => 'LAP-1001',
            'condition' => 'good',
            'purchase_value' => '2000.00',
            'status' => 'available',
        ]);

        $this->followingRedirects()
            ->from(route('assets.create'))
            ->post(route('assets.store'), [
                'name' => 'Second Laptop',
                'asset_type' => 'Laptop',
                'serial_number' => 'LAP-1001',
                'condition' => 'good',
            ])
            ->assertOk()
            ->assertSee('This serial number is already assigned to another asset.');

        $this->assertDatabaseCount('assets', 1);
    }

    public function test_update_allows_an_asset_to_keep_its_own_serial_number(): void
    {
        $asset = Asset::create([
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'serial_number' => 'LAP-1001',
            'condition' => 'good',
            'status' => 'available',
        ]);
        $this->put(route('assets.update', $asset), [
            'name' => 'Office Laptop Updated',
            'asset_type' => 'Laptop',
            'serial_number' => 'LAP-1001',
            'purchase_value' => '2000.00',
            'condition' => 'good',
            'status' => 'available',
        ])
            ->assertRedirect(route('assets.index'))
            ->assertSessionHas('success', 'Asset information updated successfully.');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Office Laptop Updated',
            'serial_number' => 'LAP-1001',
        ]);

    }

    public function test_update_rejects_another_assets_serial_number(): void
    {
        $asset = Asset::create([
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'serial_number' => 'LAP-1001',
            'condition' => 'good',
            'status' => 'available',
        ]);
        Asset::create([
            'name' => 'Meeting Room Display',
            'asset_type' => 'Monitor',
            'serial_number' => 'MON-2001',
            'condition' => 'excellent',
            'status' => 'available',
        ]);

        $this->from(route('assets.edit', $asset))
            ->put(route('assets.update', $asset), [
                'name' => 'Office Laptop',
                'asset_type' => 'Laptop',
                'serial_number' => 'MON-2001',
            ])
            ->assertRedirect(route('assets.edit', $asset))
            ->assertSessionHasErrors([
                'serial_number' => 'This serial number is already assigned to another asset.',
            ]);

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'serial_number' => 'LAP-1001',
        ]);
    }

    public function test_asset_edits_cannot_bypass_the_return_workflow(): void
    {
        $asset = Asset::create([
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'department' => 'Finance',
        ]);

        $this->put(route('assets.update', $asset), [
            'name' => 'Updated Office Laptop',
            'asset_type' => $asset->asset_type,
            'purchase_value' => '2000.00',
            'status' => 'available',
        ])->assertRedirect(route('assets.index'));

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Updated Office Laptop',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'department' => 'Finance',
        ]);
    }
}
