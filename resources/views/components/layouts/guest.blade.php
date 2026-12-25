@props(['title' => 'DEVFORGE AI'])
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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#09090B] text-[#F4F4F5] min-h-dvh df-fluted">
    <main class="flex min-h-dvh flex-col items-center justify-center px-4 py-10">
        <div class="w-full max-w-[440px]">
            <div class="mb-6 flex items-center justify-center gap-3">
                <svg width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                    <rect x="2" y="2" width="24" height="24" rx="5" fill="#181A22" stroke="#363A48"/>
                    <path d="M8 9h6a5 5 0 0 1 0 10H8V9z" stroke="#FFFFFF" stroke-width="2"/>
                    <rect x="17" y="13" width="4" height="6" fill="#FB923C"/>
                </svg>
                <span class="text-lg font-bold tracking-tight text-[#F4F4F5]">DEVFORGE AI</span>
            </div>
            <div class="df-panel df-oak-rule p-6 sm:p-8">
                {{ $slot }}
            </div>
            <p class="mt-5 text-center text-xs text-[#A1A1AA]">Where Intelligent Agents Build Real Software.</p>
        </div>
    </main>
</body>
</html>
