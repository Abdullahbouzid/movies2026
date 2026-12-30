<?php

namespace Tests\Feature;

use App\Models\TreasuryTransaction;
use App\Models\User;
use App\Services\TreasuryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncomeBySourceTest extends TestCase
{
    use RefreshDatabase;

    private function entry(string $category, float $amount): void
    {
        TreasuryTransaction::create([
            'direction' => TreasuryTransaction::DIRECTION_IN,
            'category' => $category,
            'amount' => $amount,
            'reference' => 'TEST-'.uniqid(),
            'description' => 'test',
            'occurred_on' => now()->toDateString(),
        ]);
    }

    public function test_income_is_split_per_revenue_stream(): void
    {
        $this->entry(TreasuryTransaction::CATEGORY_MOVIE, 100);
        $this->entry(TreasuryTransaction::CATEGORY_MOVIE, 50);
        $this->entry(TreasuryTransaction::CATEGORY_GAME, 30);
        $this->entry(TreasuryTransaction::CATEGORY_CAFE, 20);
        $this->entry(TreasuryTransaction::CATEGORY_EXPENSE, 999);

        $rows = app(TreasuryService::class)->incomeBySource(now()->toDateString(), now()->toDateString());

        $this->assertSame(150.0, $rows[TreasuryTransaction::CATEGORY_MOVIE]['period']);
        $this->assertSame(2, $rows[TreasuryTransaction::CATEGORY_MOVIE]['count']);
        $this->assertSame(30.0, $rows[TreasuryTransaction::CATEGORY_GAME]['period']);
        $this->assertSame(20.0, $rows[TreasuryTransaction::CATEGORY_CAFE]['period']);
        $this->assertSame(0.0, $rows[TreasuryTransaction::CATEGORY_CLUB]['period']);
        $this->assertSame(150.0, $rows[TreasuryTransaction::CATEGORY_MOVIE]['today']);

        // 200 of income in total: movies are 75%, games 15%; expenses never leak in.
        $this->assertSame(75.0, $rows[TreasuryTransaction::CATEGORY_MOVIE]['share']);
        $this->assertSame(15.0, $rows[TreasuryTransaction::CATEGORY_GAME]['share']);
    }

    public function test_treasury_page_shows_the_source_breakdown(): void
    {
        $this->entry(TreasuryTransaction::CATEGORY_CLUB, 75);

        $this->actingAs(User::factory()->create())
            ->get('/admin/treasury')
            ->assertOk()
            ->assertSee('دخل الخزينة حسب المصدر')
            ->assertSee('حجز نادي')
            ->assertSee('75.00');
    }

    public function test_dashboard_shows_todays_income_per_source(): void
    {
        $this->entry(TreasuryTransaction::CATEGORY_GAME, 40);

        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('دخل اليوم حسب المصدر')
            ->assertSee('حجز لعبة')
            ->assertSee('40.00');
    }
}
