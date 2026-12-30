<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Showtime;
use App\Models\TreasuryClosing;
use App\Models\TreasuryTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminConsoleTest extends TestCase
{
    use RefreshDatabase;

    private function seedMovie(): Booking
    {
        $genre = Genre::create(['name' => 'أكشن']);
        $package = Package::create(['name' => 'عادية', 'seats_count' => 1, 'includes' => 'مقعد']);
        $movie = Movie::create([
            'name' => 'فيلم الاختبار', 'genre_id' => $genre->id, 'duration' => 120,
            'rating' => 8.0, 'status' => Movie::STATUS_AVAILABLE,
        ]);
        $movie->packages()->attach($package->id, ['price' => 40]);
        $showtime = Showtime::create([
            'movie_id' => $movie->id, 'day_of_week' => now()->dayOfWeek,
            'start_time' => '18:00', 'end_time' => '20:00', 'capacity' => 100,
        ]);

        return Booking::create([
            'booking_ref' => 'CP-TEST01',
            'movie_id' => $movie->id,
            'showtime_id' => $showtime->id,
            'package_id' => $package->id,
            'show_date' => now()->toDateString(),
            'full_name' => 'سالم عبد الله محمد',
            'birthdate' => '1990-01-01',
            'country_code' => '+218',
            'country_name' => 'ليبيا',
            'phone' => '0910000000',
            'whatsapp_country_code' => '+218',
            'whatsapp' => '0910000000',
            'price' => 40,
            'payment_status' => Booking::PAYMENT_PENDING,
            'attendance_status' => Booking::ATTENDANCE_PENDING,
        ]);
    }

    public function test_every_admin_get_page_renders(): void
    {
        $booking = $this->seedMovie();
        $admin = User::factory()->create();

        $urls = [
            '/admin', '/admin/scan', '/admin/bookings', '/admin/game-bookings',
            '/admin/club-bookings', '/admin/cafe-bookings', '/admin/treasury',
            '/admin/treasury/closing', '/admin/movies', '/admin/movies/create',
            "/admin/movies/{$booking->movie_id}/edit", '/admin/videos', '/admin/genres',
            '/admin/packages', '/admin/showtimes', '/admin/games', '/admin/games/create',
            '/admin/play-times', '/admin/tournaments', '/admin/tournaments/create',
            '/admin/announcements', '/admin/users', '/admin/settings', '/admin/guide',
            "/admin/bookings/movie/{$booking->id}",
        ];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_login_flow_works(): void
    {
        $user = User::factory()->create(['email' => 'boss@cinema.test']);

        $this->get('/admin/login')->assertOk()->assertSee('لوحة الإدارة');

        $this->post('/admin/login', ['email' => 'boss@cinema.test', 'password' => 'password'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create(['email' => 'off@cinema.test', 'is_active' => false]);

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => 'off@cinema.test', 'password' => 'password'])
            ->assertRedirect('/admin/login');

        $this->assertGuest();
    }

    public function test_staff_role_is_blocked_from_treasury_and_content(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get('/admin')->assertOk();
        $this->actingAs($staff)->get('/admin/treasury')->assertForbidden();
        $this->actingAs($staff)->get('/admin/movies')->assertForbidden();
        $this->actingAs($staff)->get('/admin/bookings')->assertOk();
    }

    public function test_cashier_can_open_treasury_but_not_content(): void
    {
        $cashier = User::factory()->cashier()->create();

        $this->actingAs($cashier)->get('/admin/treasury')->assertOk();
        $this->actingAs($cashier)->get('/admin/treasury/closing')->assertOk();
        $this->actingAs($cashier)->get('/admin/settings')->assertForbidden();
    }

    public function test_scan_lookup_finds_the_booking(): void
    {
        $booking = $this->seedMovie();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post('/admin/scan', ['ref' => $booking->verificationUrl()])
            ->assertOk()
            ->assertSee('CP-TEST01')
            ->assertSee('سالم عبد الله محمد');
    }

    public function test_confirming_payment_records_payment_and_treasury_entry(): void
    {
        $booking = $this->seedMovie();
        $admin = User::factory()->create();
        Setting::put(Setting::TREASURY_OPENING_BALANCE, 100);

        $this->actingAs($admin)
            ->post("/admin/bookings/movie/{$booking->id}/pay", [
                'amount' => 40,
                'method' => 'cash',
            ])
            ->assertRedirect();

        $this->assertSame('paid', $booking->fresh()->payment_status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('treasury_transactions', [
            'direction' => 'in',
            'category' => TreasuryTransaction::CATEGORY_MOVIE,
            'amount' => 40,
        ]);

        $this->actingAs($admin)->get('/admin/treasury')->assertOk()->assertSee('140.00');
    }

    public function test_refund_moves_money_out_and_reopens_the_booking(): void
    {
        $booking = $this->seedMovie();
        $admin = User::factory()->create();

        $this->actingAs($admin)->post("/admin/bookings/movie/{$booking->id}/pay", [
            'amount' => 40,
            'method' => 'cash',
        ]);

        $payment = Payment::firstOrFail();

        $this->actingAs($admin)
            ->post("/admin/payments/{$payment->id}/refund")
            ->assertRedirect();

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
        $this->assertSame('pending', $booking->fresh()->payment_status);
        $this->assertDatabaseHas('treasury_transactions', ['direction' => 'out', 'amount' => 40]);
        $this->assertSame(0.0, app(\App\Services\TreasuryService::class)->balance());
    }

    public function test_attendance_requires_a_paid_booking(): void
    {
        $booking = $this->seedMovie();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post("/admin/bookings/movie/{$booking->id}/attend")
            ->assertSessionHas('error');

        $this->assertSame('pending', $booking->fresh()->attendance_status);

        $this->actingAs($admin)->post("/admin/bookings/movie/{$booking->id}/pay", ['amount' => 40, 'method' => 'cash']);
        $this->actingAs($admin)->post("/admin/bookings/movie/{$booking->id}/attend")->assertSessionHas('status');

        $this->assertSame('attended', $booking->fresh()->attendance_status);
    }

    public function test_qr_endpoint_returns_svg(): void
    {
        $booking = $this->seedMovie();

        $response = $this->get("/qr/{$booking->booking_ref}")->assertOk();

        $this->assertStringContainsString('image/svg+xml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $response->getContent());
    }

    public function test_verification_page_requires_a_valid_signature(): void
    {
        $booking = $this->seedMovie();

        $this->get($booking->verificationUrl())->assertOk()->assertSee('CP-TEST01');
        $this->get("/verify/{$booking->booking_ref}")->assertForbidden();
    }

    public function test_daily_closing_snapshots_the_balance(): void
    {
        $booking = $this->seedMovie();
        $admin = User::factory()->create();
        Setting::put(Setting::TREASURY_OPENING_BALANCE, 50);

        $this->actingAs($admin)->post("/admin/bookings/movie/{$booking->id}/pay", ['amount' => 40, 'method' => 'cash']);

        $this->actingAs($admin)
            ->post('/admin/treasury/closing', [
                'closing_date' => now()->toDateString(),
                'counted_cash' => 88,
                'notes' => 'جرد تجريبي',
            ])
            ->assertRedirect();

        $closing = TreasuryClosing::firstOrFail();

        $this->assertSame('90.00', (string) $closing->closing_balance);
        $this->assertSame('-2.00', (string) $closing->difference);
    }

    public function test_tv_screen_lists_todays_showtimes(): void
    {
        $this->seedMovie();

        $this->get('/tv')->assertOk()->assertSee('فيلم الاختبار')->assertSee('18:00');
    }

    public function test_public_booking_returns_local_qr_url(): void
    {
        $booking = $this->seedMovie();

        $response = $this->post("/movies/{$booking->movie_id}/book", [
            'showtime_id' => $booking->showtime_id,
            'package_id' => $booking->package_id,
            'show_date' => now()->toDateString(),
            'seats' => 2,
            'full_name' => 'نور الدين أحمد سالم',
            'birthdate' => '1994-04-04',
            'country_code' => '+218',
            'country_name' => 'ليبيا',
            'phone' => '0911111111',
            'whatsapp_country_code' => '+218',
            'whatsapp' => '0911111111',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('seats', 2);

        $created = Booking::where('booking_ref', '!=', $booking->booking_ref)->firstOrFail();

        $this->assertSame('/qr/' . $created->booking_ref, parse_url($response->json('qr_url'), PHP_URL_PATH));
        $this->assertSame(80.0, (float) $created->price);
    }
}
