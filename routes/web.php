<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AiProviderController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\PromoCodeController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TemplateCategoryController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VisitorReportController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\PublicInvitationController;
use Illuminate\Support\Facades\Route;

// Halaman Marketing Publik (tanpa tenant & tanpa BelongsToTenant)
Route::get('/', [MarketingController::class, 'home'])->name('home');
Route::get('/fitur', [MarketingController::class, 'features'])->name('marketing.features');
Route::get('/harga', [MarketingController::class, 'pricing'])->name('marketing.pricing');
Route::get('/template', [MarketingController::class, 'templates'])->name('marketing.templates');
Route::get('/template/{slug}/demo', [MarketingController::class, 'demoTemplate'])->name('marketing.templates.demo');
Route::post('/template/{slug}/pakai', [MarketingController::class, 'useTemplate'])->name('marketing.templates.use');
Route::get('/blog', [MarketingController::class, 'blog'])->name('marketing.blog');
Route::get('/blog/{slug}', [MarketingController::class, 'blogShow'])->name('marketing.blog.show');
Route::get('/kontak', [MarketingController::class, 'contact'])->name('marketing.contact');
Route::post('/kontak', [MarketingController::class, 'submitContact'])
    ->middleware('throttle:public-contact')
    ->name('marketing.contact.store');
Route::get('/sitemap.xml', [MarketingController::class, 'sitemap'])->name('marketing.sitemap');
Route::get('/robots.txt', [MarketingController::class, 'robots'])->name('marketing.robots');

// Admin Panel Routes (Protected by Auth)
Route::prefix('admin')->middleware(['auth'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });

    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->middleware(['role_or_permission:super-admin|dashboard-access'])->name('admin.dashboard');

    // Pusat Notifikasi (Database Channel)
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('admin.notifications.unread-count');
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('admin.notifications.mark-all-read');
    Route::delete('notifications/clear-read', [NotificationController::class, 'clearRead'])->name('admin.notifications.clear-read');
    Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('admin.notifications.read');
    Route::delete('notifications/{id}', [NotificationController::class, 'destroy'])->name('admin.notifications.destroy');
    Route::get('notifications', [NotificationController::class, 'index'])->name('admin.notifications.index');

    // Profil Pengguna (Edit Profile)
    Route::get('profile', [ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('admin.profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('admin.profile.password.update');

    // Laporan Leads (Prospek / Inquiries)
    Route::get('leads/export', [LeadController::class, 'export'])
        ->middleware(['role_or_permission:super-admin|lead-export|lead-access'])
        ->name('admin.leads.export');
    Route::get('leads/{lead}', [LeadController::class, 'show'])
        ->middleware(['role_or_permission:super-admin|lead-detail|lead-access'])
        ->name('admin.leads.show');
    Route::put('leads/{lead}', [LeadController::class, 'update'])
        ->middleware(['role_or_permission:super-admin|lead-update|lead-access'])
        ->name('admin.leads.update');
    Route::delete('leads/{lead}', [LeadController::class, 'destroy'])
        ->middleware(['role_or_permission:super-admin|lead-delete|lead-access'])
        ->name('admin.leads.destroy');
    Route::get('leads', [LeadController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|lead-access'])
        ->name('admin.leads.index');

    // Laporan Visitor (Google Analytics 4)
    Route::get('visitors', [VisitorReportController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|visitor-access'])
        ->name('admin.visitors.index');
    Route::post('visitors/refresh', [VisitorReportController::class, 'refresh'])
        ->middleware(['role_or_permission:super-admin|visitor-refresh|visitor-access'])
        ->name('admin.visitors.refresh');

    // Manajemen Pengguna (CRUD)
    Route::resource('users', UserController::class)
        ->middleware(['role_or_permission:super-admin|user-access'])
        ->names('admin.users');

    // Manajemen Peran (Roles) & Matriks Hak Akses
    Route::get('roles/matrix', [RoleController::class, 'matrix'])
        ->middleware(['role_or_permission:super-admin|role-matrix|role-access'])
        ->name('admin.roles.matrix');
    Route::post('roles/matrix', [RoleController::class, 'updateMatrix'])
        ->middleware(['role_or_permission:super-admin|role-matrix|role-access'])
        ->name('admin.roles.matrix.update');
    Route::resource('roles', RoleController::class)
        ->middleware(['role_or_permission:super-admin|role-access'])
        ->names('admin.roles');

    // Manajemen Hak Akses (Permissions)
    Route::resource('permissions', PermissionController::class)
        ->middleware(['role_or_permission:super-admin|permission-access|role-access'])
        ->names('admin.permissions');

    // Manajemen Menu (CRUD)
    Route::resource('menus', MenuController::class)
        ->middleware(['role_or_permission:super-admin|menu-access'])
        ->names('admin.menus');

    // Manajemen Artikel & Kategori (Blog & SEO)
    Route::resource('categories', CategoryController::class)
        ->middleware(['role_or_permission:super-admin|category-access'])
        ->names('admin.categories');
    Route::resource('articles', ArticleController::class)
        ->middleware(['role_or_permission:super-admin|article-access'])
        ->names('admin.articles');

    // Media Library (CRUD & Modal API)
    Route::get('media/api', [MediaController::class, 'apiList'])
        ->middleware(['role_or_permission:super-admin|media-access'])
        ->name('admin.media.api');
    Route::post('media/bulk-destroy', [MediaController::class, 'bulkDestroy'])
        ->middleware(['role_or_permission:super-admin|media-delete|media-access'])
        ->name('admin.media.bulk-destroy');
    Route::resource('media', MediaController::class)
        ->middleware(['role_or_permission:super-admin|media-access'])
        ->names('admin.media');

    // Pengaturan Web (Spatie Settings)
    Route::get('settings', [SettingController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|setting-access'])
        ->name('admin.settings.index');
    Route::put('settings/web', [SettingController::class, 'updateWeb'])
        ->middleware(['role_or_permission:super-admin|setting-update|setting-access'])
        ->name('admin.settings.web.update');
    Route::put('settings/localization', [SettingController::class, 'updateLocalization'])
        ->middleware(['role_or_permission:super-admin|setting-update|setting-access'])
        ->name('admin.settings.localization.update');
    Route::put('settings/system', [SettingController::class, 'updateSystem'])
        ->middleware(['role_or_permission:super-admin|setting-update|setting-access'])
        ->name('admin.settings.system.update');
    Route::put('settings/branding', [SettingController::class, 'updateBranding'])
        ->middleware(['role_or_permission:super-admin|setting-update|setting-access'])
        ->name('admin.settings.branding.update');
    Route::post('settings/clear-cache', [SettingController::class, 'clearCache'])
        ->middleware(['role_or_permission:super-admin|setting-cache-clear|setting-access'])
        ->name('admin.settings.cache.clear');

    // Audit Activity Log
    Route::delete('activity-logs/clear', [ActivityLogController::class, 'clear'])
        ->middleware(['role_or_permission:super-admin|activity-log-clear|activity-log-delete'])
        ->name('admin.activity-logs.clear');
    Route::get('activity-logs/{activity}', [ActivityLogController::class, 'show'])
        ->middleware(['role_or_permission:super-admin|activity-log-detail|activity-log-access'])
        ->name('admin.activity-logs.show');
    Route::get('activity-logs', [ActivityLogController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|activity-log-access'])
        ->name('admin.activity-logs.index');

    // Backup Database & Assets
    Route::get('backups', [BackupController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|backup-access'])
        ->name('admin.backups.index');
    Route::post('backups', [BackupController::class, 'create'])
        ->middleware(['role_or_permission:super-admin|backup-create|backup-access'])
        ->name('admin.backups.create');
    Route::get('backups/download/{fileName}', [BackupController::class, 'download'])
        ->middleware(['role_or_permission:super-admin|backup-download|backup-access'])
        ->name('admin.backups.download');
    Route::delete('backups/{fileName}', [BackupController::class, 'destroy'])
        ->middleware(['role_or_permission:super-admin|backup-delete|backup-access'])
        ->name('admin.backups.destroy');

    // Pengaturan AI Providers (Dinamis Multi-Provider, khusus Super Admin)
    Route::middleware(['role:super-admin'])->group(function () {
        Route::get('ai-providers', [AiProviderController::class, 'index'])->name('admin.ai-providers.index');
        Route::post('ai-providers', [AiProviderController::class, 'store'])->name('admin.ai-providers.store');
        Route::put('ai-providers/{aiProvider}', [AiProviderController::class, 'update'])->name('admin.ai-providers.update');
        Route::post('ai-providers/{aiProvider}/default', [AiProviderController::class, 'setDefault'])->name('admin.ai-providers.default');
        Route::post('ai-providers/{aiProvider}/test', [AiProviderController::class, 'test'])->name('admin.ai-providers.test');
        Route::delete('ai-providers/{aiProvider}', [AiProviderController::class, 'destroy'])->name('admin.ai-providers.destroy');
    });

    // Master Template & AI Template Studio
    Route::get('templates', [TemplateController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|template-access|template-builder'])
        ->name('admin.templates.index');
    Route::get('templates/create', [TemplateController::class, 'create'])
        ->middleware(['role_or_permission:super-admin|template-create'])
        ->name('admin.templates.create');
    Route::post('templates', [TemplateController::class, 'store'])
        ->middleware(['role_or_permission:super-admin|template-create'])
        ->name('admin.templates.store');
    Route::get('templates/{template}/edit', [TemplateController::class, 'edit'])
        ->middleware(['role_or_permission:super-admin|template-update|template-access'])
        ->name('admin.templates.edit');
    Route::put('templates/{template}', [TemplateController::class, 'update'])
        ->middleware(['role_or_permission:super-admin|template-update'])
        ->name('admin.templates.update');
    Route::post('templates/{template}/revise-ai', [TemplateController::class, 'reviseWithAi'])
        ->middleware(['role_or_permission:super-admin|template-update'])
        ->name('admin.templates.revise-ai');
    Route::get('templates/{template}/preview', [TemplateController::class, 'preview'])
        ->middleware(['role_or_permission:super-admin|template-access|template-update'])
        ->name('admin.templates.preview');
    Route::post('templates/{template}/publish', [TemplateController::class, 'publish'])
        ->middleware(['role_or_permission:super-admin|template-update'])
        ->name('admin.templates.publish');
    Route::post('templates/{template}/archive', [TemplateController::class, 'archive'])
        ->middleware(['role_or_permission:super-admin|template-update'])
        ->name('admin.templates.archive');
    Route::delete('templates/{template}', [TemplateController::class, 'destroy'])
        ->middleware(['role_or_permission:super-admin|template-delete'])
        ->name('admin.templates.destroy');

    // Kategori & Gaya Desain Template (Dinamis)
    Route::get('template-categories', [TemplateCategoryController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|template-access|template-update'])
        ->name('admin.template-categories.index');
    Route::post('template-categories', [TemplateCategoryController::class, 'store'])
        ->middleware(['role_or_permission:super-admin|template-create|template-update'])
        ->name('admin.template-categories.store');
    Route::put('template-categories/{templateCategory}', [TemplateCategoryController::class, 'update'])
        ->middleware(['role_or_permission:super-admin|template-update'])
        ->name('admin.template-categories.update');
    Route::delete('template-categories/{templateCategory}', [TemplateCategoryController::class, 'destroy'])
        ->middleware(['role_or_permission:super-admin|template-delete|template-update'])
        ->name('admin.template-categories.destroy');

    Route::post('orders/{order}/refund', [OrderController::class, 'refund'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.orders.refund');

    Route::get('plans', [PlanController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.plans.index');
    Route::post('plans', [PlanController::class, 'store'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.plans.store');
    Route::get('plans/{plan}/edit', [PlanController::class, 'edit'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.plans.edit');
    Route::put('plans/{plan}', [PlanController::class, 'update'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.plans.update');
    Route::delete('plans/{plan}', [PlanController::class, 'destroy'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.plans.destroy');

    Route::get('orders', [OrderController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.orders.show');
    Route::post('orders/{order}/activate', [OrderController::class, 'activate'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.orders.activate');

    Route::get('promos', [PromoCodeController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.promos.index');
    Route::post('promos', [PromoCodeController::class, 'store'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.promos.store');
    Route::get('promos/export', [PromoCodeController::class, 'export'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.promos.export');
    Route::get('promos/{promo}/edit', [PromoCodeController::class, 'edit'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.promos.edit');
    Route::put('promos/{promo}', [PromoCodeController::class, 'update'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.promos.update');
    Route::delete('promos/{promo}', [PromoCodeController::class, 'destroy'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.promos.destroy');

    Route::get('tenants', [TenantController::class, 'index'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.tenants.index');
    Route::get('tenants/{tenant}', [TenantController::class, 'show'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.tenants.show');
    Route::get('tenants/{tenant}/edit', [TenantController::class, 'edit'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.tenants.edit');
    Route::put('tenants/{tenant}', [TenantController::class, 'update'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.tenants.update');
    Route::post('tenants/{tenant}/toggle-status', [TenantController::class, 'toggleStatus'])
        ->middleware(['role_or_permission:super-admin|admin'])
        ->name('admin.tenants.toggle-status');
    Route::post('tenants/{tenant}/impersonate', [TenantController::class, 'impersonate'])
        ->middleware(['role_or_permission:super-admin|tenants.impersonate'])
        ->name('admin.tenants.impersonate');
});

Route::post('/app/impersonation/stop', [TenantController::class, 'stopImpersonation'])
    ->middleware(['auth'])
    ->name('app.impersonation.stop');

// Halaman Pratinjau Bertoken (Draft maupun Terbit, tidak diindeks search engine)
Route::get('/preview/{slug}', [PublicInvitationController::class, 'preview'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->middleware('throttle:60,1')
    ->name('public.invitation.preview');

// Halaman Undangan Publik (harus berada di paling bawah agar tidak menimpa rute sistem/admin/app)
Route::get('/{slug}', [PublicInvitationController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->middleware('throttle:120,1')
    ->name('public.invitation.show');
