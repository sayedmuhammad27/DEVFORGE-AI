<x-layouts.guest title="Initial Setup">
    <h1 class="text-xl font-bold tracking-tight text-[#F4F4F5]">Create Human Director account</h1>
    <p class="mt-1 text-sm text-[#A1A1AA]">This first-run setup initializes the owner account and disables itself automatically afterward.</p>

    <div class="mt-5">
        <x-error-summary :errors="$errors" />
    </div>

    <form method="POST" action="{{ route('setup.store') }}" class="space-y-4" novalidate>
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-[#F4F4F5]">Full name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                autocomplete="name"
                required
                placeholder="Your Name"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3.5 text-sm text-[#F4F4F5] placeholder:text-[#71717A] focus:border-[#FB923C] focus:outline-none focus:ring-2 focus:ring-[#FB923C]/25"
            >
            @error('name')
                <p id="name-error" class="mt-1.5 text-xs font-medium text-[#F87171]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-[#F4F4F5]">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
                required
                placeholder="director@company.com"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3.5 text-sm text-[#F4F4F5] placeholder:text-[#71717A] focus:border-[#FB923C] focus:outline-none focus:ring-2 focus:ring-[#FB923C]/25"
            >
            @error('email')
                <p id="email-error" class="mt-1.5 text-xs font-medium text-[#F87171]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-[#F4F4F5]">Password (minimum 12 characters)</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="new-password"
                required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3.5 text-sm text-[#F4F4F5] focus:border-[#FB923C] focus:outline-none focus:ring-2 focus:ring-[#FB923C]/25"
            >
            @error('password')
                <p id="password-error" class="mt-1.5 text-xs font-medium text-[#F87171]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-[#F4F4F5]">Confirm password</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3.5 text-sm text-[#F4F4F5] focus:border-[#FB923C] focus:outline-none focus:ring-2 focus:ring-[#FB923C]/25"
            >
        </div>

        <x-button type="submit" size="touch" class="w-full">Initialize Organization</x-button>
    </form>
</x-layouts.guest>
