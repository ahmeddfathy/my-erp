<?php

namespace Tests\Feature\Accounting;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Campaign;
use App\Modules\Foundation\StoresIntegrations\Models\Store;

/**
 * Feature tests for Accounting module.
 * Validates: Requirements 17.1, 17.2, 17.3, 17.4, 18.1, 18.2, 18.3
 */
class AccountingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    private function accountant(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('accountant');
        return $user;
    }

    private function makeStore(): Store
    {
        return Store::create(['name' => 'Store-' . uniqid(), 'is_active' => true]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Revenues — Req 17.1
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function it_can_list_revenues()
    {
        $user = $this->accountant();
        Revenue::create([
            'type'         => 'other',
            'amount'       => 500,
            'collected_at' => now(),
            'created_by'   => $user->id,
        ]);

        $this->actingAs($user)
            ->getJson('/api/accounting/revenues')
            ->assertOk()
            ->assertJsonStructure(['data', 'total', 'per_page']);
    }

    /** @test */
    public function it_can_create_revenue()
    {
        $user = $this->accountant();

        $this->actingAs($user)
            ->postJson('/api/accounting/revenues', [
                'type'           => 'other',
                'amount'         => 1500.00,
                'payment_method' => 'cash',
                'notes'          => 'Test revenue',
                'collected_at'   => now()->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('revenue.type', 'other')
            ->assertJsonPath('revenue.amount', '1500.00');
    }

    /** @test */
    public function it_can_show_revenue()
    {
        $user    = $this->accountant();
        $revenue = Revenue::create([
            'type'         => 'other',
            'amount'       => 200,
            'collected_at' => now(),
            'created_by'   => $user->id,
        ]);

        $this->actingAs($user)
            ->getJson("/api/accounting/revenues/{$revenue->id}")
            ->assertOk()
            ->assertJsonPath('id', $revenue->id);
    }

    /** @test */
    public function it_validates_revenue_type()
    {
        $user = $this->accountant();

        $this->actingAs($user)
            ->postJson('/api/accounting/revenues', [
                'type'   => 'invalid_type',
                'amount' => 100,
            ])
            ->assertUnprocessable();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Expenses — Req 17.2, 17.3
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function it_can_list_expenses()
    {
        $user = $this->accountant();
        Expense::create([
            'category'     => 'rent',
            'amount'       => 3000,
            'description'  => 'Monthly rent',
            'expense_date' => today(),
            'created_by'   => $user->id,
        ]);

        $this->actingAs($user)
            ->getJson('/api/accounting/expenses')
            ->assertOk()
            ->assertJsonStructure(['data', 'total', 'per_page']);
    }

    /** @test */
    public function it_can_create_expense()
    {
        $user  = $this->accountant();
        $store = $this->makeStore();

        $this->actingAs($user)
            ->postJson('/api/accounting/expenses', [
                'category'     => 'marketing',
                'sub_category' => 'social_media',
                'amount'       => 800.00,
                'description'  => 'Facebook ads',
                'store_id'     => $store->id,
                'expense_date' => today()->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('expense.category', 'marketing')
            ->assertJsonPath('expense.amount', '800.00');
    }

    /** @test */
    public function it_can_update_expense()
    {
        $user    = $this->accountant();
        $expense = Expense::create([
            'category'     => 'rent',
            'amount'       => 1000,
            'description'  => 'Old description',
            'expense_date' => today(),
            'created_by'   => $user->id,
        ]);

        $this->actingAs($user)
            ->putJson("/api/accounting/expenses/{$expense->id}", [
                'amount'      => 1200,
                'description' => 'Updated description',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Expense updated');

        $this->assertDatabaseHas('expenses', [
            'id'     => $expense->id,
            'amount' => 1200,
        ]);
    }

    /** @test */
    public function it_can_delete_expense()
    {
        $user    = $this->accountant();
        $expense = Expense::create([
            'category'     => 'supplies',
            'amount'       => 500,
            'description'  => 'Office supplies',
            'expense_date' => today(),
            'created_by'   => $user->id,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/accounting/expenses/{$expense->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Expense deleted');

        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    /** @test */
    public function it_can_filter_expenses_by_store()
    {
        $user   = $this->accountant();
        $store1 = $this->makeStore();
        $store2 = $this->makeStore();

        Expense::create(['category' => 'rent', 'amount' => 1000, 'description' => 'S1', 'expense_date' => today(), 'store_id' => $store1->id, 'created_by' => $user->id]);
        Expense::create(['category' => 'rent', 'amount' => 2000, 'description' => 'S2', 'expense_date' => today(), 'store_id' => $store2->id, 'created_by' => $user->id]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/expenses?store_id={$store1->id}")
            ->assertOk();

        $this->assertCount(1, $response->json('data'));
    }

    /** @test */
    public function it_returns_expense_summary_with_filters()
    {
        $user  = $this->accountant();
        $store = $this->makeStore();

        Expense::create(['category' => 'rent',      'amount' => 1000, 'description' => 'R', 'expense_date' => today(), 'store_id' => $store->id, 'created_by' => $user->id]);
        Expense::create(['category' => 'marketing', 'amount' => 500,  'description' => 'M', 'expense_date' => today(), 'store_id' => $store->id, 'created_by' => $user->id]);

        $this->actingAs($user)
            ->getJson("/api/accounting/expenses/summary?store_id={$store->id}")
            ->assertOk()
            ->assertJsonPath('total', 1500)
            ->assertJsonStructure(['total', 'by_category', 'by_store']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Campaigns — Req 18.1, 18.2
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function it_can_create_campaign_and_calculates_duration_days()
    {
        $user  = $this->accountant();
        $store = $this->makeStore();

        $this->actingAs($user)
            ->postJson('/api/accounting/campaigns', [
                'name'       => 'Summer Campaign',
                'store_id'   => $store->id,
                'platform'   => 'facebook',
                'budget'     => 2000.00,
                'start_date' => '2026-06-01',
                'end_date'   => '2026-06-10',
            ])
            ->assertCreated()
            ->assertJsonPath('campaign.duration_days', 10); // 10 days inclusive
    }

    /** @test */
    public function it_auto_registers_expense_when_campaign_created()
    {
        $user  = $this->accountant();
        $store = $this->makeStore();

        $this->actingAs($user)
            ->postJson('/api/accounting/campaigns', [
                'name'       => 'Ad Campaign',
                'store_id'   => $store->id,
                'platform'   => 'instagram',
                'budget'     => 1500.00,
                'start_date' => '2026-07-01',
                'end_date'   => '2026-07-05',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('expenses', [
            'category'       => 'marketing',
            'amount'         => 1500.00,
            'reference_type' => 'campaign',
        ]);
    }

    /** @test */
    public function it_can_update_campaign_and_recalculates_duration_days()
    {
        $user     = $this->accountant();
        $campaign = Campaign::create([
            'name'          => 'Old Campaign',
            'platform'      => 'google',
            'budget'        => 1000,
            'start_date'    => '2026-05-01',
            'end_date'      => '2026-05-05',
            'duration_days' => 5,
            'created_by'    => $user->id,
        ]);

        $this->actingAs($user)
            ->putJson("/api/accounting/campaigns/{$campaign->id}", [
                'start_date' => '2026-05-01',
                'end_date'   => '2026-05-20',
            ])
            ->assertOk()
            ->assertJsonPath('campaign.duration_days', 20);
    }

    /** @test */
    public function it_can_delete_campaign()
    {
        $user     = $this->accountant();
        $campaign = Campaign::create([
            'name'          => 'Delete Me',
            'platform'      => 'tiktok',
            'budget'        => 500,
            'start_date'    => '2026-08-01',
            'end_date'      => '2026-08-03',
            'duration_days' => 3,
            'created_by'    => $user->id,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/accounting/campaigns/{$campaign->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Campaign deleted');

        $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);
    }

    /** @test */
    public function it_validates_campaign_end_date_after_start_date()
    {
        $user = $this->accountant();

        $this->actingAs($user)
            ->postJson('/api/accounting/campaigns', [
                'name'       => 'Bad Campaign',
                'platform'   => 'facebook',
                'budget'     => 100,
                'start_date' => '2026-06-10',
                'end_date'   => '2026-06-01', // before start
            ])
            ->assertUnprocessable();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Financial Summary — Req 17.4
    // ─────────────────────────────────────────────────────────────────────────

    /** @test */
    public function it_returns_financial_summary_with_period_filter()
    {
        $user = $this->accountant();

        Revenue::create(['type' => 'other', 'amount' => 5000, 'collected_at' => '2026-06-15', 'created_by' => $user->id]);
        Expense::create(['category' => 'rent', 'amount' => 2000, 'description' => 'Rent', 'expense_date' => '2026-06-15', 'created_by' => $user->id]);

        $this->actingAs($user)
            ->getJson('/api/accounting/financial-summary?from=2026-06-01&to=2026-06-30')
            ->assertOk()
            ->assertJsonPath('total_revenue', 5000)
            ->assertJsonPath('total_expenses', 2000)
            ->assertJsonPath('net', 3000)
            ->assertJsonStructure(['total_revenue', 'total_expenses', 'net', 'revenues_by_type', 'expenses_by_category']);
    }

    /** @test */
    public function it_returns_financial_summary_filtered_by_store()
    {
        $user   = $this->accountant();
        $store1 = $this->makeStore();
        $store2 = $this->makeStore();

        Expense::create(['category' => 'rent', 'amount' => 1000, 'description' => 'S1', 'expense_date' => today(), 'store_id' => $store1->id, 'created_by' => $user->id]);
        Expense::create(['category' => 'rent', 'amount' => 3000, 'description' => 'S2', 'expense_date' => today(), 'store_id' => $store2->id, 'created_by' => $user->id]);

        $response = $this->actingAs($user)
            ->getJson("/api/accounting/financial-summary?store_id={$store1->id}")
            ->assertOk();

        $this->assertEquals(1000.0, $response->json('total_expenses'));
    }

    /** @test */
    public function it_returns_revenue_summary()
    {
        $user = $this->accountant();

        Revenue::create(['type' => 'order_payment', 'amount' => 3000, 'collected_at' => now(), 'created_by' => $user->id]);
        Revenue::create(['type' => 'other',         'amount' => 1000, 'collected_at' => now(), 'created_by' => $user->id]);

        $this->actingAs($user)
            ->getJson('/api/accounting/revenues/summary')
            ->assertOk()
            ->assertJsonPath('total', 4000)
            ->assertJsonStructure(['total', 'by_type', 'by_payment_method']);
    }
}
