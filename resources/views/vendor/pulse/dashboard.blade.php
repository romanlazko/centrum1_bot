<x-app-layout>
    {{-- Pulse cards expect the global helpers from the package script. --}}
    <script>{!! file_get_contents(base_path('vendor/laravel/pulse/dist/pulse.js')) !!}</script>

    <livewire:pulse.exceptions/>
    <livewire:pulse.queues/>
    <livewire:pulse.slow-queries/>
    <livewire:pulse.slow-requests/>
    <livewire:pulse.slow-jobs/>
</x-app-layout>
