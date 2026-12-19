<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\EquipmentController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site (SDG 2 Zero Hunger)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/snapshot.json', [HomeController::class, 'snapshotJson'])->middleware('throttle:track')->name('home.snapshot');

Route::get('/about', [DocsController::class, 'about'])->name('about');
Route::get('/how-it-works', [DocsController::class, 'howItWorks'])->name('how');
Route::get('/features', [DocsController::class, 'features'])->name('features');
Route::get('/version-notes', [DocsController::class, 'versionNotes'])->name('versions');

Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/articles/{article}', [ArticleController::class, 'show'])->name('articles.show');
Route::post('/articles/{article}/share', [ArticleController::class, 'share'])->middleware('throttle:interact')->name('articles.share');

Route::get('/faq', [FaqController::class, 'index'])->name('faq');

Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

Route::get('/testimonials', [TestimonialController::class, 'index'])->name('testimonials');
Route::post('/testimonials', [TestimonialController::class, 'store'])->middleware('throttle:interact')->name('testimonials.store');

Route::post('/track/duration', [TrackController::class, 'duration'])->middleware('throttle:track')->name('track.duration');

/*
|--------------------------------------------------------------------------
| Accounts
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:auth');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:auth');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:auth')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:auth')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])->middleware('throttle:auth')->name('verification.send');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profile/preferences', [ProfileController::class, 'updatePreferences'])->name('profile.preferences');
    Route::put('/profile/sms', [ProfileController::class, 'updateSms'])->name('profile.sms');
    Route::post('/profile/sms/test', [ProfileController::class, 'testSms'])->middleware(['verified', 'throttle:3,10'])->name('profile.sms.test');
});

// Article likes are restricted to verified, approved Farm Staff and Owner accounts.
Route::middleware(['auth', 'verified', 'can:use-dashboard', 'throttle:interact'])->group(function () {
    Route::post('/articles/{article}/like', [ArticleController::class, 'like'])->name('articles.like');
});

// Public article comments are open to guests and all signed-in users (rate-limited).
Route::post('/articles/{article}/comments', [ArticleController::class, 'comment'])
    ->middleware('throttle:5,1')
    ->name('articles.comment');

/*
|--------------------------------------------------------------------------
| Private greenhouse dashboard (approved Farm Staff and Owner/Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'can:use-dashboard'])->prefix('dashboard')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/latest', [DashboardController::class, 'latest'])->name('dashboard.api.latest');
    Route::get('/api/history', [DashboardController::class, 'historyData'])->name('dashboard.api.history');

    Route::get('/history', [DashboardController::class, 'history'])->name('dashboard.history');
    Route::get('/export', [DashboardController::class, 'export'])->name('dashboard.export');

    Route::get('/alerts', [DashboardController::class, 'alerts'])->name('dashboard.alerts');
    Route::post('/alerts/{alert}/acknowledge', [DashboardController::class, 'acknowledge'])->name('dashboard.alerts.acknowledge');

    Route::get('/equipment', [EquipmentController::class, 'index'])->name('dashboard.equipment');
    Route::post('/equipment/emergency-stop', [EquipmentController::class, 'emergencyStop'])->name('dashboard.equipment.stop');
    Route::post('/equipment/emergency-release', [EquipmentController::class, 'emergencyRelease'])->middleware('can:administer')->name('dashboard.equipment.release');
    Route::post('/equipment/{equipment}', [EquipmentController::class, 'toggle'])->name('dashboard.equipment.toggle');

    Route::get('/targets', [DashboardController::class, 'targets'])->name('dashboard.targets');
    Route::put('/targets', [DashboardController::class, 'updateTargets'])->middleware('can:administer')->name('dashboard.targets.update');
});

/*
|--------------------------------------------------------------------------
| Owner/Admin area
|--------------------------------------------------------------------------
*/
// Owner Task Management
Route::middleware(['auth', 'verified', 'can:administer'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/tasks', [App\Http\Controllers\Admin\TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [App\Http\Controllers\Admin\TaskController::class, 'store'])->name('tasks.store');
    Route::delete('/tasks/{task}', [App\Http\Controllers\Admin\TaskController::class, 'destroy'])->name('tasks.destroy');
});

// Staff Dashboard Task Operations
Route::middleware(['auth', 'verified', 'can:use-dashboard'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/tasks', [App\Http\Controllers\Dashboard\TaskController::class, 'index'])->name('tasks.index');
    Route::patch('/tasks/{task}', [App\Http\Controllers\Dashboard\TaskController::class, 'update'])->name('tasks.update');
});

Route::middleware(['auth', 'verified', 'can:administer'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\AnalyticsController::class, 'index'])->name('analytics');
    Route::get('/ai-intelligence', [App\Http\Controllers\AiIntelligenceController::class, 'index'])->name('ai-intelligence');
    Route::post('/ai-intelligence/analyze', [App\Http\Controllers\AiIntelligenceController::class, 'analyze'])->name('ai-intelligence.analyze');
    Route::post('/ai-intelligence/ask', [App\Http\Controllers\AiIntelligenceController::class, 'ask'])->name('ai-intelligence.ask');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users');
    Route::patch('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');

    Route::resource('articles', Admin\ArticleController::class)->except('show');

    Route::get('/faqs', [Admin\FaqController::class, 'index'])->name('faqs');
    Route::post('/faqs', [Admin\FaqController::class, 'store'])->name('faqs.store');
    Route::put('/faqs/{faq}', [Admin\FaqController::class, 'update'])->name('faqs.update');
    Route::delete('/faqs/{faq}', [Admin\FaqController::class, 'destroy'])->name('faqs.destroy');

    Route::get('/testimonials', [Admin\TestimonialController::class, 'index'])->name('testimonials');
    Route::post('/testimonials', [Admin\TestimonialController::class, 'store'])->name('testimonials.store');
    Route::patch('/testimonials/{testimonial}', [Admin\TestimonialController::class, 'update'])->name('testimonials.update');
    Route::delete('/testimonials/{testimonial}', [Admin\TestimonialController::class, 'destroy'])->name('testimonials.destroy');

    Route::get('/messages', [Admin\MessageController::class, 'index'])->name('messages');
    Route::get('/messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
    Route::patch('/messages/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');

    Route::get('/audit', [Admin\LogController::class, 'audit'])->name('audit');
    Route::get('/errors', [Admin\LogController::class, 'errors'])->middleware('can:super-admin')->name('errors');
    Route::get('/sms', [Admin\LogController::class, 'sms'])->name('sms');
});

/*
|--------------------------------------------------------------------------
| Smart Operations & Content Assistants (Owner/Admin only)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'can:administer'])->prefix('dashboard')->group(function () {
    Route::post('/tasks/suggest', [Admin\TaskController::class, 'suggest'])->name('dashboard.tasks.suggest');
    Route::post('/inbox/{message}/triage', [Admin\MessageController::class, 'triage'])->name('dashboard.inbox.triage');
    Route::post('/cms/draft-field-note', [Admin\ArticleController::class, 'draftFieldNote'])->name('dashboard.cms.draft-field-note');
});
