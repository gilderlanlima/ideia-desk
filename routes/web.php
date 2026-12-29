<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanySwitchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('entrar', [LoginController::class, 'show'])->name('login');
    Route::post('entrar', [LoginController::class, 'store']);
    Route::get('esqueci-a-senha', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('esqueci-a-senha', [PasswordResetController::class, 'send'])->middleware('throttle:password')->name('password.email');
    Route::get('redefinir-senha/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('redefinir-senha', [PasswordResetController::class, 'update'])->middleware('throttle:password')->name('password.update');
});

Route::middleware(['auth', 'account'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('sair', [LoginController::class, 'destroy'])->name('logout');
    Route::post('empresa-atual', CompanySwitchController::class)->name('company.switch');

    Route::get('chamados', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('chamados/novo', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('chamados', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('chamados/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::put('chamados/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    Route::post('chamados/{ticket}/assumir', [TicketController::class, 'assume'])->name('tickets.assume');
    Route::post('chamados/{ticket}/comentarios', [TicketController::class, 'comment'])->name('tickets.comment');
    Route::post('chamados/{ticket}/confirmacao', [TicketController::class, 'confirm'])->name('tickets.confirm');
    Route::get('chamados/{ticket}/fotos/{attachment}', [TicketController::class, 'photo'])->name('tickets.photo');

    Route::resource('equipamentos', EquipmentController::class)->except('destroy')
        ->names('equipment')->parameters(['equipamentos' => 'equipment']);

    Route::get('minha-conta', [ProfileController::class, 'edit'])->name('profile');
    Route::put('minha-conta/senha', [ProfileController::class, 'password'])->name('profile.password');

    Route::resource('empresas', CompanyController::class)->except('destroy')
        ->names('companies')->parameters(['empresas' => 'company']);
    Route::get('empresas/{company}/logo', [CompanyController::class, 'logo'])->name('companies.logo');

    Route::resource('usuarios', UserController::class)->except(['show', 'destroy'])
        ->names('users')->parameters(['usuarios' => 'user']);
    Route::post('usuarios/{user}/vinculos', [MembershipController::class, 'store'])->name('memberships.store');
    Route::delete('usuarios/{user}/vinculos/{membership}', [MembershipController::class, 'destroy'])->name('memberships.destroy');

    Route::get('auditoria', AuditLogController::class)->name('audit');
});
