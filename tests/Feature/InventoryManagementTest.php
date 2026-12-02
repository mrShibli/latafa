<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Filament\Pages\InventoryOverview;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Mail\TemplatedMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\InventoryReport;
use App\Services\InventoryService;
use App\Support\CsvExport;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->inventory = app(InventoryService::class);
        $this->actingAs(User::query()->where('email', 'admin@latafa.com')->firstOrFail());

        Product::query()->update(['track_inventory' => false]);
    }

    public function test_overview_totals_equal_the_movement_log(): void
    {
        $lawn = $this->makeProduct('INV-1', price: 3000, cost: 1000, lowAt: 2);
        $chiffon = $this->makeProduct('INV-2', price: 7000, cost: null, lowAt: 5);
        $empty = $this->makeProduct('INV-3', price: 2000, cost: 900, lowAt: 2);

        $this->inventory->stockIn($lawn, 10, 1000, 'Supplier A');
        $this->inventory->adjust($lawn, -3, 'Shelf recount');
        $this->inventory->stockIn($chiffon, 4, null, 'Supplier B');
        $this->inventory->stockIn($empty, 1, 900, 'Supplier C');
        $this->inventory->markDamaged($empty, 1, 'Torn');

        $summary = app(InventoryReport::class)->summary();
        $movementTotal = (int) StockMovement::query()->whereIn('product_id', [$lawn->id, $chiffon->id, $empty->id])->sum('delta');

        $this->assertSame($movementTotal, $summary['units']);
        $this->assertSame(11, $summary['units']);
        $this->assertSame(7 * 1000, $summary['value_at_cost']);
        $this->assertSame(7 * 3000 + 4 * 7000, $summary['value_at_price']);
        $this->assertSame(7 * 3000 - 7 * 1000, $summary['expected_margin']);
        $this->assertSame(1, $summary['missing_cost']);
        $this->assertSame(['in_stock' => 1, 'low_stock' => 1, 'out_of_stock' => 1], [
            'in_stock' => $summary['in_stock'],
            'low_stock' => $summary['low_stock'],
            'out_of_stock' => $summary['out_of_stock'],
        ]);
    }

    public function test_stock_in_action_records_quantity_cost_and_supplier(): void
    {
        $product = $this->makeProduct('INV-IN');

        Livewire::test(InventoryOverview::class)
            ->callAction(TestAction::make('stockIn')->table($product), ['quantity' => 12, 'unit_cost' => 950, 'reason' => 'Supplier Rahim'])
            ->assertHasNoFormErrors();

        $this->assertSame(12, $product->fresh()->stock_qty);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::StockIn->value,
            'delta' => 12,
            'balance_after' => 12,
            'unit_cost_bdt' => 950,
            'reason' => 'Supplier Rahim',
        ]);
    }

    public function test_adjust_action_requires_a_reason_and_cannot_go_below_zero(): void
    {
        $product = $this->makeProduct('INV-ADJ');
        $this->inventory->stockIn($product, 2, null, 'Opening');

        Livewire::test(InventoryOverview::class)
            ->callAction(TestAction::make('adjustStock')->table($product), ['delta' => -1, 'reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);

        Livewire::test(InventoryOverview::class)
            ->callAction(TestAction::make('adjustStock')->table($product), ['delta' => -5, 'reason' => 'Miscount'])
            ->assertNotified('Stock not changed');

        $this->assertSame(2, $product->fresh()->stock_qty);
        $this->assertSame(1, StockMovement::query()->where('product_id', $product->id)->count());
    }

    public function test_mark_damaged_action_removes_units_and_labels_the_reason(): void
    {
        $product = $this->makeProduct('INV-DMG');
        $this->inventory->stockIn($product, 5, null, 'Opening');

        Livewire::test(InventoryOverview::class)
            ->callAction(TestAction::make('markDamaged')->table($product), ['quantity' => 2, 'kind' => 'lost', 'reason' => 'Missing after shoot'])
            ->assertHasNoFormErrors();

        $this->assertSame(3, $product->fresh()->stock_qty);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::Damaged->value,
            'delta' => -2,
            'reason' => 'Lost: Missing after shoot',
        ]);
    }

    public function test_set_counted_quantity_records_the_difference(): void
    {
        $product = $this->makeProduct('INV-CNT');
        $this->inventory->stockIn($product, 10, null, 'Opening');

        Livewire::test(InventoryOverview::class)
            ->callAction(TestAction::make('setCounted')->table($product), ['counted' => 7, 'reason' => 'Monthly stock take'])
            ->assertHasNoFormErrors();

        $movement = StockMovement::query()->where('product_id', $product->id)->latest('id')->firstOrFail();
        $this->assertSame(7, $product->fresh()->stock_qty);
        $this->assertSame(-3, $movement->delta);
        $this->assertSame(StockMovementType::StockCount->value, $movement->type);
    }

    public function test_bulk_stock_in_receives_only_lines_with_a_quantity(): void
    {
        $first = $this->makeProduct('INV-B1');
        $second = $this->makeProduct('INV-B2');

        Livewire::test(InventoryOverview::class)
            ->callAction(TestAction::make('bulkStockIn')->table()->bulk(), [
                'reason' => 'Eid shipment',
                'lines' => [
                    ['product_id' => $first->id, 'quantity' => 6, 'unit_cost' => 800],
                    ['product_id' => $second->id, 'quantity' => 0, 'unit_cost' => null],
                ],
            ])
            ->assertHasNoFormErrors();

        $this->assertSame(6, $first->fresh()->stock_qty);
        $this->assertSame(0, $second->fresh()->stock_qty);
        $this->assertSame(0, StockMovement::query()->where('product_id', $second->id)->count());
    }

    public function test_movement_log_exports_csv_and_cannot_be_edited(): void
    {
        $product = $this->makeProduct('INV-CSV');
        $this->inventory->stockIn($product, 3, null, '=HYPERLINK("bad")');

        Livewire::test(ListStockMovements::class)
            ->assertCanSeeTableRecords(StockMovement::query()->where('product_id', $product->id)->get())
            ->callAction(TestAction::make('exportCsv')->table())
            ->assertFileDownloaded('stock-movements-'.now()->format('Y-m-d').'.csv');

        $this->assertFalse(StockMovementResource::canEdit(StockMovement::query()->firstOrFail()));
        $this->assertFalse(StockMovementResource::canDelete(StockMovement::query()->firstOrFail()));
        $this->assertSame("'=HYPERLINK(\"bad\")", CsvExport::safeCell('=HYPERLINK("bad")'));
    }

    public function test_reports_split_movements_by_kind_and_find_slow_movers(): void
    {
        StockMovement::query()->delete();
        $seller = $this->makeProduct('INV-R1', price: 2000);
        $sleeper = $this->makeProduct('INV-R2', price: 2000);
        $this->inventory->stockIn($seller, 10, null, 'In');
        $this->inventory->stockIn($sleeper, 4, null, 'In');
        $this->inventory->markDamaged($seller, 1, 'Stain');
        $this->inventory->adjust($sleeper, 1, 'Found one');

        $order = $this->orderFor($seller, 3);
        $this->inventory->deductForOrder($order);

        $report = app(InventoryReport::class);
        $totals = $report->periodTotals(now()->subDay());

        $this->assertSame(['received' => 14, 'sold' => 3, 'returned' => 0, 'damaged' => 1, 'adjusted' => 1], $totals);
        $this->assertSame($seller->id, (int) $report->bestSellers(now()->subDay())->first()->product_id);
        $this->assertTrue($report->slowMovers()->contains($sleeper));
        $this->assertFalse($report->slowMovers()->contains($seller));
        $this->assertSame(7, InventoryReport::daysOfStockLeft(7, 30));
    }

    public function test_low_stock_digest_emails_the_staff_address(): void
    {
        Mail::fake();
        Setting::setValue('mail', 'staff_alert_email', 'stock@latafa.test');
        $low = $this->makeProduct('INV-LOW', lowAt: 5);
        $this->inventory->stockIn($low, 2, null, 'In');
        $this->makeProduct('INV-OUT');

        $this->artisan('inventory:low-stock-digest')->assertSuccessful();

        Mail::assertQueued(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo('stock@latafa.test')
            && str_contains($mail->body, 'INV-LOW')
            && str_contains($mail->body, 'INV-OUT'));
    }

    public function test_low_stock_digest_is_skipped_without_a_staff_address(): void
    {
        Mail::fake();
        Setting::setValue('mail', 'staff_alert_email', '');
        Setting::setValue('general', 'email', '');
        $this->makeProduct('INV-OUT');

        $this->artisan('inventory:low-stock-digest')->assertSuccessful();

        Mail::assertNothingQueued();
    }

    protected function makeProduct(string $sku, int $price = 2500, ?int $cost = 1200, int $lowAt = 3): Product
    {
        $product = Product::query()->published()->firstOrFail()->replicate(['catalog_pdf']);
        $product->fill([
            'name' => 'Inventory '.$sku,
            'slug' => strtolower($sku),
            'sku' => $sku,
            'price_bdt' => $price,
            'cost_bdt' => $cost,
            'stock_qty' => 0,
            'low_stock_threshold' => $lowAt,
            'track_inventory' => true,
        ]);
        $product->save();

        return $product;
    }

    protected function orderFor(Product $product, int $quantity): Order
    {
        $order = Order::query()->create([
            'number' => 'LTF-INV-'.uniqid(),
            'customer_name' => 'Report Tester',
            'phone' => '01712345678',
            'district' => 'Dhaka',
            'is_dhaka_metro' => true,
            'address' => 'House 1',
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'subtotal_bdt' => $product->price_bdt * $quantity,
            'shipping_bdt' => 0,
            'discount_bdt' => 0,
            'total_bdt' => $product->price_bdt * $quantity,
            'status' => 'processing',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'stitching' => 'unstitched',
            'unit_price_bdt' => $product->price_bdt,
            'quantity' => $quantity,
        ]);

        return $order;
    }
}
