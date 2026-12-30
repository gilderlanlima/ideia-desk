@extends('layouts.base')

@section('body')
@php($me = auth()->user())
<div class="shell">
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="menu" aria-label="Menu principal">
        <div class="d-flex flex-column h-100 p-3 w-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <a class="brand" href="{{ route('dashboard') }}">
                    <span class="brand-mark"><i class="bi bi-check2-square"></i></span>
                    <span><strong>Ideia Desk</strong><small>Uma solução {{ config('ideiadesk.owner') }}</small></span>
                </a>
                <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#menu" aria-label="Fechar menu"></button>
            </div>
            <nav class="nav flex-column gap-1">
                <a @class(['nav-link', 'active' => request()->routeIs('dashboard')]) href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2"></i> Início</a>
                <a @class(['nav-link', 'active' => request()->routeIs('tickets.*')]) href="{{ route('tickets.index') }}"><i class="bi bi-ticket-detailed"></i> Chamados</a>
                @can('viewAny', \App\Models\Equipment::class)
                    <a @class(['nav-link', 'active' => request()->routeIs('equipment.*')]) href="{{ route('equipment.index') }}"><i class="bi bi-pc-display"></i> Equipamentos</a>
                @endcan
                @if (\App\Support\Staff::isStaff($me))
                    <a @class(['nav-link', 'active' => request()->routeIs('activities.*')]) href="{{ route('activities.index') }}"><i class="bi bi-journal-check"></i> Atividades</a>
                    @php($menuProjects = \App\Models\Project::visibleTo($me)->where('is_archived', false)->orderBy('name')->get(['id', 'name', 'color', 'priority']))
                    <details class="nav-sub" @if (request()->routeIs('projects.*', 'tasks.*')) open @endif>
                        <summary @class(['nav-link', 'active' => request()->routeIs('projects.*', 'tasks.*')])><i class="bi bi-kanban"></i> Projetos <i class="bi bi-chevron-down nav-sub-arrow"></i></summary>
                        @foreach ($menuProjects as $menuProject)
                            <a @class(['nav-link', 'current' => request()->route('project')?->id === $menuProject->id]) href="{{ route('projects.show', $menuProject) }}"><span class="pdot pc-{{ $menuProject->color }}"></span>{{ $menuProject->name }}</a>
                        @endforeach
                        <a @class(['nav-link', 'current' => request()->routeIs('projects.index')]) href="{{ route('projects.index') }}">Todos e novo projeto</a>
                    </details>
                    <a @class(['nav-link', 'active' => request()->routeIs('calendar')]) href="{{ route('calendar') }}"><i class="bi bi-calendar3"></i> Calendário</a>
                @else
                    @php($storeItems = \App\Models\Project::itemsForStore($me)->with('project:id,name')->get(['id', 'project_id'])->unique('project_id')->sortBy('project.name'))
                    @if ($storeItems->isNotEmpty())
                        <details class="nav-sub" @if (request()->routeIs('store.projects')) open @endif>
                            <summary @class(['nav-link', 'active' => request()->routeIs('store.projects')])><i class="bi bi-kanban"></i> Projetos <i class="bi bi-chevron-down nav-sub-arrow"></i></summary>
                            @foreach ($storeItems as $storeItem)
                                <a class="nav-link" href="{{ route('store.projects', ['item' => $storeItem->id]) }}">{{ $storeItem->project->name }}</a>
                            @endforeach
                        </details>
                    @endif
                @endif
                @can('viewAny', \App\Models\Equipment::class)
                    <a @class(['nav-link', 'active' => request()->routeIs('reports.*')]) href="{{ route('reports.index') }}"><i class="bi bi-bar-chart"></i> Relatórios</a>
                @endcan
                @can('view-companies')
                    <a @class(['nav-link', 'active' => request()->routeIs('companies.*')]) href="{{ route('companies.index') }}"><i class="bi bi-building"></i> Empresas</a>
                @endcan
                @can('view-users')
                    <a @class(['nav-link', 'active' => request()->routeIs('users.*')]) href="{{ route('users.index') }}"><i class="bi bi-people"></i> Usuários</a>
                @endcan
                @can('manage-platform')
                    <div class="nav-title">Administração</div>
                    <a @class(['nav-link', 'active' => request()->routeIs('groups.*')]) href="{{ route('groups.index') }}"><i class="bi bi-diagram-3"></i> Grupos</a>
                    <a @class(['nav-link', 'active' => request()->routeIs('settings')]) href="{{ route('settings') }}"><i class="bi bi-gear"></i> Configurações</a>
                    <a @class(['nav-link', 'active' => request()->routeIs('asana.*')]) href="{{ route('asana.index') }}"><i class="bi bi-box-arrow-in-down"></i> Importar Asana</a>
                    <a @class(['nav-link', 'active' => request()->routeIs('audit')]) href="{{ route('audit') }}"><i class="bi bi-shield-check"></i> Auditoria</a>
                @endcan
            </nav>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-controls="menu" aria-label="Abrir menu"><i class="bi bi-list"></i></button>

            @if ($currentCompany->available()->count() > 1)
                <form method="post" action="{{ route('company.switch') }}" class="flex-grow-1" style="max-width: 320px">
                    @csrf
                    <select name="company_id" class="form-select" aria-label="Empresa em exibição" data-autosubmit>
                        @if (\App\Support\CurrentCompany::canSeeAll($me))
                            <option value="">Todas as empresas</option>
                        @endif
                        @foreach ($currentCompany->available() as $option)
                            <option value="{{ $option->id }}" @selected($currentCompany->get()?->id === $option->id)>{{ $option->trade_name }}</option>
                        @endforeach
                    </select>
                </form>
            @elseif ($currentCompany->get())
                <strong class="text-truncate">{{ $currentCompany->get()->trade_name }}</strong>
            @endif

            <a class="btn btn-outline-secondary position-relative ms-auto" href="{{ route('notifications.index') }}" aria-label="Avisos" data-bell="{{ route('notifications.count') }}">
                <i class="bi bi-bell"></i>
                @php($unread = $me->unreadNotifications()->count())
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger @if (! $unread) d-none @endif" data-bell-count>{{ $unread }}</span>
            </a>
            @include('partials.theme-toggle', ['class' => ''])

            <div class="dropdown">
                <button class="btn d-flex align-items-center gap-2 p-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span>
                    <span class="d-none d-sm-inline">{{ $me->name }}</span>
                    <i class="bi bi-chevron-down small"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile') }}">Minha conta</a></li>
                    <li>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item" type="submit">Sair</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="content">
            @include('partials.alerts')
            @yield('content')
        </main>

        <footer class="footer"><strong>Ideia Desk</strong> · Uma solução {{ config('ideiadesk.owner') }} · v{{ config('ideiadesk.version') }}</footer>
    </div>
</div>
@endsection
