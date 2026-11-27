<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_procurement_pages(): void
    {
        $this->get(route('purchase-requests.index'))
            ->assertRedirect(route('login'));
        $this->get(route('suppliers.index'))
            ->assertRedirect(route('login'));
        $this->get(route('purchase-orders.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_submit_a_purchase_request_with_multiple_items(): void
    {
        $requester = User::factory()->create(['role' => 'staff']);
        $unrelatedUser = User::factory()->create(['role' => 'admin']);
        $this->actingAs($requester);

        $response = $this->post(route('purchase-requests.store'), [
            'title' => 'IT equipment refresh',
            'purpose' => 'Replace equipment used by the design team.',
            'status' => 'approved',
            'requested_by' => $unrelatedUser->id,
            'items' => [
                [
                    'name' => 'Laptop',
                    'description' => '16GB memory',
                    'quantity' => 2,
                    'unit' => 'unit',
                    'estimated_unit_price' => '1200.00',
                ],
                [
                    'name' => 'Docking station',
                    'description' => null,
                    'quantity' => 2,
                    'unit' => 'unit',
                    'estimated_unit_price' => null,
                ],
            ],
        ]);

        $purchaseRequest = PurchaseRequest::query()->with('items')->firstOrFail();
        $response->assertRedirect(route('purchase-requests.show', $purchaseRequest))
            ->assertSessionHas('status', 'Purchase request submitted for review.');
        $this->assertDatabaseHas('purchase_requests', [
            'id' => $purchaseRequest->id,
            'title' => 'IT equipment refresh',
            'status' => 'submitted',
            'requested_by' => $requester->id,
        ]);
        $this->assertDatabaseCount('purchase_request_items', 2);
        $this->assertDatabaseHas('purchase_request_events', [
            'purchase_request_id' => $purchaseRequest->id,
            'performed_by' => $requester->id,
            'event' => 'submitted',
            'status' => 'submitted',
        ]);

        $this->get(route('purchase-requests.show', $purchaseRequest))
            ->assertOk()
            ->assertSee('Laptop')
            ->assertSee('Docking station');
        $this->get(route('purchase-requests.index'))
            ->assertOk()
            ->assertSee($purchaseRequest->request_number)
            ->assertSee('IT equipment refresh');
    }

    public function test_purchase_request_list_shows_items_estimated_cost_supplier_and_approval_status(): void
    {
        $requester = User::factory()->create(['role' => 'staff']);
        $pendingRequest = PurchaseRequest::factory()->for($requester, 'requester')->create([
            'title' => 'Concrete supplies',
            'status' => 'submitted',
        ]);
        $pendingRequest->items()->create([
            'name' => 'Cement bags',
            'quantity' => 4,
            'unit' => 'bag',
            'estimated_unit_price' => '12.50',
        ]);
        $pendingRequest->items()->create([
            'name' => 'Gravel',
            'quantity' => 2,
            'unit' => 'cubic meter',
            'estimated_unit_price' => '5.00',
        ]);

        $orderedRequest = PurchaseRequest::factory()->for($requester, 'requester')->create([
            'title' => 'Safety equipment',
            'status' => 'ordered',
        ]);
        $orderedRequest->items()->create([
            'name' => 'Safety helmets',
            'quantity' => 2,
            'unit' => 'piece',
            'estimated_unit_price' => '35.00',
        ]);
        $supplier = Supplier::factory()->create(['name' => 'BuildRight Supply']);
        PurchaseOrder::factory()->for($orderedRequest)->create([
            'supplier_id' => $supplier->id,
        ]);

        $response = $this->actingAs($requester)->get(route('purchase-requests.index'));

        $response->assertOk()
            ->assertSee('Create Purchase Request')
            ->assertSee('Item Name')
            ->assertSee('Quantity')
            ->assertSee('Supplier')
            ->assertSee('Estimated Cost')
            ->assertSee('Request Date')
            ->assertSee('Approval Status')
            ->assertSee('Cement bags')
            ->assertSeeText('4 bag')
            ->assertSee('Gravel')
            ->assertSee('60.00')
            ->assertSee('Selected after approval')
            ->assertSee('BuildRight Supply')
            ->assertSee('Pending Approval')
            ->assertSee('Ordered')
            ->assertSee('2');
    }

    public function test_purchase_request_form_explains_when_supplier_and_request_date_are_set(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->get(route('purchase-requests.create'))
            ->assertOk()
            ->assertSee('Item name')
            ->assertSee('Quantity')
            ->assertSee('Estimated unit cost')
            ->assertSee('The request date is recorded when you submit.')
            ->assertSee('The supplier is selected after Admin approval');
    }

    public function test_purchase_request_requires_a_title_purpose_and_at_least_one_valid_item(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'staff']));

        $this->from(route('purchase-requests.create'))
            ->post(route('purchase-requests.store'), [
                'items' => [
                    [
                        'name' => '',
                        'quantity' => 0,
                        'unit' => '',
                    ],
                ],
            ])
            ->assertRedirect(route('purchase-requests.create'))
            ->assertSessionHasErrors(['title', 'purpose', 'items.0.name', 'items.0.quantity', 'items.0.unit']);

        $this->assertDatabaseCount('purchase_requests', 0);
    }

    public function test_purchase_request_free_text_is_escaped_when_rendered(): void
    {
        $requester = User::factory()->create(['role' => 'staff']);
        $dangerousValues = [
            'title' => '<script>alert("title")</script>',
            'purpose' => '<script>alert("purpose")</script>',
            'item' => '<script>alert("item")</script>',
            'description' => '<script>alert("description")</script>',
        ];

        $this->actingAs($requester)
            ->post(route('purchase-requests.store'), [
                'title' => $dangerousValues['title'],
                'purpose' => $dangerousValues['purpose'],
                'items' => [[
                    'name' => $dangerousValues['item'],
                    'description' => $dangerousValues['description'],
                    'quantity' => 1,
                    'unit' => 'unit',
                    'estimated_unit_price' => null,
                ]],
            ]);
        $purchaseRequest = PurchaseRequest::query()->firstOrFail();

        $response = $this->get(route('purchase-requests.show', $purchaseRequest));
        $response->assertOk();
        foreach ($dangerousValues as $value) {
            $response->assertSee($value)
                ->assertDontSee($value, false);
        }
    }

    public function test_admin_can_approve_or_reject_another_users_request(): void
    {
        $requester = User::factory()->create(['role' => 'staff']);
        $manager = User::factory()->create(['role' => 'admin']);
        $approvedRequest = PurchaseRequest::factory()->for($requester, 'requester')->create();
        $rejectedRequest = PurchaseRequest::factory()->for($requester, 'requester')->create();

        $this->actingAs($manager)
            ->post(route('purchase-requests.review', $approvedRequest), [
                'decision' => 'approved',
                'review_notes' => 'Within the approved budget.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Purchase request approved.');
        $this->assertDatabaseHas('purchase_requests', [
            'id' => $approvedRequest->id,
            'status' => 'approved',
            'reviewed_by' => $manager->id,
            'review_notes' => 'Within the approved budget.',
        ]);

        $this->post(route('purchase-requests.review', $rejectedRequest), [
            'decision' => 'rejected',
            'review_notes' => 'Please submit a revised quote.',
        ])->assertRedirect();
        $this->assertDatabaseHas('purchase_requests', [
            'id' => $rejectedRequest->id,
            'status' => 'rejected',
            'reviewed_by' => $manager->id,
        ]);
        $this->assertDatabaseCount('purchase_request_events', 2);

        $this->get(route('purchase-requests.show', $approvedRequest))
            ->assertOk()
            ->assertSee('Within the approved budget.');
    }

    public function test_staff_cannot_review_a_purchase_request_and_admin_cannot_approve_their_own(): void
    {
        $requester = User::factory()->create(['role' => 'staff']);
        $purchaseRequest = PurchaseRequest::factory()->for($requester, 'requester')->create();

        $this->actingAs($requester)
            ->get(route('purchase-requests.show', $purchaseRequest))
            ->assertOk()
            ->assertDontSee('Review request');

        $this->actingAs($requester)
            ->post(route('purchase-requests.review', $purchaseRequest), [
                'decision' => 'approved',
            ])
            ->assertForbidden();

        $managerRequester = User::factory()->create(['role' => 'admin']);
        $ownRequest = PurchaseRequest::factory()->for($managerRequester, 'requester')->create();
        $this->actingAs($managerRequester)
            ->from(route('purchase-requests.show', $ownRequest))
            ->post(route('purchase-requests.review', $ownRequest), [
                'decision' => 'approved',
            ])
            ->assertRedirect(route('purchase-requests.show', $ownRequest))
            ->assertSessionHasErrors([
                'decision' => 'You cannot review your own purchase request.',
            ]);

        $this->assertDatabaseHas('purchase_requests', [
            'id' => $purchaseRequest->id,
            'status' => 'submitted',
        ]);
        $this->assertDatabaseHas('purchase_requests', [
            'id' => $ownRequest->id,
            'status' => 'submitted',
        ]);
    }

    public function test_approved_request_can_be_ordered_from_a_supplier_and_marked_received(): void
    {
        $requester = User::factory()->create(['role' => 'staff']);
        $manager = User::factory()->create(['role' => 'staff']);
        $supplier = Supplier::factory()->create(['name' => 'Nexus Office Supply']);
        $purchaseRequest = PurchaseRequest::factory()
            ->for($requester, 'requester')
            ->create(['status' => 'approved']);
        $laptop = PurchaseRequestItem::factory()->for($purchaseRequest, 'purchaseRequest')->create([
            'name' => 'Laptop',
            'quantity' => 3,
            'unit' => 'unit',
        ]);
        $paper = PurchaseRequestItem::factory()->for($purchaseRequest, 'purchaseRequest')->create([
            'name' => 'Paper carton',
            'quantity' => 2,
            'unit' => 'carton',
        ]);
        $laptopItem = InventoryItem::factory()->create(['name' => 'Laptop stock', 'unit' => 'unit']);
        $paperItem = InventoryItem::factory()->create(['name' => 'Paper stock', 'unit' => 'carton']);
        $warehouse = Warehouse::factory()->create();
        $this->actingAs($manager);

        $response = $this->post(route('purchase-requests.purchase-order', $purchaseRequest), [
            'supplier_id' => $supplier->id,
            'expected_delivery_at' => now()->addDays(5)->toDateString(),
            'tracking_reference' => 'SHIP-1024',
            'unit_prices' => [
                $laptop->id => '12.34',
                $paper->id => '5.50',
            ],
        ]);

        $purchaseOrder = PurchaseOrder::query()->with('items')->firstOrFail();
        $response->assertRedirect(route('purchase-orders.show', $purchaseOrder));
        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'purchase_request_id' => $purchaseRequest->id,
            'supplier_id' => $supplier->id,
            'status' => 'ordered',
            'tracking_reference' => 'SHIP-1024',
            'created_by' => $manager->id,
            'total_amount' => '48.02',
        ]);
        $this->assertDatabaseCount('purchase_order_items', 2);
        $this->assertDatabaseHas('purchase_requests', [
            'id' => $purchaseRequest->id,
            'status' => 'ordered',
        ]);
        $this->get(route('purchase-orders.show', $purchaseOrder))
            ->assertOk()
            ->assertSee($purchaseOrder->order_number)
            ->assertSee('48.02')
            ->assertSee('SHIP-1024');
        $this->get(route('purchase-orders.index'))
            ->assertOk()
            ->assertSee($purchaseOrder->order_number);

        $this->from(route('purchase-requests.show', $purchaseRequest))
            ->post(route('purchase-requests.purchase-order', $purchaseRequest), [
                'supplier_id' => $supplier->id,
                'unit_prices' => [
                    $laptop->id => '12.34',
                    $paper->id => '5.50',
                ],
            ])
            ->assertRedirect(route('purchase-requests.show', $purchaseRequest))
            ->assertSessionHasErrors([
                'supplier_id' => 'A purchase order can only be created once for an approved request.',
            ]);
        $this->assertDatabaseCount('purchase_orders', 1);

        $this->post(route('purchase-orders.receive', $purchaseOrder), [
            'warehouse_id' => $warehouse->id,
            'items' => [
                $purchaseOrder->items[0]->id => ['inventory_item_id' => $laptopItem->id],
                $purchaseOrder->items[1]->id => ['inventory_item_id' => $paperItem->id],
            ],
            'notes' => 'All ordered equipment arrived.',
        ])->assertRedirect()
            ->assertSessionHas('status', 'Purchase order received and inventory updated.');
        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'received',
            'received_by' => $manager->id,
            'warehouse_id' => $warehouse->id,
        ]);
        $this->assertDatabaseHas('purchase_requests', [
            'id' => $purchaseRequest->id,
            'status' => 'received',
        ]);
        $this->assertDatabaseHas('purchase_request_events', [
            'purchase_request_id' => $purchaseRequest->id,
            'performed_by' => $manager->id,
            'event' => 'received',
            'status' => 'received',
            'notes' => 'All ordered equipment arrived.',
        ]);
        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_item_id' => $laptopItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_item_id' => $paperItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $laptopItem->id,
            'selling_price' => 12.34,
            'selling_price_is_estimated' => false,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $paperItem->id,
            'selling_price' => 5.5,
            'selling_price_is_estimated' => false,
        ]);
        $this->assertDatabaseCount('inventory_movements', 2);
    }

    public function test_purchase_order_requires_approved_request_and_active_supplier(): void
    {
        $manager = User::factory()->create(['role' => 'admin']);
        $supplier = Supplier::factory()->create(['is_active' => false]);
        $purchaseRequest = PurchaseRequest::factory()->create(['status' => 'submitted']);
        $item = PurchaseRequestItem::factory()->for($purchaseRequest, 'purchaseRequest')->create();
        $this->actingAs($manager);

        $this->from(route('purchase-requests.show', $purchaseRequest))
            ->post(route('purchase-requests.purchase-order', $purchaseRequest), [
                'supplier_id' => $supplier->id,
                'unit_prices' => [$item->id => '10.00'],
            ])
            ->assertRedirect(route('purchase-requests.show', $purchaseRequest))
            ->assertSessionHasErrors([
                'supplier_id' => 'A purchase order can only be created once for an approved request.',
            ]);
        $this->assertDatabaseCount('purchase_orders', 0);

        $purchaseRequest->update(['status' => 'approved']);
        $this->from(route('purchase-requests.show', $purchaseRequest))
            ->post(route('purchase-requests.purchase-order', $purchaseRequest), [
                'supplier_id' => $supplier->id,
                'unit_prices' => [$item->id => '10.00'],
            ])
            ->assertRedirect(route('purchase-requests.show', $purchaseRequest))
            ->assertSessionHasErrors([
                'supplier_id' => 'Select an active supplier.',
            ]);
        $this->assertDatabaseCount('purchase_orders', 0);
    }

    public function test_purchase_order_rejects_prices_for_unrequested_items(): void
    {
        $manager = User::factory()->create(['role' => 'admin']);
        $supplier = Supplier::factory()->create();
        $purchaseRequest = PurchaseRequest::factory()->create(['status' => 'approved']);
        $item = PurchaseRequestItem::factory()->for($purchaseRequest, 'purchaseRequest')->create();

        $this->actingAs($manager)
            ->from(route('purchase-requests.show', $purchaseRequest))
            ->post(route('purchase-requests.purchase-order', $purchaseRequest), [
                'supplier_id' => $supplier->id,
                'unit_prices' => [
                    $item->id => '10.00',
                    999999 => '1.00',
                ],
            ])
            ->assertRedirect(route('purchase-requests.show', $purchaseRequest))
            ->assertSessionHasErrors([
                'unit_prices' => 'Provide a unit price for each requested item.',
            ]);

        $this->assertDatabaseCount('purchase_orders', 0);
    }

    public function test_staff_can_add_update_and_deactivate_suppliers(): void
    {
        $manager = User::factory()->create(['role' => 'staff']);
        $this->actingAs($manager)
            ->post(route('suppliers.store'), [
                'name' => 'Metro Equipment',
                'contact_name' => 'Sam Santos',
                'email' => 'sam@example.test',
                'phone' => '555-0199',
                'address' => 'Metro City',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('status', 'Supplier added.');

        $supplier = Supplier::query()->where('name', 'Metro Equipment')->firstOrFail();
        $this->put(route('suppliers.update', $supplier), [
            'name' => 'Metro Equipment Group',
            'contact_name' => 'Sam Santos',
            'email' => 'sam@example.test',
            'phone' => '555-0199',
            'address' => 'Metro City',
            'is_active' => 0,
        ])->assertRedirect(route('suppliers.index'));
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Metro Equipment Group',
            'is_active' => false,
        ]);

        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_supplier_contact_details_are_escaped_and_duplicate_names_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $dangerousName = '<script>alert("supplier")</script>';
        $dangerousContact = '<img src=x onerror=alert(1)>';
        $dangerousAddress = '<b>Warehouse</b>';

        $this->post(route('suppliers.store'), [
            'name' => $dangerousName,
            'contact_name' => $dangerousContact,
            'email' => 'buyer@example.test',
            'phone' => '555-0100',
            'address' => $dangerousAddress,
        ])->assertRedirect(route('suppliers.index'));

        $this->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee($dangerousName)
            ->assertDontSee($dangerousName, false)
            ->assertSee($dangerousContact)
            ->assertDontSee($dangerousContact, false)
            ->assertSee($dangerousAddress)
            ->assertDontSee($dangerousAddress, false);

        $this->from(route('suppliers.index'))
            ->post(route('suppliers.store'), ['name' => $dangerousName])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('suppliers', 1);
    }

    public function test_staff_can_access_purchase_order_receipt_validation(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();

        $this->actingAs(User::factory()->create(['role' => 'staff']))
            ->from(route('purchase-orders.show', $purchaseOrder))
            ->post(route('purchase-orders.receive', $purchaseOrder), [])
            ->assertRedirect(route('purchase-orders.show', $purchaseOrder))
            ->assertSessionHasErrors(['warehouse_id', 'items']);

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'ordered',
            'received_by' => null,
        ]);
    }

    public function test_purchase_order_receipt_rejects_a_unit_mismatch_without_changing_stock_or_order_status(): void
    {
        $manager = User::factory()->create(['role' => 'staff']);
        $purchaseOrder = PurchaseOrder::factory()->create();
        $orderItem = $purchaseOrder->items()->create([
            'name' => 'Paper cartons',
            'quantity' => 4,
            'unit' => 'carton',
            'unit_price' => '12.00',
        ]);
        $inventoryItem = InventoryItem::factory()->create(['unit' => 'unit']);
        $warehouse = Warehouse::factory()->create();

        $this->actingAs($manager)
            ->from(route('purchase-orders.show', $purchaseOrder))
            ->post(route('purchase-orders.receive', $purchaseOrder), [
                'warehouse_id' => $warehouse->id,
                'items' => [
                    $orderItem->id => ['inventory_item_id' => $inventoryItem->id],
                ],
            ])
            ->assertRedirect(route('purchase-orders.show', $purchaseOrder))
            ->assertSessionHasErrors([
                'items.'.$orderItem->id.'.inventory_item_id' => 'The inventory item unit must match the purchase order line unit.',
            ]);

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'ordered',
            'warehouse_id' => null,
        ]);
        $this->assertDatabaseHas('purchase_order_items', [
            'id' => $orderItem->id,
            'inventory_item_id' => null,
        ]);
        $this->assertDatabaseCount('inventory_stocks', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_multiple_purchase_order_lines_mapped_to_one_item_are_received_as_aggregate_stock(): void
    {
        $manager = User::factory()->create(['role' => 'staff']);
        $purchaseOrder = PurchaseOrder::factory()->create();
        $firstLine = $purchaseOrder->items()->create([
            'name' => 'USB cables',
            'quantity' => 3,
            'unit' => 'unit',
            'unit_price' => '2.00',
        ]);
        $secondLine = $purchaseOrder->items()->create([
            'name' => 'USB cables, extended',
            'quantity' => 4,
            'unit' => 'unit',
            'unit_price' => '3.00',
        ]);
        $inventoryItem = InventoryItem::factory()->create(['unit' => 'unit']);
        $warehouse = Warehouse::factory()->create();

        $this->actingAs($manager)
            ->post(route('purchase-orders.receive', $purchaseOrder), [
                'warehouse_id' => $warehouse->id,
                'items' => [
                    $firstLine->id => ['inventory_item_id' => $inventoryItem->id],
                    $secondLine->id => ['inventory_item_id' => $inventoryItem->id],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Purchase order received and inventory updated.');

        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_item_id' => $inventoryItem->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 7,
        ]);
        $this->assertDatabaseCount('inventory_movements', 2);
    }
}
