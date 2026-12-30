<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AsanaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanySwitchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectItemController;
use App\Http\Controllers\StoreProjectController;
use App\Http\Controllers\AccessController;
use App\Http\Controllers\UserGroupController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('entrar', [LoginController::class, 'show'])->name('login');
    Route::post('entrar', [LoginController::class, 'store']);
    Route::get('verificacao', [TwoFactorController::class, 'challenge'])->name('two-factor');
    Route::post('verificacao', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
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

    Route::post('minha-conta/duas-etapas', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::post('minha-conta/duas-etapas/confirmar', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('minha-conta/duas-etapas', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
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

    Route::get('relatorios', ReportController::class)->name('reports.index');
    Route::get('relatorios/{format}', ReportController::class)->whereIn('format', ['csv', 'pdf'])->name('reports.export');

    Route::get('atividades', [ActivityController::class, 'index'])->name('activities.index');
    Route::post('atividades', [ActivityController::class, 'store'])->name('activities.store');
    Route::get('atividades/{activity}', [ActivityController::class, 'edit'])->name('activities.edit');
    Route::put('atividades/{activity}', [ActivityController::class, 'update'])->name('activities.update');
    Route::post('atividades/{activity}/concluir', [ActivityController::class, 'done'])->name('activities.done');
    Route::delete('atividades/{activity}', [ActivityController::class, 'destroy'])->name('activities.destroy');

    Route::get('projetos', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('projetos', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('projetos/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::post('projetos/{project}/loja', [ProjectController::class, 'shareWithStores'])->name('projects.share');
    Route::get('loja/projetos', StoreProjectController::class)->name('store.projects');
    Route::post('loja/projetos/{project}', [StoreProjectController::class, 'store'])->name('store.projects.request');
    Route::get('projetos/{project}/acesso', [AccessController::class, 'project'])->name('access.project');
    Route::post('projetos/{project}/acesso', [AccessController::class, 'updateProject'])->name('access.project.update');
    Route::get('chamados/{ticket}/acesso', [AccessController::class, 'ticket'])->name('access.ticket');
    Route::post('chamados/{ticket}/acesso', [AccessController::class, 'updateTicket'])->name('access.ticket.update');
    Route::get('grupos', [UserGroupController::class, 'index'])->name('groups.index');
    Route::post('grupos', [UserGroupController::class, 'store'])->name('groups.store');
    Route::post('grupos/{group}', [UserGroupController::class, 'update'])->name('groups.update');
    Route::delete('grupos/{group}', [UserGroupController::class, 'destroy'])->name('groups.destroy');
    Route::post('projetos/{project}/aparencia', [ProjectController::class, 'appearance'])->name('projects.appearance');
    Route::post('projetos/{project}/itens/{ticket}/mover', [ProjectItemController::class, 'move'])->name('projects.items.move');
    Route::post('projetos/{project}/itens/{ticket}/importancia', [ProjectItemController::class, 'priority'])->name('projects.items.priority');
    Route::post('projetos/{project}/arquivar', [ProjectController::class, 'archive'])->name('projects.archive');
    Route::post('projetos/{project}/itens', [ProjectItemController::class, 'store'])->name('projects.items.store');
    Route::post('projetos/{project}/ordem', [ProjectItemController::class, 'reorder'])->name('projects.items.reorder');
    Route::post('projetos/{project}/itens/{ticket}/registro', [ProjectItemController::class, 'register'])->name('projects.items.register');
    Route::post('projetos/{project}/itens/{ticket}/loja', [ProjectItemController::class, 'company'])->name('projects.items.company');
    Route::post('projetos/{project}/itens/{ticket}/concluir', [ProjectItemController::class, 'toggle'])->name('projects.items.toggle');
    Route::post('projetos/{project}/tarefas', [ProjectController::class, 'storeTask'])->name('tasks.store');
    Route::get('tarefas/{task}', [ProjectController::class, 'editTask'])->name('tasks.edit');
    Route::put('tarefas/{task}', [ProjectController::class, 'updateTask'])->name('tasks.update');
    Route::post('tarefas/{task}/mover', [ProjectController::class, 'moveTask'])->name('tasks.move');
    Route::get('calendario', [ProjectController::class, 'calendar'])->name('calendar');

    Route::get('importar-asana', [AsanaController::class, 'index'])->name('asana.index');
    Route::post('importar-asana/arquivos', [AsanaController::class, 'upload'])->name('asana.upload');
    Route::post('importar-asana', [AsanaController::class, 'import'])->name('asana.import');

    Route::post('chamados/{ticket}/tempo', TimeEntryController::class)->name('tickets.time');

    Route::get('avisos', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('avisos/contagem', [NotificationController::class, 'count'])->name('notifications.count');
    Route::post('avisos/lidos', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::get('avisos/{notification}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('configuracoes', [SettingsController::class, 'edit'])->name('settings');
    Route::put('configuracoes/prazos', [SettingsController::class, 'sla'])->name('settings.sla');
    Route::put('configuracoes/email', [SettingsController::class, 'mail'])->name('settings.mail');
    Route::post('configuracoes/email/teste', [SettingsController::class, 'mailTest'])->name('settings.mail.test');
    Route::put('configuracoes/verificacao', [SettingsController::class, 'turnstile'])->name('settings.turnstile');
    Route::post('configuracoes/categorias', [SettingsController::class, 'category'])->name('settings.categories');
    Route::post('configuracoes/categorias/{category}', [SettingsController::class, 'category'])->name('settings.categories.toggle');
});
