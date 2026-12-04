<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function record(User $user, string $type, float $amount, string $category, $date): void
    {
        Transaction::create([
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'category' => $category,
            'description' => "{$type} {$category}",
            'date' => $date->toDateString(),
        ]);
    }

    public function test_reports_summarise_the_current_month_by_default(): void
    {
        $user = User::factory()->create();
        $this->record($user, 'sale', 1000, 'Sales', now());
        $this->record($user, 'expense', 300, 'Rent', now());
        $this->record($user, 'sale', 9999, 'Sales', now()->subYear());

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();
        $response->assertViewHas('summary', fn ($s) => $s['income'] === 1000.0 && $s['expense'] === 300.0 && $s['profit'] === 700.0);
        $response->assertViewHas('expenseByCategory', fn ($c) => $c->get('Rent') === 300.0);
        $response->assertViewHas('trend', fn ($t) => $t->count() === 6 && $t->last()['sales'] === 1000.0);
    }

    public function test_reports_honour_all_time_and_isolate_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->record($user, 'sale', 500, 'Sales', now()->subYear());
        $this->record($other, 'sale', 7777, 'Sales', now());

        $this->actingAs($user)->get(route('reports.index', ['date' => 'all']))
            ->assertOk()
            ->assertViewHas('summary', fn ($s) => $s['income'] === 500.0);
    }
}
