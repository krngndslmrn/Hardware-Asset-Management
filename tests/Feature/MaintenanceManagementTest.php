<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceWorkOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_operations_pages(): void
    {
        $this->get(route('maintenance-requests.index'))
            ->assertRedirect(route('login'));
        $this->get(route('maintenance-requests.create'))
            ->assertRedirect(route('login'));
    }

    public function test_maintenance_pages_show_assignment_schedule_status_and_history(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'name' => 'Repair Technician']);
        $asset = Asset::factory()->create(['name' => 'Site Generator']);
        $maintenanceRequest = MaintenanceRequest::factory()->create([
            'asset_id' => $asset->id,
            'title' => 'Generator stalls',
            'issue_description' => 'The generator stops under load.',
            'status' => 'in_progress',
        ]);
        MaintenanceWorkOrder::factory()->create([
            'maintenance_request_id' => $maintenanceRequest->id,
            'asset_id' => $asset->id,
            'assigned_to' => $staff->id,
            'status' => 'in_progress',
            'scheduled_for' => '2026-11-12',
        ]);

        $this->actingAs($staff)
            ->get(route('maintenance-requests.create'))
            ->assertOk()
            ->assertSee('Create Maintenance Request')
            ->assertSee('Equipment Name')
            ->assertSee('Problem / Description');

        $this->get(route('maintenance-requests.index'))
            ->assertOk()
            ->assertSee('Assigned Staff')
            ->assertSee('Maintenance Date')
            ->assertSee('Maintenance History')
            ->assertSee('Site Generator')
            ->assertSee('Repair Technician')
            ->assertSee('Nov 12, 2026')
            ->assertSee('Ongoing');
    }

    public function test_pending_status_filter_includes_submitted_and_approved_requests(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        MaintenanceRequest::factory()->create([
            'title' => 'Pending inspection',
            'status' => 'submitted',
        ]);
        MaintenanceRequest::factory()->create([
            'title' => 'Approved and awaiting schedule',
            'status' => 'approved',
        ]);
        MaintenanceRequest::factory()->create([
            'title' => 'Completed repair',
            'status' => 'completed',
        ]);

        $this->actingAs($staff)
            ->get(route('maintenance-requests.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Pending inspection')
            ->assertSee('Approved and awaiting schedule')
            ->assertDontSee('Completed repair');
    }

    public function test_signed_in_user_can_submit_a_request_for_a_registered_asset(): void
    {
        $requester = User::factory()->create(['role' => 'staff']);
        $asset = Asset::factory()->create(['name' => 'Conference laptop']);

        $this->actingAs($requester)
            ->post(route('maintenance-requests.store'), [
                'asset_id' => $asset->id,
                'title' => 'Laptop will not boot',
                'issue_description' => 'The power light comes on but the operating system does not start.',
                'priority' => 'high',
            ])
            ->assertRedirect();

        $maintenanceRequest = MaintenanceRequest::query()->firstOrFail();
        $this->assertDatabaseHas('maintenance_requests', [
            'id' => $maintenanceRequest->id,
            'asset_id' => $asset->id,
            'requested_by' => $requester->id,
            'status' => 'submitted',
            'priority' => 'high',
        ]);
        $this->assertDatabaseHas('maintenance_events', [
            'maintenance_request_id' => $maintenanceRequest->id,
            'event' => 'submitted',
            'status' => 'submitted',
        ]);

        $this->get(route('maintenance-requests.show', $maintenanceRequest))
            ->assertOk()
            ->assertSee('Conference laptop')
            ->assertSee('Laptop will not boot')
            ->assertSee('The power light comes on')
            ->assertSee('Maintenance history');
    }

    public function test_retired_assets_cannot_receive_service_requests(): void
    {
        $requester = User::factory()->create(['role' => 'staff']);
        $asset = Asset::factory()->create(['status' => 'retired']);

        $this->actingAs($requester)
            ->from(route('maintenance-requests.create'))
            ->post(route('maintenance-requests.store'), [
                'asset_id' => $asset->id,
                'title' => 'Retired equipment',
                'issue_description' => 'This asset should not be repaired.',
                'priority' => 'normal',
            ])
            ->assertRedirect(route('maintenance-requests.create'))
            ->assertSessionHasErrors([
                'asset_id' => 'A retired asset cannot receive a maintenance request.',
            ]);

        $this->assertDatabaseCount('maintenance_requests', 0);
    }

    public function test_manager_reviews_request_assigns_work_and_restores_asset_assignment_after_repair(): void
    {
        $requester = User::factory()->create(['role' => 'staff']);
        $manager = User::factory()->create(['role' => 'staff']);
        $technician = User::factory()->create(['role' => 'staff']);
        $asset = Asset::factory()->create([
            'status' => 'assigned',
            'condition' => 'fair',
            'assigned_to' => 'Morgan Chen',
            'department' => 'Design',
            'assignment_date' => '2025-01-15',
        ]);
        $this->actingAs($requester)
            ->post(route('maintenance-requests.store'), [
                'asset_id' => $asset->id,
                'title' => 'Replace laptop battery',
                'issue_description' => 'Battery no longer holds a charge.',
                'priority' => 'normal',
            ])
            ->assertRedirect();
        $maintenanceRequest = MaintenanceRequest::query()->firstOrFail();

        $this->actingAs($manager)
            ->post(route('maintenance-requests.review', $maintenanceRequest), [
                'decision' => 'approved',
                'review_notes' => 'Approved for repair.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Service request approved.');

        $this->post(route('maintenance-requests.work-order.store', $maintenanceRequest), [
            'assigned_to' => $technician->id,
            'scheduled_for' => '2026-11-12',
            'work_description' => 'Replace and test the battery.',
        ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Maintenance work order created and assigned.');

        $workOrder = MaintenanceWorkOrder::query()->firstOrFail();
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'maintenance',
            'assigned_to' => 'Morgan Chen',
            'department' => 'Design',
        ]);
        $this->assertDatabaseHas('maintenance_work_orders', [
            'id' => $workOrder->id,
            'maintenance_request_id' => $maintenanceRequest->id,
            'assigned_to' => $technician->id,
            'status' => 'open',
            'previous_asset_status' => 'assigned',
        ]);
        $this->assertSame('2026-11-12', $workOrder->refresh()->scheduled_for->toDateString());
        $this->assertDatabaseHas('asset_assignment_histories', [
            'asset_id' => $asset->id,
            'event' => 'maintenance_started',
            'previous_status' => 'assigned',
            'status' => 'maintenance',
        ]);

        $this->get(route('maintenance-work-orders.show', $workOrder))
            ->assertOk()
            ->assertSee('Replace and test the battery.');

        $this->patch(route('maintenance-work-orders.update', $workOrder), [
            'status' => 'in_progress',
        ])->assertRedirect();
        $this->patch(route('maintenance-work-orders.update', $workOrder), [
            'status' => 'completed',
            'resulting_condition' => 'good',
            'work_notes' => 'Installed a replacement battery and confirmed normal charging.',
        ])->assertRedirect()
            ->assertSessionHas('status', 'Maintenance work order updated.');

        $this->assertDatabaseHas('maintenance_work_orders', [
            'id' => $workOrder->id,
            'status' => 'completed',
            'resulting_condition' => 'good',
        ]);
        $this->assertDatabaseHas('maintenance_requests', [
            'id' => $maintenanceRequest->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'assigned',
            'condition' => 'good',
            'assigned_to' => 'Morgan Chen',
            'department' => 'Design',
        ]);
        $this->assertDatabaseHas('asset_assignment_histories', [
            'asset_id' => $asset->id,
            'event' => 'maintenance_completed',
            'status' => 'assigned',
            'condition' => 'good',
        ]);
        $this->assertDatabaseHas('maintenance_events', [
            'maintenance_work_order_id' => $workOrder->id,
            'event' => 'work_completed',
            'status' => 'completed',
        ]);
    }

    public function test_admin_accounts_cannot_be_assigned_to_maintenance_work_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $maintenanceRequest = MaintenanceRequest::factory()->create([
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->from(route('maintenance-requests.show', $maintenanceRequest))
            ->post(route('maintenance-requests.work-order.store', $maintenanceRequest), [
                'assigned_to' => $admin->id,
                'scheduled_for' => '2026-11-12',
                'work_description' => 'Inspect and repair the equipment.',
            ])
            ->assertRedirect(route('maintenance-requests.show', $maintenanceRequest))
            ->assertSessionHasErrors('assigned_to');

        $this->assertDatabaseCount('maintenance_work_orders', 0);
    }

    public function test_maintenance_work_orders_require_a_scheduled_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $maintenanceRequest = MaintenanceRequest::factory()->create([
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->from(route('maintenance-requests.show', $maintenanceRequest))
            ->post(route('maintenance-requests.work-order.store', $maintenanceRequest), [
                'assigned_to' => $staff->id,
                'work_description' => 'Inspect and repair the equipment.',
            ])
            ->assertRedirect(route('maintenance-requests.show', $maintenanceRequest))
            ->assertSessionHasErrors('scheduled_for');

        $this->assertDatabaseCount('maintenance_work_orders', 0);
    }

    public function test_damaged_asset_stays_in_maintenance_and_is_unassigned_after_work(): void
    {
        $manager = User::factory()->create(['role' => 'admin']);
        $technician = User::factory()->create(['role' => 'staff']);
        $asset = Asset::factory()->create([
            'status' => 'assigned',
            'assigned_to' => 'Taylor Reed',
            'department' => 'Finance',
        ]);
        $maintenanceRequest = MaintenanceRequest::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'approved',
        ]);

        $this->actingAs($manager)
            ->post(route('maintenance-requests.work-order.store', $maintenanceRequest), [
                'assigned_to' => $technician->id,
                'scheduled_for' => '2026-11-12',
                'work_description' => 'Inspect the damaged device.',
            ])->assertRedirect();
        $workOrder = MaintenanceWorkOrder::query()->firstOrFail();
        $this->patch(route('maintenance-work-orders.update', $workOrder), ['status' => 'in_progress'])
            ->assertRedirect();
        $this->patch(route('maintenance-work-orders.update', $workOrder), [
            'status' => 'completed',
            'resulting_condition' => 'damaged',
            'work_notes' => 'Further repair is required.',
        ])->assertRedirect();

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'maintenance',
            'condition' => 'damaged',
            'assigned_to' => null,
            'department' => null,
        ]);
    }

    public function test_cancelling_an_open_work_order_restores_the_original_asset_state(): void
    {
        $manager = User::factory()->create(['role' => 'admin']);
        $technician = User::factory()->create(['role' => 'staff']);
        $asset = Asset::factory()->create(['status' => 'available', 'condition' => 'fair']);
        $maintenanceRequest = MaintenanceRequest::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'approved',
        ]);
        $this->actingAs($manager)
            ->post(route('maintenance-requests.work-order.store', $maintenanceRequest), [
                'assigned_to' => $technician->id,
                'scheduled_for' => '2026-11-12',
                'work_description' => 'Inspect the workstation.',
            ])->assertRedirect();
        $workOrder = MaintenanceWorkOrder::query()->firstOrFail();

        $this->patch(route('maintenance-work-orders.update', $workOrder), [
            'status' => 'cancelled',
            'work_notes' => 'Request withdrawn before repair started.',
        ])->assertRedirect();

        $this->assertDatabaseHas('maintenance_requests', [
            'id' => $maintenanceRequest->id,
            'status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'available',
            'condition' => 'fair',
        ]);
    }

    public function test_staff_can_review_a_request_and_create_a_work_order(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $requester = User::factory()->create(['role' => 'staff']);
        $maintenanceRequest = MaintenanceRequest::factory()
            ->for($requester, 'requester')
            ->create();

        $this->actingAs($staff)
            ->post(route('maintenance-requests.review', $maintenanceRequest), [
                'decision' => 'approved',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Service request approved.');

        $this->post(route('maintenance-requests.work-order.store', $maintenanceRequest), [
            'assigned_to' => $staff->id,
            'scheduled_for' => '2026-11-12',
            'work_description' => 'Repair the asset.',
        ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Maintenance work order created and assigned.');

        $this->assertDatabaseHas('maintenance_requests', [
            'id' => $maintenanceRequest->id,
            'status' => 'in_progress',
        ]);
        $this->assertDatabaseHas('maintenance_work_orders', [
            'maintenance_request_id' => $maintenanceRequest->id,
            'assigned_to' => $staff->id,
            'status' => 'open',
        ]);
    }

    public function test_staff_cannot_approve_their_own_service_request(): void
    {
        $manager = User::factory()->create(['role' => 'staff']);
        $maintenanceRequest = MaintenanceRequest::factory()
            ->for($manager, 'requester')
            ->create();

        $this->actingAs($manager)
            ->from(route('maintenance-requests.show', $maintenanceRequest))
            ->post(route('maintenance-requests.review', $maintenanceRequest), [
                'decision' => 'approved',
            ])
            ->assertRedirect(route('maintenance-requests.show', $maintenanceRequest))
            ->assertSessionHasErrors([
                'decision' => 'You cannot review your own service request.',
            ]);

        $this->assertDatabaseHas('maintenance_requests', [
            'id' => $maintenanceRequest->id,
            'status' => 'submitted',
            'reviewed_by' => null,
        ]);
    }

    public function test_asset_cannot_receive_a_second_active_work_order(): void
    {
        $manager = User::factory()->create(['role' => 'admin']);
        $technician = User::factory()->create(['role' => 'staff']);
        $asset = Asset::factory()->create();
        $firstRequest = MaintenanceRequest::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'approved',
        ]);
        $secondRequest = MaintenanceRequest::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'approved',
        ]);
        $this->actingAs($manager)
            ->post(route('maintenance-requests.work-order.store', $firstRequest), [
                'assigned_to' => $technician->id,
                'scheduled_for' => '2026-11-12',
                'work_description' => 'Repair the asset.',
            ])->assertRedirect();

        $this->from(route('maintenance-requests.show', $secondRequest))
            ->post(route('maintenance-requests.work-order.store', $secondRequest), [
                'assigned_to' => $technician->id,
                'scheduled_for' => '2026-11-12',
                'work_description' => 'Investigate the same asset.',
            ])
            ->assertRedirect(route('maintenance-requests.show', $secondRequest))
            ->assertSessionHasErrors([
                'assigned_to' => 'This asset already has an active maintenance work order.',
            ]);

        $this->assertDatabaseCount('maintenance_work_orders', 1);
        $this->assertDatabaseHas('maintenance_requests', [
            'id' => $secondRequest->id,
            'status' => 'approved',
        ]);
    }

    public function test_work_order_completion_requires_notes_and_a_valid_condition(): void
    {
        $manager = User::factory()->create(['role' => 'admin']);
        $technician = User::factory()->create(['role' => 'staff']);
        $maintenanceRequest = MaintenanceRequest::factory()->create(['status' => 'approved']);
        $this->actingAs($manager)
            ->post(route('maintenance-requests.work-order.store', $maintenanceRequest), [
                'assigned_to' => $technician->id,
                'scheduled_for' => '2026-11-12',
                'work_description' => 'Test the workstation.',
            ])->assertRedirect();
        $workOrder = MaintenanceWorkOrder::query()->firstOrFail();
        $this->patch(route('maintenance-work-orders.update', $workOrder), ['status' => 'in_progress'])
            ->assertRedirect();

        $this->from(route('maintenance-work-orders.show', $workOrder))
            ->patch(route('maintenance-work-orders.update', $workOrder), [
                'status' => 'completed',
            ])
            ->assertRedirect(route('maintenance-work-orders.show', $workOrder))
            ->assertSessionHasErrors(['work_notes', 'resulting_condition']);

        $this->assertDatabaseHas('maintenance_work_orders', [
            'id' => $workOrder->id,
            'status' => 'in_progress',
        ]);
    }
}
