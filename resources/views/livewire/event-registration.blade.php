<x-filament-panels::page.simple>
    {{ $this->content }}

    @if (filled($privacyPolicyUrl = config('app.privacy_policy_url')))
        <p class="text-center">
            <x-filament::link :href="$privacyPolicyUrl" target="_blank" rel="noopener" color="gray" size="sm">
                {{ __('Privacy policy') }}
            </x-filament::link>
        </p>
    @endif
</x-filament-panels::page.simple>
