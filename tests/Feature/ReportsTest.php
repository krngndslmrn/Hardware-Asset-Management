<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\MaintenanceRequest;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_reports(): void
    {
        $this->get(route('reports.index'))
            ->assertRedirect(route('login'));
        $this->get(route('reports.show', ['type' => 'assets']))
            ->assertRedirect(route('login'));
        $this->get(route('reports.export', ['type' => 'assets']))
            ->assertRedirect(route('login'));
    }

    public function test_signed_in_staff_can_view_filtered_reports_for_all_modules(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $asset = Asset::factory()->create(['name' => 'Report laptop']);
        PurchaseRequest::factory()->create([
            'request_number' => 'PR-REPORT-100',
            'title' => 'Report purchase',
        ]);
        InventoryItem::factory()->create([
            'name' => 'Report keyboard',
            'sku' => 'REPORT-KEY-1',
        ]);
        InventoryMovement::factory()->create([
            'type' => 'in',
            'quantity' => 3,
            'reference' => 'TX-REPORT-100',
        ]);
        MaintenanceRequest::factory()->create([
            'asset_id' => $asset->id,
            'title' => 'Report repair',
        ]);
        $this->actingAs($staff);

        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Equipment report')
            ->assertSee('Purchase report')
            ->assertSee('Inventory report')
            ->assertSee('Maintenance report')
            ->assertSee('Monthly summary report')
            ->assertSee('Inventory transaction report')
            ->assertDontSee('Delivery report');

        foreach ([
            'assets' => 'Report laptop',
            'procurement' => 'PR-REPORT-100',
            'inventory' => 'REPORT-KEY-1',
            'maintenance' => 'Report repair',
            'transactions' => 'TX-REPORT-100',
        ] as $type => $expectedContent) {
            $this->get(route('reports.show', ['type' => $type]))
                ->assertOk()
                ->assertSee($expectedContent);
        }

        $this->get(route('reports.show', ['type' => 'deliveries']))
            ->assertNotFound();

        $this->get(route('reports.show', ['type' => 'transactions']))
            ->assertOk()
            ->assertSee('Stock in')
            ->assertSee('3');

        $this->get(route('reports.show', ['type' => 'assets', 'start_date' => '2020-01-01', 'end_date' => '2020-01-02']))
            ->assertOk()
            ->assertSee('No records match these dates.');
    }

    public function test_only_admins_can_export_reports(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('reports.export', ['type' => 'assets']))
            ->assertOk()
            ->assertDownload();

        $staff = User::factory()->create(['role' => 'staff']);

        foreach (['csv', 'xlsx', 'pdf'] as $format) {
            $this->actingAs($staff)
                ->get(route('reports.export', ['type' => 'assets', 'format' => $format]))
                ->assertForbidden();
        }
    }

    public function test_csv_export_escapes_spreadsheet_formulas_in_user_content(): void
    {
        Asset::factory()->create([
            'name' => '=HYPERLINK("https://example.test","open")',
        ]);
        $manager = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($manager)
            ->get(route('reports.export', ['type' => 'assets']))
            ->assertOk()
            ->assertDownload();

        $this->assertStringContainsString(
            "'=HYPERLINK",
            $response->streamedContent(),
        );
    }

    public function test_admin_can_download_real_excel_and_pdf_reports(): void
    {
        Asset::factory()->create([
            'name' => '=SUM(1,1)',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $excelResponse = $this->actingAs($admin)
            ->get(route('reports.export', ['type' => 'assets', 'format' => 'xlsx']))
            ->assertOk()
            ->assertDownload('assets-report-'.now()->format('Y-m-d').'.xlsx');
        $excelPath = $excelResponse->baseResponse->getFile()->getPathname();
        $sheet = IOFactory::load($excelPath)->getActiveSheet();

        $this->assertSame('Asset name', $sheet->getCell('A1')->getValue());
        $this->assertSame("'=SUM(1,1)", $sheet->getCell('A2')->getValue());

        $pdfResponse = $this->get(route('reports.export', ['type' => 'assets', 'format' => 'pdf']))
            ->assertOk()
            ->assertDownload('assets-report-'.now()->format('Y-m-d').'.pdf')
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());
    }

    public function test_monthly_summary_groups_module_activity_and_applies_date_filters(): void
    {
        $asset = Asset::factory()->create([
            'created_at' => '2025-02-10 12:00:00',
            'updated_at' => '2025-02-10 12:00:00',
        ]);
        PurchaseRequest::factory()->create([
            'request_number' => 'PR-MONTHLY-IN',
            'created_at' => '2025-02-12 12:00:00',
            'updated_at' => '2025-02-12 12:00:00',
        ]);
        PurchaseRequest::factory()->create([
            'request_number' => 'PR-MONTHLY-OUT',
            'created_at' => '2025-01-12 12:00:00',
            'updated_at' => '2025-01-12 12:00:00',
        ]);
        InventoryMovement::factory()->create([
            'created_at' => '2025-02-14 12:00:00',
            'updated_at' => '2025-02-14 12:00:00',
        ]);
        MaintenanceRequest::factory()->create([
            'asset_id' => $asset->id,
            'created_at' => '2025-02-16 12:00:00',
            'updated_at' => '2025-02-16 12:00:00',
        ]);
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('reports.show', [
                'type' => 'monthly',
                'start_date' => '2025-02-01',
                'end_date' => '2025-02-28',
            ]))
            ->assertOk()
            ->assertViewHas('rows', function ($rows): bool {
                $this->assertSame(['February 2025', 1, 1, 1, 1], $rows->first());

                return true;
            });

        $excelResponse = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('reports.export', [
                'type' => 'monthly',
                'format' => 'xlsx',
                'start_date' => '2025-02-01',
                'end_date' => '2025-02-28',
            ]))
            ->assertOk()
            ->assertDownload();
        $summarySheet = IOFactory::load($excelResponse->baseResponse->getFile()->getPathname())->getActiveSheet();

        $this->assertSame('February 2025', $summarySheet->getCell('A2')->getValue());
        $this->assertSame(1, $summarySheet->getCell('B2')->getValue());
        $this->assertSame(1, $summarySheet->getCell('C2')->getValue());
        $this->assertSame(1, $summarySheet->getCell('D2')->getValue());
        $this->assertSame(1, $summarySheet->getCell('E2')->getValue());
    }

    public function test_unknown_report_types_are_not_found_and_date_ranges_are_validated(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->actingAs($staff);

        $this->get(route('reports.show', ['type' => 'unknown']))
            ->assertNotFound();

        $this->get(route('reports.export', ['type' => 'assets', 'format' => 'xml']))
            ->assertNotFound();

        $this->get(route('reports.index', [
            'start_date' => '2025-02-02',
            'end_date' => '2025-02-01',
        ]))
            ->assertSessionHasErrors('end_date');
    }
}
