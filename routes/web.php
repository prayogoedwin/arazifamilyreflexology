<?php

use App\Http\Controllers\CabangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiskonController;
use App\Http\Controllers\Layanan\LayananController;
use App\Http\Controllers\Layanan\LayananKategoriController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\Pelanggan\PelangganController;
use App\Http\Controllers\Pelanggan\PelangganPoinController;
use App\Http\Controllers\Penjualan\PenjualanController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PublicWeb;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RuangController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\Settings;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TerapisController;
use App\Http\Controllers\TutupKasirController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicWeb::class, 'index'])->name('home')->middleware('maintenance');

// debug
Route::get('printer', function () {
    return view('debug.printer');
});

Route::middleware(['auth'])->group(function () {
    Route::get('api-token', [UserController::class, 'getApiToken'])->name('api-token');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('permission:view-dashboard');

    Route::get('dashboard/ruang-table', [DashboardController::class, 'ruangTable'])->name('dashboard.ruang-table')->middleware('permission:view-dashboard');
    Route::get('dashboard/terapis-table', [DashboardController::class, 'terapisTable'])->name('dashboard.terapis-table')->middleware('permission:view-dashboard');

    Route::get('tutup-kasir', [TutupKasirController::class, 'index'])->name('tutup-kasir.index')->middleware('permission:view-tutup-kasir');
    Route::post('tutup-kasir/modal', [TutupKasirController::class, 'simpanModal'])->name('tutup-kasir.modal')->middleware('permission:edit-tutup-kasir');
    Route::get('tutup-kasir/cetak', [TutupKasirController::class, 'cetak'])->name('tutup-kasir.cetak')->middleware('permission:view-tutup-kasir');
    Route::get('tutup-kasir/pdf', [TutupKasirController::class, 'pdf'])->name('tutup-kasir.pdf')->middleware('permission:view-tutup-kasir');
    Route::get('tutup-kasir/excel', [TutupKasirController::class, 'excel'])->name('tutup-kasir.excel')->middleware('permission:view-tutup-kasir');

    // maintenance routes
    Route::get('maintenances', [MaintenanceController::class, 'index'])->name('maintenances.index')->middleware('permission:view-maintenances');
    Route::get('maintenances/indexTable', [MaintenanceController::class, 'indexTable'])->name('maintenances.indexTable')->middleware('permission:view-maintenances');
    Route::get('maintenances/setMaintenance', [MaintenanceController::class, 'setMaintenance'])->name('maintenances.setMaintenance')->middleware('permission:edit-maintenances');
    Route::get('maintenances/setNormal', [MaintenanceController::class, 'setNormal'])->name('maintenances.setNormal')->middleware('permission:edit-maintenances');

    Route::get('settings/profile', [Settings\ProfileController::class, 'edit'])->name('settings.profile.edit');
    Route::put('settings/profile', [Settings\ProfileController::class, 'update'])->name('settings.profile.update');
    Route::delete('settings/profile', [Settings\ProfileController::class, 'destroy'])->name('settings.profile.destroy');
    Route::get('settings/password', [Settings\PasswordController::class, 'edit'])->name('settings.password.edit');
    Route::put('settings/password', [Settings\PasswordController::class, 'update'])->name('settings.password.update');
    Route::get('settings/appearance', [Settings\AppearanceController::class, 'edit'])->name('settings.appearance.edit');
    Route::put('settings/appearance', [Settings\AppearanceController::class, 'update'])->name('settings.appearance.update');

    // Roles Management - dengan permission check
    Route::get('roles', [RoleController::class, 'index'])->name('roles.index')->middleware('permission:view-roles');
    Route::get('roles/export', [RoleController::class, 'export'])->name('roles.export')->middleware('permission:download-roles');
    Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create')->middleware('permission:create-roles');
    Route::post('roles', [RoleController::class, 'store'])->name('roles.store')->middleware('permission:create-roles');
    Route::get('roles/{role}', [RoleController::class, 'show'])->name('roles.show')->middleware('permission:show-roles');
    Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit')->middleware('permission:edit-roles');
    Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update')->middleware('permission:edit-roles');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy')->middleware('permission:delete-roles');

    // Permissions Management - dengan permission check
    Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index')->middleware('permission:view-permissions');
    Route::get('permissions/export', [PermissionController::class, 'export'])->name('permissions.export')->middleware('permission:download-permissions');
    Route::get('permissions/create', [PermissionController::class, 'create'])->name('permissions.create')->middleware('permission:create-permissions');
    Route::post('permissions', [PermissionController::class, 'store'])->name('permissions.store')->middleware('permission:create-permissions');
    Route::get('permissions/{permission}', [PermissionController::class, 'show'])->name('permissions.show')->middleware('permission:show-permissions');
    Route::get('permissions/{permission}/edit', [PermissionController::class, 'edit'])->name('permissions.edit')->middleware('permission:edit-permissions');
    Route::put('permissions/{permission}', [PermissionController::class, 'update'])->name('permissions.update')->middleware('permission:edit-permissions');
    Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy')->middleware('permission:delete-permissions');

    // Users Management - dengan permission check
    Route::get('users', [UserController::class, 'index'])->name('users.index')->middleware('permission:view-users');
    Route::get('users/export', [UserController::class, 'export'])->name('users.export')->middleware('permission:download-users');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create')->middleware('permission:create-users');
    Route::post('users', [UserController::class, 'store'])->name('users.store')->middleware('permission:create-users');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show')->middleware('permission:show-users');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit')->middleware('permission:edit-users');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update')->middleware('permission:edit-users');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('permission:delete-users');

    // resource cabang
    Route::get('cabangs', [CabangController::class, 'index'])->name('cabangs.index')->middleware('permission:view-cabangs');
    Route::get('cabangs/indexTable', [CabangController::class, 'indexTable'])->name('cabangs.indexTable')->middleware('permission:view-cabangs');
    Route::get('cabangs/create', [CabangController::class, 'create'])->name('cabangs.create')->middleware('permission:create-cabangs');
    Route::post('cabangs', [CabangController::class, 'store'])->name('cabangs.store')->middleware('permission:create-cabangs');
    Route::get('cabangs/{object}', [CabangController::class, 'show'])->name('cabangs.show')->middleware('permission:show-cabangs');
    Route::get('cabangs/{object}/edit', [CabangController::class, 'edit'])->name('cabangs.edit')->middleware('permission:edit-cabangs');
    Route::put('cabangs/{object}', [CabangController::class, 'update'])->name('cabangs.update')->middleware('permission:edit-cabangs');
    Route::delete('cabangs/{object}', [CabangController::class, 'destroy'])->name('cabangs.destroy')->middleware('permission:delete-cabangs');

    // resource ruang
    Route::get('ruangs', [RuangController::class, 'index'])->name('ruangs.index')->middleware('permission:view-ruangs');
    Route::get('ruangs/indexTable', [RuangController::class, 'indexTable'])->name('ruangs.indexTable')->middleware('permission:view-ruangs');
    Route::get('ruangs/create', [RuangController::class, 'create'])->name('ruangs.create')->middleware('permission:create-ruangs');
    Route::post('ruangs', [RuangController::class, 'store'])->name('ruangs.store')->middleware('permission:create-ruangs');
    Route::get('ruangs/{object}', [RuangController::class, 'show'])->name('ruangs.show')->middleware('permission:show-ruangs');
    Route::get('ruangs/{object}/edit', [RuangController::class, 'edit'])->name('ruangs.edit')->middleware('permission:edit-ruangs');
    Route::put('ruangs/{object}', [RuangController::class, 'update'])->name('ruangs.update')->middleware('permission:edit-ruangs');
    Route::delete('ruangs/{object}', [RuangController::class, 'destroy'])->name('ruangs.destroy')->middleware('permission:delete-ruangs');

    // resource terapis
    Route::get('terapis', [TerapisController::class, 'index'])->name('terapis.index')->middleware('permission:view-terapis');
    Route::get('terapis/indexTable', [TerapisController::class, 'indexTable'])->name('terapis.indexTable')->middleware('permission:view-terapis');
    Route::get('terapis/create', [TerapisController::class, 'create'])->name('terapis.create')->middleware('permission:create-terapis');
    Route::post('terapis', [TerapisController::class, 'store'])->name('terapis.store')->middleware('permission:create-terapis');
    Route::get('terapis/{object}', [TerapisController::class, 'show'])->name('terapis.show')->middleware('permission:show-terapis');
    Route::get('terapis/{object}/createAkun', [TerapisController::class, 'createAkun'])->name('terapis.createAkun')->middleware('permission:create-terapis');
    Route::post('terapis/{object}/storeAkun', [TerapisController::class, 'storeAkun'])->name('terapis.storeAkun')->middleware('permission:create-terapis');
    Route::get('terapis/{object}/timeline', [TerapisController::class, 'timeline'])->name('terapis.timeline')->middleware('permission:view-terapis');
    Route::get('terapis/{object}/edit', [TerapisController::class, 'edit'])->name('terapis.edit')->middleware('permission:edit-terapis');
    Route::put('terapis/{object}', [TerapisController::class, 'update'])->name('terapis.update')->middleware('permission:edit-terapis');
    Route::delete('terapis/{object}', [TerapisController::class, 'destroy'])->name('terapis.destroy')->middleware('permission:delete-terapis');

    // resource pelanggan
    Route::get('pelanggans', [PelangganController::class, 'index'])->name('pelanggans.index')->middleware('permission:view-pelanggans');
    Route::get('pelanggans/indexTable', [PelangganController::class, 'indexTable'])->name('pelanggans.indexTable')->middleware('permission:view-pelanggans');
    Route::get('pelanggans/export', [PelangganController::class, 'export'])->name('pelanggans.export')->middleware('permission:download-pelanggans');
    Route::get('pelanggans/create', [PelangganController::class, 'create'])->name('pelanggans.create')->middleware('permission:create-pelanggans');
    Route::post('pelanggans', [PelangganController::class, 'store'])->name('pelanggans.store')->middleware('permission:create-pelanggans');
    Route::get('pelanggans/{object}', [PelangganController::class, 'show'])->name('pelanggans.show')->middleware('permission:show-pelanggans');
    Route::get('pelanggans/{object}/historyTable', [PelangganController::class, 'historyTable'])->name('pelanggans.historyTable')->middleware('permission:show-pelanggans');
    Route::get('pelanggans/{object}/createAkun', [PelangganController::class, 'createAkun'])->name('pelanggans.createAkun')->middleware('permission:create-pelanggans');
    Route::post('pelanggans/{object}/storeAkun', [PelangganController::class, 'storeAkun'])->name('pelanggans.storeAkun')->middleware('permission:create-pelanggans');
    Route::get('pelanggans/{object}/edit', [PelangganController::class, 'edit'])->name('pelanggans.edit')->middleware('permission:edit-pelanggans');
    Route::put('pelanggans/{object}', [PelangganController::class, 'update'])->name('pelanggans.update')->middleware('permission:edit-pelanggans');
    Route::delete('pelanggans/{object}', [PelangganController::class, 'destroy'])->name('pelanggans.destroy')->middleware('permission:delete-pelanggans');

    // resource pelanggan poin
    Route::get('pelanggan-poins', [PelangganPoinController::class, 'index'])->name('pelanggan-poins.index')->middleware('permission:view-pelanggan-poins');
    Route::get('pelanggan-poins/indexTable', [PelangganPoinController::class, 'indexTable'])->name('pelanggan-poins.indexTable')->middleware('permission:view-pelanggan-poins');
    Route::get('pelanggan-poins/create', [PelangganPoinController::class, 'create'])->name('pelanggan-poins.create')->middleware('permission:create-pelanggan-poins');
    Route::post('pelanggan-poins', [PelangganPoinController::class, 'store'])->name('pelanggan-poins.store')->middleware('permission:create-pelanggan-poins');
    Route::get('pelanggan-poins/{object}', [PelangganPoinController::class, 'show'])->name('pelanggan-poins.show')->middleware('permission:show-pelanggan-poins');
    Route::get('pelanggan-poins/{object}/edit', [PelangganPoinController::class, 'edit'])->name('pelanggan-poins.edit')->middleware('permission:edit-pelanggan-poins');
    Route::put('pelanggan-poins/{object}', [PelangganPoinController::class, 'update'])->name('pelanggan-poins.update')->middleware('permission:edit-pelanggan-poins');
    Route::delete('pelanggan-poins/{object}', [PelangganPoinController::class, 'destroy'])->name('pelanggan-poins.destroy')->middleware('permission:delete-pelanggan-poins');

    // resource layanan
    Route::get('layanans', [LayananController::class, 'index'])->name('layanans.index')->middleware('permission:view-layanans');
    Route::get('layanans/indexTable', [LayananController::class, 'indexTable'])->name('layanans.indexTable')->middleware('permission:view-layanans');
    Route::get('layanans/create', [LayananController::class, 'create'])->name('layanans.create')->middleware('permission:create-layanans');
    Route::post('layanans', [LayananController::class, 'store'])->name('layanans.store')->middleware('permission:create-layanans');
    Route::get('layanans/{object}', [LayananController::class, 'show'])->name('layanans.show')->middleware('permission:show-layanans');
    Route::get('layanans/{object}/edit', [LayananController::class, 'edit'])->name('layanans.edit')->middleware('permission:edit-layanans');
    Route::put('layanans/{object}', [LayananController::class, 'update'])->name('layanans.update')->middleware('permission:edit-layanans');
    Route::delete('layanans/{object}', [LayananController::class, 'destroy'])->name('layanans.destroy')->middleware('permission:delete-layanans');

    // resource layanan kategori
    Route::get('layanan-kategoris', [LayananKategoriController::class, 'index'])->name('layanan-kategoris.index')->middleware('permission:view-layanan-kategoris');
    Route::get('layanan-kategoris/indexTable', [LayananKategoriController::class, 'indexTable'])->name('layanan-kategoris.indexTable')->middleware('permission:view-layanan-kategoris');
    Route::get('layanan-kategoris/create', [LayananKategoriController::class, 'create'])->name('layanan-kategoris.create')->middleware('permission:create-layanan-kategoris');
    Route::post('layanan-kategoris', [LayananKategoriController::class, 'store'])->name('layanan-kategoris.store')->middleware('permission:create-layanan-kategoris');
    Route::get('layanan-kategoris/{object}', [LayananKategoriController::class, 'show'])->name('layanan-kategoris.show')->middleware('permission:show-layanan-kategoris');
    Route::get('layanan-kategoris/{object}/edit', [LayananKategoriController::class, 'edit'])->name('layanan-kategoris.edit')->middleware('permission:edit-layanan-kategoris');
    Route::put('layanan-kategoris/{object}', [LayananKategoriController::class, 'update'])->name('layanan-kategoris.update')->middleware('permission:edit-layanan-kategoris');
    Route::delete('layanan-kategoris/{object}', [LayananKategoriController::class, 'destroy'])->name('layanan-kategoris.destroy')->middleware('permission:delete-layanan-kategoris');

    // resource penjualan
    Route::get('penjualans/pilih-cabang', [PenjualanController::class, 'pilihCabang'])->name('penjualans.pilihCabang')->middleware('permission:view-penjualans');
    Route::post('penjualans/simpan-cabang', [PenjualanController::class, 'simpanPilihanCabang'])->name('penjualans.simpancabang')->middleware('permission:view-penjualans');
    Route::post('penjualans/exit-cabang', [PenjualanController::class, 'exitCabang'])->name('penjualans.exit-cabang')->middleware('permission:view-penjualans');

    Route::get('penjualans', [PenjualanController::class, 'index'])->name('penjualans.index')->middleware('permission:view-penjualans');
    Route::get('penjualans/indexTable', [PenjualanController::class, 'indexTable'])->name('penjualans.indexTable')->middleware('permission:view-penjualans');
    Route::get('penjualans/create', [PenjualanController::class, 'create'])->name('penjualans.create')->middleware('permission:create-penjualans');
    Route::post('penjualans', [PenjualanController::class, 'store'])->name('penjualans.store')->middleware('permission:create-penjualans');
    Route::get('penjualans/{object}', [PenjualanController::class, 'show'])->name('penjualans.show')->middleware('permission:show-penjualans');
    Route::get('penjualans/{object}/printOrder', [PenjualanController::class, 'printOrder'])->name('penjualans.printOrder')->middleware('permission:show-penjualans');
    Route::get('penjualans/{object}/cetak', [PenjualanController::class, 'cetak'])->name('penjualans.cetak')->middleware('permission:show-penjualans');
    Route::get('penjualans/{object}/edit', [PenjualanController::class, 'edit'])->name('penjualans.edit')->middleware('permission:edit-penjualans');
    Route::post('penjualans/{object}/storePembayaran', [PenjualanController::class, 'storePembayaran'])->name('penjualans.storePembayaran')->middleware('permission:edit-penjualans');
    Route::post('penjualans/{object}/complete', [PenjualanController::class, 'complete'])->name('penjualans.complete')->middleware('permission:edit-penjualans');
    Route::post('penjualans/{object}/diskon', [PenjualanController::class, 'storeDiskon'])->name('penjualans.storeDiskon')->middleware('permission:edit-penjualans');

    Route::get('diskons', [DiskonController::class, 'index'])->name('diskons.index')->middleware('permission:view-diskons');
    Route::get('diskons/create', [DiskonController::class, 'create'])->name('diskons.create')->middleware('permission:create-diskons');
    Route::post('diskons', [DiskonController::class, 'store'])->name('diskons.store')->middleware('permission:create-diskons');
    Route::get('diskons/{diskon}/edit', [DiskonController::class, 'edit'])->name('diskons.edit')->middleware('permission:edit-diskons');
    Route::put('diskons/{diskon}', [DiskonController::class, 'update'])->name('diskons.update')->middleware('permission:edit-diskons');
    Route::delete('diskons/{diskon}', [DiskonController::class, 'destroy'])->name('diskons.destroy')->middleware('permission:delete-diskons');
    Route::put('penjualans/{object}', [PenjualanController::class, 'update'])->name('penjualans.update')->middleware('permission:edit-penjualans');
    Route::delete('penjualans/{object}', [PenjualanController::class, 'destroy'])->name('penjualans.destroy')->middleware('permission:delete-penjualans');

    // resource task dashboard
    Route::get('tasks-dashboard', [TaskController::class, 'dashboard'])->name('tasks-dashboard')->middleware('permission:view-tasks');
    Route::get('tasks-dashboard/calendar-data', [TaskController::class, 'calendarData'])->name('tasks-dashboard.calendar-data')->middleware('permission:view-tasks');
    Route::get('tasks-dashboard/timeline-data', [TaskController::class, 'timelineData'])->name('tasks-dashboard.timeline-data')->middleware('permission:view-tasks');

    // resource task
    Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index')->middleware('permission:view-tasks');
    Route::get('tasks/indexTable', [TaskController::class, 'indexTable'])->name('tasks.indexTable')->middleware('permission:view-tasks');
    Route::get('tasks/create', [TaskController::class, 'create'])->name('tasks.create')->middleware('permission:create-tasks');
    Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store')->middleware('permission:create-tasks');
    Route::get('tasks/{object}', [TaskController::class, 'show'])->name('tasks.show')->middleware('permission:show-tasks');
    Route::get('tasks/{object}/edit', [TaskController::class, 'edit'])->name('tasks.edit')->middleware('permission:edit-tasks');
    Route::get('tasks/{object}/availability', [TaskController::class, 'availability'])->name('tasks.availability')->middleware('permission:edit-tasks');
    Route::put('tasks/{object}', [TaskController::class, 'update'])->name('tasks.update')->middleware('permission:edit-tasks');
    Route::delete('tasks/{object}', [TaskController::class, 'destroy'])->name('tasks.destroy')->middleware('permission:delete-tasks');

    // resource settings
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index')->middleware('permission:view-settings');
    Route::get('settings/indexTable', [SettingController::class, 'indexTable'])->name('settings.indexTable')->middleware('permission:view-settings');
    Route::get('settings/create', [SettingController::class, 'create'])->name('settings.create')->middleware('permission:create-settings');
    Route::post('settings', [SettingController::class, 'store'])->name('settings.store')->middleware('permission:create-settings');
    Route::get('settings/{object}', [SettingController::class, 'show'])->name('settings.show')->middleware('permission:show-settings');
    Route::get('settings/{object}/edit', [SettingController::class, 'edit'])->name('settings.edit')->middleware('permission:edit-settings');
    Route::put('settings/{object}', [SettingController::class, 'update'])->name('settings.update')->middleware('permission:edit-settings');
    Route::delete('settings/{object}', [SettingController::class, 'destroy'])->name('settings.destroy')->middleware('permission:delete-settings');

});

require __DIR__.'/auth.php';
