<x-filament-panels::page>
    <form wire:submit="save" style="display:grid;gap:1.5rem;">
        {{ $this->form }}

        <div style="position:sticky;bottom:0;z-index:20;padding-bottom:1rem;">
            <x-filament::section compact>
                <x-filament::button type="submit" icon="heroicon-o-check" wire:loading.attr="disabled" wire:target="save">
                    Запази
                </x-filament::button>
            </x-filament::section>
        </div>
    </form>
</x-filament-panels::page>
