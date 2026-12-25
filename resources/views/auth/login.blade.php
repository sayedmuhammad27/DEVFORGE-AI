<x-layouts.guest title="Sign In">
    <h1 class="text-xl font-bold tracking-tight text-[#F4F4F5]">Sign in to DEVFORGE AI</h1>
    <p class="mt-1 text-sm text-[#A1A1AA]">Enter your Human Director credentials to open the virtual office.</p>

    <div class="mt-5">
        <x-error-summary :errors="$errors" />
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4" novalidate>
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-[#F4F4F5]">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
                required
                autofocus
                placeholder="director@company.com"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3.5 text-sm text-[#F4F4F5] placeholder:text-[#71717A] focus:border-[#FB923C] focus:outline-none focus:ring-2 focus:ring-[#FB923C]/25"
            >
            @error('email')
                <p id="email-error" class="mt-1.5 text-xs font-medium text-[#F87171]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-[#F4F4F5]">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3.5 text-sm text-[#F4F4F5] focus:border-[#FB923C] focus:outline-none focus:ring-2 focus:ring-[#FB923C]/25"
            >
            @error('password')
                <p id="password-error" class="mt-1.5 text-xs font-medium text-[#F87171]">{{ $message }}</p>
            @enderror
        </div>

        <label for="remember" class="flex min-h-[36px] items-center gap-2 text-sm text-[#A1A1AA]">
            <input id="remember" name="remember" type="checkbox" value="1" class="h-4 w-4 rounded border-[#343846] accent-[#FB923C]">
            <span>Keep me signed in on this device</span>
        </label>

        <x-button type="submit" size="touch" class="w-full">Open Virtual Office</x-button>
    </form>
</x-layouts.guest>
