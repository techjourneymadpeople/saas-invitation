# Dokumentasi Pola Multi-Tenant

Dokumen ini menjelaskan pola implementasi multi-tenant (single database, shared schema) pada SaaS Undangan Digital.

---

## 1. Model Data & Tabel Inti

- **`tenants`** ([Tenant.php](../app/Models/Tenant.php)):
  - `name`, `slug` (unik global), `type` (`TenantType`: `personal`, `wo`, `reseller`, `institution`), `owner_id`, `custom_domain` (nullable, unik), `branding` (JSON), `status` (`TenantStatus`: `active`, `suspended`, `inactive`), serta `softDeletes`.
- **`tenant_user`**:
  - Tabel pivot keanggotaan dengan pasangan unik `(tenant_id, user_id)`. Satu user dapat tergabung di banyak tenant (mis. WO/EO atau staf).
- **`users.current_tenant_id`**:
  - Menyimpan ID tenant yang sedang aktif dipilih user. Nilai ini **tidak pernah dipercaya langsung** tanpa verifikasi keanggotaan oleh middleware `SetTenantContext`.

---

## 2. Konteks Tenant & Isolasi Query (`TenantContext` + `BelongsToTenant`)

- **`TenantContext`** ([TenantContext.php](../app/Support/TenantContext.php)):
  - Service singleton yang menyimpan instance `Tenant` aktif pada request atau proses saat ini (`set()`, `get()`, `id()`, `clear()`).
- **Trait `BelongsToTenant`** ([BelongsToTenant.php](../app/Traits/BelongsToTenant.php)):
  - Dipasang pada seluruh model milik tenant (mis. `MediaFile`, dan entitas acara/tamu/undangan pada fase berikutnya).
  - **Global Scope (`tenant`)**: Jika `TenantContext::id() !== null`, setiap query otomatis menambahkan `where <table>.tenant_id = <tenant_id>`.
  - **Auto-fill (`creating`)**: Jika `tenant_id` belum diisi dan `TenantContext::id() !== null`, kolom `tenant_id` otomatis diisi.
  - **Model Platform**: `Article`, `Category`, `Menu`, `Lead`, dan aset platform (`tenant_id = null`) **tidak** dibatasi `BelongsToTenant` saat diakses dari `/admin` (di mana `TenantContext` kosong).
  - **Larangan `withoutGlobalScopes()`**: Jangan memakai `withoutGlobalScopes()` di kode tenant `/app`. Hanya diperbolehkan di kode admin platform dengan komentar alasan yang jelas.

---

## 3. Middleware `SetTenantContext` & Pindah Tenant

- **Middleware `SetTenantContext`** ([SetTenantContext.php](../app/Http/Middleware/SetTenantContext.php)):
  - Diterapkan pada seluruh rute `/app` di [routes/app.php](../routes/app.php).
  - Memverifikasi bahwa `user->current_tenant_id` benar-benar terdaftar di `tenant_user` dan berstatus `active`.
  - Jika `current_tenant_id` kosong atau tidak valid (mis. manipulasi IDOR atau keanggotaan dicabut), middleware melakukan fallback ke tenant aktif pertama milik user (serta memperbarui `current_tenant_id`), atau mengembalikan `403` jika user tidak memiliki tenant aktif.
  - Menyetel `TenantContext`, `PermissionRegistrar::setPermissionsTeamId($tenant->id)`, serta membagikan `$currentTenant` dan `$userTenants` ke view.
- **Pindah Tenant (`POST /app/tenants/switch`)**:
  - Ditangani oleh `TenantSwitchController` ([TenantSwitchController.php](../app/Http/Controllers/App/TenantSwitchController.php)) dan `SwitchTenantRequest`.
  - Memvalidasi keanggotaan & status `active` pada `tenant_id` tujuan sebelum memperbarui `current_tenant_id` (mengembalikan `403` jika bukan anggota).

---

## 4. Spatie Permission Teams (`tenant_id`)

- `config/permission.php` mengaktifkan `'teams' => true` dengan `'team_foreign_key' => 'tenant_id'`.
- **Definisi Role Global**: `RolePermissionSeeder` membuat seluruh role dengan `roles.tenant_id = null` sehingga dapat dipakai lintas tenant.
- **Role Platform (`tenant_id = 0`)**: `super-admin`, `admin`, `editor`, `user` di-assign pada `tenant_id = 0`. `Gate::before` di `AppServiceProvider` mengecek `super-admin` pada `tenant_id = 0` agar tetap berlaku global meski konteks tenant sedang aktif.
- **Role Tenant (`tenant_id = <id>`)**: `tenant-owner`, `tenant-staff`, `checkin-operator` di-assign per `tenant_id` sehingga user dapat memiliki role berbeda di tenant A dan tenant B.

---

## 5. Media & Activity Log Per Tenant

- **`media_files`**: Memiliki kolom `tenant_id`, `size_bytes`, dan `usage`. Aset platform memiliki `tenant_id = null`.
- **`<x-media-picker>`**: Otomatis mengarah ke `app.media.api` dan `app.media.store` ketika dirender di rute `app.*` sehingga daftar dan unggahan media terisolasi per tenant.
- **Activity Log**: Hook `Activity::saving()` di `AppServiceProvider` otomatis menyisipkan `'tenant_id'` ke dalam kolom `properties` selama `TenantContext` aktif.

---

## 6. Pengujian Isolasi Tenant

Gunakan trait helper [CreatesTenantUsers.php](../tests/Concerns/CreatesTenantUsers.php) pada Feature test untuk membuat tenant & user uji dengan cepat:

- `createTenantWithUser($userAttributes, $tenantAttributes, $role)` — membuat user, tenant, pivot `tenant_user`, `current_tenant_id`, dan role.
- `attachUserToTenant($user, $tenant, $role, $setAsCurrent)` — menambahkan user ke tenant lain.
- `actingAsTenant($user, $tenant)` — mengaktifkan `TenantContext`, `PermissionRegistrar`, dan login sebagai user pada tenant tersebut.

Contoh suite test isolasi lengkap tersedia di [TenantIsolationSuiteTest.php](../tests/Feature/TenantIsolationSuiteTest.php).
