<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignmentHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_assign_return_or_update_asset_condition(): void
    {
        $asset = $this->createAsset();

        $this->post(route('assets.assign', $asset))
            ->assertRedirect(route('login'));

        $this->post(route('assets.return', $asset))
            ->assertRedirect(route('login'));

        $this->patch(route('assets.condition.update', $asset))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'available',
        ]);
        $this->assertDatabaseCount('asset_assignment_histories', 0);
    }

    public function test_staff_can_assign_assets_and_change_their_condition(): void
    {
        $asset = $this->createAsset();
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff);

        $this->post(route('assets.assign', $asset), [
            'assignment_type' => 'employee',
            'assignee' => 'Alex Rivera',
            'assignment_date' => '2026-11-01',
        ])->assertRedirect(route('assets.show', $asset));

        $this->patch(route('assets.condition.update', $asset), [
            'condition' => 'fair',
        ])->assertRedirect(route('assets.show', $asset));

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'condition' => 'fair',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
        ]);
    }

    public function test_asset_details_show_workflow_forms_to_an_authorized_manager(): void
    {
        $asset = $this->createAsset();
        $this->assetManager();

        $this->get(route('assets.show', $asset))
            ->assertOk()
            ->assertSee('Assign asset')
            ->assertSee('Confirm assignment')
            ->assertSee('Update condition and availability')
            ->assertSee('Save condition and status')
            ->assertSee('assignment_type')
            ->assertSee('assignment_date');
    }

    public function test_available_asset_can_be_assigned_to_an_employee_with_a_date_and_actor(): void
    {
        $asset = $this->createAsset();
        $manager = $this->assetManager();

        $this->post(route('assets.assign', $asset), [
            'assignment_type' => 'employee',
            'assignee' => 'Alex Rivera',
            'assignment_date' => '2026-11-01',
        ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHas('success', 'Asset assigned successfully.');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'department' => null,
            'assignment_date' => '2026-11-01',
        ]);
        $this->assertDatabaseHas('asset_assignment_histories', [
            'asset_id' => $asset->id,
            'event' => 'assigned',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'department' => null,
            'assignment_date' => '2026-11-01 00:00:00',
            'performed_by' => $manager->id,
        ]);
    }

    public function test_available_asset_can_be_assigned_to_a_department(): void
    {
        $asset = $this->createAsset();
        $this->assetManager();

        $this->post(route('assets.assign', $asset), [
            'assignment_type' => 'department',
            'assignee' => 'Finance',
            'assignment_date' => '2026-11-02',
        ])->assertRedirect(route('assets.show', $asset));

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'assigned',
            'assigned_to' => null,
            'department' => 'Finance',
            'assignment_date' => '2026-11-02',
        ]);
    }

    public function test_already_assigned_asset_cannot_be_assigned_again(): void
    {
        $asset = $this->createAsset([
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'assignment_date' => '2026-10-25 00:00:00',
        ]);
        $this->assetManager();

        $this->from(route('assets.show', $asset))
            ->post(route('assets.assign', $asset), [
                'assignment_type' => 'employee',
                'assignee' => 'Morgan Lee',
                'assignment_date' => '2026-11-02',
            ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasErrors('asset');

        $this->assertDatabaseCount('asset_assignment_histories', 0);
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'assigned_to' => 'Alex Rivera',
            'assignment_date' => '2026-10-25 00:00:00',
        ]);
    }

    public function test_damaged_asset_cannot_be_assigned(): void
    {
        $asset = $this->createAsset([
            'condition' => 'damaged',
            'status' => 'maintenance',
        ]);
        $this->assetManager();

        $this->from(route('assets.show', $asset))
            ->post(route('assets.assign', $asset), [
                'assignment_type' => 'employee',
                'assignee' => 'Alex Rivera',
                'assignment_date' => '2026-11-02',
            ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasErrors('asset');

        $this->assertDatabaseCount('asset_assignment_histories', 0);
    }

    public function test_assignment_date_cannot_be_in_the_future(): void
    {
        $asset = $this->createAsset();
        $this->assetManager();
        $this->travelTo('2026-11-03 12:00:00');

        $this->from(route('assets.show', $asset))
            ->post(route('assets.assign', $asset), [
                'assignment_type' => 'employee',
                'assignee' => 'Alex Rivera',
                'assignment_date' => '2026-11-04',
            ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasErrors('assignment_date');

        $this->assertDatabaseCount('asset_assignment_histories', 0);
    }

    public function test_assigned_asset_can_be_returned_and_assignment_fields_are_cleared(): void
    {
        $asset = $this->createAsset([
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'assignment_date' => '2026-10-25',
        ]);
        $manager = $this->assetManager();
        $this->travelTo('2026-11-03 12:00:00');

        $this->post(route('assets.return', $asset), [
            'return_status' => 'available',
        ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHas('success', 'Asset returned successfully.');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'available',
            'assigned_to' => null,
            'department' => null,
            'assignment_date' => null,
        ]);

        $history = AssetAssignmentHistory::query()->where('event', 'returned')->firstOrFail();
        $this->assertSame('2026-10-25', $history->assignment_date->toDateString());
        $this->assertSame('Alex Rivera', $history->previous_assigned_to);
        $this->assertSame('available', $history->status);
        $this->assertSame($manager->id, $history->performed_by);
        $this->assertNotNull($history->returned_at);
    }

    public function test_damaged_asset_cannot_be_returned_as_available(): void
    {
        $asset = $this->createAsset([
            'condition' => 'damaged',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'assignment_date' => '2026-10-25',
        ]);
        $this->assetManager();

        $this->from(route('assets.show', $asset))
            ->post(route('assets.return', $asset), [
                'return_status' => 'available',
            ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasErrors('return_status');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
        ]);
        $this->assertDatabaseCount('asset_assignment_histories', 0);
    }

    public function test_damaged_asset_can_only_be_returned_to_maintenance_or_retired(): void
    {
        $asset = $this->createAsset([
            'condition' => 'damaged',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'assignment_date' => '2026-10-25',
        ]);
        $this->assetManager();

        $this->post(route('assets.return', $asset), [
            'return_status' => 'maintenance',
        ])->assertRedirect(route('assets.show', $asset));

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'maintenance',
            'assigned_to' => null,
            'department' => null,
        ]);
        $this->assertDatabaseHas('asset_assignment_histories', [
            'asset_id' => $asset->id,
            'event' => 'returned',
            'status' => 'maintenance',
        ]);
    }

    public function test_condition_and_status_changes_are_recorded_in_history(): void
    {
        $asset = $this->createAsset();
        $manager = $this->assetManager();

        $this->patch(route('assets.condition.update', $asset), [
            'condition' => 'damaged',
            'status' => 'maintenance',
        ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHas('success', 'Asset condition and availability updated successfully.');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'condition' => 'damaged',
            'status' => 'maintenance',
        ]);
        $this->assertDatabaseHas('asset_assignment_histories', [
            'asset_id' => $asset->id,
            'event' => 'status_updated',
            'previous_condition' => 'good',
            'condition' => 'damaged',
            'previous_status' => 'available',
            'status' => 'maintenance',
            'performed_by' => $manager->id,
        ]);
    }

    public function test_damaged_asset_cannot_be_set_to_available(): void
    {
        $asset = $this->createAsset([
            'condition' => 'damaged',
            'status' => 'maintenance',
        ]);
        $this->assetManager();

        $this->from(route('assets.show', $asset))
            ->patch(route('assets.condition.update', $asset), [
                'condition' => 'damaged',
                'status' => 'available',
            ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'condition' => 'damaged',
            'status' => 'maintenance',
        ]);
        $this->assertDatabaseCount('asset_assignment_histories', 0);
    }

    public function test_assigned_status_cannot_be_changed_without_returning_the_asset(): void
    {
        $asset = $this->createAsset([
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'assignment_date' => '2026-10-25',
        ]);
        $this->assetManager();

        $this->from(route('assets.show', $asset))
            ->patch(route('assets.condition.update', $asset), [
                'condition' => 'fair',
                'status' => 'available',
            ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'condition' => 'good',
        ]);
    }

    public function test_retired_asset_cannot_be_reactivated_or_assigned(): void
    {
        $asset = $this->createAsset(['status' => 'retired']);
        $this->assetManager();

        $this->from(route('assets.show', $asset))
            ->patch(route('assets.condition.update', $asset), [
                'condition' => 'good',
                'status' => 'available',
            ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasErrors('status');

        $this->post(route('assets.assign', $asset), [
            'assignment_type' => 'employee',
            'assignee' => 'Alex Rivera',
            'assignment_date' => '2026-11-03',
        ])->assertSessionHasErrors('asset');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'retired',
        ]);
        $this->assertDatabaseCount('asset_assignment_histories', 0);
    }

    public function test_assigned_asset_cannot_be_deleted_before_it_is_returned(): void
    {
        $asset = $this->createAsset([
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'assignment_date' => '2026-10-25',
        ]);
        $asset->assignmentHistories()->create([
            'event' => 'assigned',
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
            'assignment_date' => '2026-10-25',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->delete(route('assets.destroy', $asset))
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHasErrors('asset');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'assigned',
            'assigned_to' => 'Alex Rivera',
        ]);
        $this->assertDatabaseCount('asset_assignment_histories', 1);
    }

    public function test_noop_condition_update_does_not_create_a_history_record(): void
    {
        $asset = $this->createAsset();
        $this->assetManager();

        $this->patch(route('assets.condition.update', $asset), [
            'condition' => 'good',
            'status' => 'available',
        ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHas('success', 'No condition or availability changes were needed.');

        $this->assertDatabaseCount('asset_assignment_histories', 0);
    }

    private function createAsset(array $overrides = []): Asset
    {
        return Asset::create(array_merge([
            'name' => 'Office Laptop',
            'asset_type' => 'Laptop',
            'condition' => 'good',
            'status' => 'available',
        ], $overrides));
    }

    private function assetManager(): User
    {
        $manager = User::factory()->create(['role' => 'staff']);
        $this->actingAs($manager);

        return $manager;
    }
}
