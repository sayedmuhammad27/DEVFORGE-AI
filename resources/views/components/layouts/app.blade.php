@props([
    'title' => 'Virtual Office',
    'fullBleed' => false,
])
@php
    $pendingApprovalsCount = \App\Models\Approval::query()->where('status', 'pending')->count();
    $navGroups = [
        [
            'heading' => null,
            'items' => [
                ['label' => 'Virtual Office', 'route' => 'office.index', 'match' => 'office.*'],
                ['label' => 'Front Office (CRM)', 'route' => 'crm.index', 'match' => 'crm.*'],
                ['label' => 'Executive Dashboard', 'route' => 'dashboard', 'match' => 'dashboard'],
            ],
        ],
        [
            'heading' => 'Organization',
            'items' => [
                ['label' => 'Employees', 'route' => 'employees.index', 'match' => 'employees.*'],
                ['label' => 'Departments', 'route' => 'departments.index', 'match' => 'departments.*'],
            ],
        ],
        [
            'heading' => 'Projects',
            'items' => [
                ['label' => 'All Projects', 'route' => 'projects.index', 'match' => 'projects.*'],
                ['label' => 'Tasks', 'route' => 'tasks.index', 'match' => 'tasks.*'],
            ],
        ],
        [
            'heading' => 'Collaboration',
            'items' => [
                ['label' => 'AI Communication', 'route' => 'communication.index', 'match' => 'communication.*'],
                ['label' => 'Design Board', 'route' => 'design-board.index', 'match' => 'design-board.*'],
                ['label' => 'Knowledge Vault', 'route' => 'knowledge.index', 'match' => 'knowledge.*'],
            ],
        ],
        [
            'heading' => 'Engineering',
            'items' => [
                ['label' => 'Workspaces', 'route' => 'workspaces.index', 'match' => 'workspaces.*'],
                ['label' => 'Testing', 'route' => 'testing.index', 'match' => 'testing.*'],
                ['label' => 'Security', 'route' => 'security.index', 'match' => 'security.*'],
            ],
        ],
        [
            'heading' => 'Operations',
            'items' => [
                ['label' => 'Deployment', 'route' => 'deployments.index', 'match' => 'deployments.*'],
                ['label' => 'Audit Logs', 'route' => 'audit-logs.index', 'match' => 'audit-logs.*'],
            ],
        ],
        [
            'heading' => 'AI Management',
            'items' => [
                ['label' => 'Model Registry', 'route' => 'models.index', 'match' => 'models.*'],
                ['label' => 'Skills Library', 'route' => 'skills.index', 'match' => 'skills.*'],
                ['label' => 'Usage Analytics', 'route' => 'analytics.index', 'match' => 'analytics.*'],
            ],
        ],
        [
            'heading' => 'Administration',
            'items' => [
                ['label' => 'Approval Center', 'route' => 'approvals.index', 'match' => 'approvals.*', 'count' => $pendingApprovalsCount],
                ['label' => 'Settings', 'route' => 'settings.index', 'match' => 'settings.*'],
            ],
        ],
    ];
    $user = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | DEVFORGE AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#09090B] text-[#F4F4F5] min-h-dvh">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-[#FFFFFF] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-[#09090B]">
        Skip to main content
    </a>

    <div class="flex min-h-dvh">
        <div
            id="sidebar-backdrop"
            class="fixed inset-0 z-30 hidden bg-black/70 lg:hidden"
            aria-hidden="true"
        ></div>

        <aside
            id="app-sidebar"
            aria-label="Primary navigation"
            class="fixed inset-y-0 left-0 z-40 flex w-[248px] -translate-x-full flex-col border-r border-[#272A34] bg-[#0D0E12] transition-transform duration-150 lg:static lg:translate-x-0"
        >
            <div class="flex h-14 shrink-0 items-center justify-between border-b border-[#272A34] px-4">
                <a href="{{ route('office.index') }}" class="flex items-center gap-2.5 text-[#F4F4F5]">
                    <svg width="24" height="24" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                        <rect x="2" y="2" width="24" height="24" rx="5" fill="#181A22" stroke="#363A48"/>
                        <path d="M8 9h6a5 5 0 0 1 0 10H8V9z" stroke="#FFFFFF" stroke-width="2"/>
                        <rect x="17" y="13" width="4" height="6" fill="#FB923C"/>
                    </svg>
                    <span class="text-sm font-bold tracking-tight">DEVFORGE AI</span>
                </a>
                <button
                    type="button"
                    id="sidebar-close-btn"
                    class="inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg text-[#A1A1AA] hover:bg-[#181A22] hover:text-white lg:hidden"
                    aria-label="Close navigation menu"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-4">
                @foreach ($navGroups as $group)
                    <div>
                        @if ($group['heading'])
                            <p class="mb-1.5 px-2.5 text-[11px] font-semibold tracking-wide text-[#A1A1AA]">{{ $group['heading'] }}</p>
                        @endif
                        <ul class="space-y-0.5">
                            @foreach ($group['items'] as $item)
                                @php $active = request()->routeIs($item['match']); @endphp
                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        @if ($active) aria-current="page" @endif
                                        class="flex min-h-[38px] items-center justify-between rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition-colors {{ $active ? 'bg-[#1D202A] text-[#FFFFFF] border border-[#363A48]' : 'text-[#CBD5E1] border border-transparent hover:bg-[#15171F] hover:text-white' }}"
                                    >
                                        <span class="truncate">{{ $item['label'] }}</span>
                                        @if (!empty($item['count']))
                                            <span class="ml-2 rounded-md border border-[#78350F] bg-[#271705] px-1.5 py-0.5 text-[11px] font-semibold text-[#FBBF24]">{{ $item['count'] }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            @if ($user)
                <div class="shrink-0 border-t border-[#272A34] p-3">
                    <div class="flex items-center gap-2.5 rounded-lg border border-[#272A34] bg-[#121318] p-2.5">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#FB923C] text-xs font-bold text-[#09090B]" aria-hidden="true">
                            {{ $user->initials() }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-[#F4F4F5]">{{ $user->name }}</p>
                            <p class="truncate text-[11px] text-[#A1A1AA]">{{ $user->title ?: ucwords(str_replace('_', ' ', $user->role)) }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="flex min-h-[38px] w-full items-center justify-center rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-medium text-[#CBD5E1] hover:bg-[#222530] hover:text-white">
                            Sign out
                        </button>
                    </form>
                </div>
            @endif
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-14 shrink-0 items-center justify-between border-b border-[#272A34] bg-[#0D0E12] px-4 sm:px-6">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        id="sidebar-open-btn"
                        aria-controls="app-sidebar"
                        aria-expanded="false"
                        class="inline-flex min-h-[42px] items-center gap-1.5 rounded-lg border border-[#343846] bg-[#181A22] px-2.5 text-xs font-medium text-[#F4F4F5] hover:bg-[#222530] lg:hidden"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <span>Menu</span>
                    </button>
                    <p class="truncate text-xs font-medium text-[#A1A1AA]">DEVFORGE AI Control Plane</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a
                        href="{{ route('approvals.index') }}"
                        class="inline-flex min-h-[38px] items-center gap-1.5 rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-medium text-[#F4F4F5] hover:bg-[#222530]"
                    >
                        <span>Approvals</span>
                        @if ($pendingApprovalsCount > 0)
                            <span class="rounded-md bg-[#FB923C] px-1.5 py-0.5 text-[11px] font-bold text-[#09090B]">{{ $pendingApprovalsCount }}</span>
                        @endif
                    </a>
                    <a
                        href="{{ route('projects.index') }}"
                        class="hidden min-h-[38px] items-center rounded-lg bg-[#FFFFFF] px-3 text-xs font-semibold text-[#09090B] hover:bg-[#E4E4E7] sm:inline-flex"
                    >
                        Submit Brief
                    </a>
                </div>
            </header>

            @if (session('status'))
                <div role="status" class="mx-4 mt-4 rounded-lg border border-[#166534] bg-[#052E16] px-4 py-3 text-sm text-[#4ADE80] sm:mx-6">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="mx-4 mt-4 rounded-lg border border-[#7F1D1D] bg-[#2B0B0E] px-4 py-3 text-sm text-[#F87171] sm:mx-6">
                    {{ session('error') }}
                </div>
            @endif

            <main id="main-content" class="min-w-0 flex-1 {{ $fullBleed ? '' : 'mx-auto w-full max-w-[1440px] px-4 py-6 sm:px-6' }}">
                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        (function () {
            const sidebar = document.getElementById('app-sidebar');
            const openBtn = document.getElementById('sidebar-open-btn');
            const closeBtn = document.getElementById('sidebar-close-btn');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar || !openBtn || !backdrop) return;

            function setOpen(open) {
                sidebar.classList.toggle('-translate-x-full', !open);
                backdrop.classList.toggle('hidden', !open);
                openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            openBtn.addEventListener('click', () => setOpen(true));
            closeBtn?.addEventListener('click', () => setOpen(false));
            backdrop.addEventListener('click', () => setOpen(false));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') setOpen(false);
            });
        })();
    </script>
    @livewireScripts
    @stack('scripts')
</body>
</html>
