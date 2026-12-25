@props(['errors'])

@if ($errors->any())
    <div
        role="alert"
        tabindex="-1"
        class="mb-5 rounded-lg border border-[#7F1D1D] bg-[#2B0B0E] p-4 text-sm text-[#FCA5A5]"
        aria-labelledby="df-error-summary-title"
    >
        <h2 id="df-error-summary-title" class="font-semibold text-[#F87171]">Please correct the following issues:</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($errors->messages() as $field => $messages)
                @foreach ($messages as $message)
                    <li>
                        <a href="#{{ $field }}" class="underline underline-offset-2 hover:text-white">{{ $message }}</a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
