<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingHubController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GameController as AdminGameController;
use App\Http\Controllers\Admin\GenreController;
use App\Http\Controllers\Admin\GuideController;
use App\Http\Controllers\Admin\MovieController as AdminMovieController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PlayTimeController;
use App\Http\Controllers\Admin\ScanController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShowtimeController;
use App\Http\Controllers\Admin\TournamentController;
use App\Http\Controllers\Admin\TreasuryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\CafeController;
use App\Http\Controllers\ClubController;
<<<<<<< HEAD
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
=======
>>>>>>> fb36200 (feat: add verification page for bookings with QR code display)
use App\Http\Controllers\GameController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\TvController;
use App\Http\Controllers\VerifyController;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', function (\Illuminate\Http\Request $request, string $locale) {
    abort_unless(in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED, true), 404);
    $request->session()->put('locale', $locale);
    cookie()->queue(cookie('cp_locale', $locale, 60 * 24 * 365));
    app()->setLocale($locale);

    $to = (string) $request->query('to');

    return redirect()->to($to !== '' && str_starts_with($to, url('/')) ? $to : url('/'));
})->name('locale.switch');

Route::redirect('/', '/movies')->name('home');

Route::get('/movies', [MovieController::class, 'index'])->name('movies.index');
Route::get('/movies/{movie}', [MovieController::class, 'show'])->name('movies.show');
Route::post('/movies/{movie}/book', [MovieController::class, 'book'])->name('movies.book');
Route::get('/tickets/{ref}', [MovieController::class, 'ticket'])->name('movies.ticket');

Route::get('/qr/{ref}', [QrController::class, 'show'])->name('qr.show');
Route::get('/verify/{ref}', [VerifyController::class, 'show'])->name('verify.show');
Route::get('/tv', [TvController::class, 'index'])->name('tv.index');
Route::get('/media/{video}', [MediaController::class, 'stream'])->name('media.stream');

Route::get('/games', [GameController::class, 'index'])->name('site.games');
Route::post('/games/{game}/book', [GameController::class, 'book'])->name('games.book');

Route::get('/club', fn () => response()->file(public_path('site/club.html')))->name('site.club');
Route::post('/club/book', [ClubController::class, 'book'])->name('club.book');

Route::get('/cafe', fn () => response()->file(public_path('site/cafe.html')))->name('site.cafe');
Route::post('/cafe/book', [CafeController::class, 'book'])->name('cafe.book');

Route::get('/home', HomeController::class)->name('site.home');

/*
|--------------------------------------------------------------------------
| Admin console (custom panel — replaces the former Filament panel)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('login.attempt');
    });

    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('guide', GuideController::class)->name('guide');

        Route::get('scan', [ScanController::class, 'index'])->name('scan.index');
        Route::post('scan', [ScanController::class, 'lookup'])->name('scan.lookup');

        foreach (['bookings' => 'movie', 'game-bookings' => 'game', 'club-bookings' => 'club', 'cafe-bookings' => 'cafe'] as $uri => $type) {
            Route::get($uri, [BookingHubController::class, 'index'])
                ->defaults('type', $type)
                ->name($uri . '.index');
        }

        $bookingTypes = 'movie|game|club|cafe';
        Route::get('bookings/{type}/{id}', [BookingHubController::class, 'show'])->whereIn('type', explode('|', $bookingTypes))->name('bookings.show');
        Route::post('bookings/{type}/{id}/pay', [BookingHubController::class, 'pay'])->whereIn('type', explode('|', $bookingTypes))->name('bookings.pay');
        Route::post('bookings/{type}/{id}/attend', [BookingHubController::class, 'attend'])->whereIn('type', explode('|', $bookingTypes))->name('bookings.attend');
        Route::delete('bookings/{type}/{id}', [BookingHubController::class, 'destroy'])->whereIn('type', explode('|', $bookingTypes))->name('bookings.destroy');

        Route::middleware('treasury')->group(function () {
            Route::get('treasury', [TreasuryController::class, 'index'])->name('treasury.index');
            Route::post('treasury/out', [TreasuryController::class, 'storeOut'])->name('treasury.out');
            Route::get('treasury/closing', [TreasuryController::class, 'closing'])->name('treasury.closing');
            Route::post('treasury/closing', [TreasuryController::class, 'close'])->name('treasury.close');
            Route::post('payments/{payment}/refund', [PaymentController::class, 'refund'])->name('payments.refund');
        });

        Route::middleware('content')->group(function () {
            Route::get('movies', [AdminMovieController::class, 'index'])->name('movies.index');
            Route::get('movies/create', [AdminMovieController::class, 'create'])->name('movies.create');
            Route::post('movies', [AdminMovieController::class, 'store'])->name('movies.store');
            Route::get('movies/{movie}/edit', [AdminMovieController::class, 'edit'])->name('movies.edit');
            Route::put('movies/{movie}', [AdminMovieController::class, 'update'])->name('movies.update');
            Route::delete('movies/{movie}', [AdminMovieController::class, 'destroy'])->name('movies.destroy');
            Route::post('movies/{movie}/videos', [AdminMovieController::class, 'storeVideo'])->name('movies.videos.store');
            Route::delete('movies/{movie}/videos/{video}', [AdminMovieController::class, 'destroyVideo'])->name('movies.videos.destroy');

            Route::get('videos', [VideoController::class, 'index'])->name('videos.index');
            Route::post('videos/{video}/toggle', [VideoController::class, 'toggle'])->name('videos.toggle');
            Route::delete('videos/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');

            Route::get('genres', [GenreController::class, 'index'])->name('genres.index');
            Route::post('genres', [GenreController::class, 'store'])->name('genres.store');
            Route::put('genres/{genre}', [GenreController::class, 'update'])->name('genres.update');
            Route::delete('genres/{genre}', [GenreController::class, 'destroy'])->name('genres.destroy');

            Route::get('packages', [PackageController::class, 'index'])->name('packages.index');
            Route::post('packages', [PackageController::class, 'store'])->name('packages.store');
            Route::put('packages/{package}', [PackageController::class, 'update'])->name('packages.update');
            Route::delete('packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');

            Route::get('showtimes', [ShowtimeController::class, 'index'])->name('showtimes.index');
            Route::post('showtimes', [ShowtimeController::class, 'store'])->name('showtimes.store');
            Route::post('showtimes/duplicate', [ShowtimeController::class, 'duplicateDay'])->name('showtimes.duplicate');
            Route::put('showtimes/{showtime}', [ShowtimeController::class, 'update'])->name('showtimes.update');
            Route::delete('showtimes/{showtime}', [ShowtimeController::class, 'destroy'])->name('showtimes.destroy');

            Route::get('games', [AdminGameController::class, 'index'])->name('games.index');
            Route::get('games/create', [AdminGameController::class, 'create'])->name('games.create');
            Route::post('games', [AdminGameController::class, 'store'])->name('games.store');
            Route::get('games/{game}/edit', [AdminGameController::class, 'edit'])->name('games.edit');
            Route::put('games/{game}', [AdminGameController::class, 'update'])->name('games.update');
            Route::delete('games/{game}', [AdminGameController::class, 'destroy'])->name('games.destroy');
            Route::post('games/{game}/toggle', [AdminGameController::class, 'toggle'])->name('games.toggle');

            Route::get('play-times', [PlayTimeController::class, 'index'])->name('play-times.index');
            Route::post('play-times', [PlayTimeController::class, 'store'])->name('play-times.store');
            Route::put('play-times/{playTime}', [PlayTimeController::class, 'update'])->name('play-times.update');
            Route::delete('play-times/{playTime}', [PlayTimeController::class, 'destroy'])->name('play-times.destroy');

            Route::get('tournaments', [TournamentController::class, 'index'])->name('tournaments.index');
            Route::get('tournaments/create', [TournamentController::class, 'create'])->name('tournaments.create');
            Route::post('tournaments', [TournamentController::class, 'store'])->name('tournaments.store');
            Route::get('tournaments/{tournament}/edit', [TournamentController::class, 'edit'])->name('tournaments.edit');
            Route::put('tournaments/{tournament}', [TournamentController::class, 'update'])->name('tournaments.update');
            Route::delete('tournaments/{tournament}', [TournamentController::class, 'destroy'])->name('tournaments.destroy');
            Route::post('tournaments/{tournament}/participants', [TournamentController::class, 'storeParticipant'])->name('tournaments.participants.store');
            Route::delete('tournaments/{tournament}/participants/{participant}', [TournamentController::class, 'destroyParticipant'])->name('tournaments.participants.destroy');
            Route::post('tournaments/{tournament}/draw', [TournamentController::class, 'draw'])->name('tournaments.draw');
            Route::post('tournaments/{tournament}/matches/{match}/score', [TournamentController::class, 'score'])->name('tournaments.score');

            Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
            Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
            Route::put('announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
            Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        });
    });
});
