{{-- Layout del login por documento: reutiliza el layout base de Filament (scripts de Livewire) sin su tarjeta centrada. --}}
<x-filament-panels::layout.base :livewire="$livewire">
    {{ $slot }}
</x-filament-panels::layout.base>
