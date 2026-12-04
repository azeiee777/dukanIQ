<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardInsightsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sale(User $user, float $amount, string $date): void
    {
        Transaction::create([
            'user_id' => $user->id, 'type' => 'sale', 'amount' => $amount,
            'category' => 'Sales', 'description' => 'Sale', 'date' => $date,
        ]);
    }

    public function test_month_view_compares_with_same_days_last_month_and_builds_30_day_cash_flow(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $user = User::factory()->create();
        $this->sale($user, 500, '2026-12-05');   // this month
        $this->sale($user, 200, '2026-11-08');   // inside "same days last month" (1–10 Nov)
        $this->sale($user, 999, '2026-11-25');   // excluded from the comparison, inside the 30-day chart

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('previous', fn ($p) => $p['income'] === 200.0 && $p['label'] === 'vs same days last month');
        $response->assertViewHas('cashflow', function ($c) {
            $buckets = collect($c['buckets']);
            return $c['daily'] === true && $buckets->count() === 30 && $buckets->sum('sales') === 1499.0;
        });
    }

    public function test_all_time_has_no_comparison_and_a_12_month_series(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard', ['date' => 'all']))
            ->assertOk()
            ->assertViewHas('previous', null)
            ->assertViewHas('cashflow', fn ($c) => $c['daily'] === false && count($c['buckets']) === 12);
    }
}
