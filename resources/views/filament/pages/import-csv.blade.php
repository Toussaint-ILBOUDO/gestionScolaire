<x-filament-panels::page>
    <form wire:submit="importer">
        {{ $this->form }}

        <div class="mt-6 flex items-center gap-4">
            <x-filament::button type="submit" size="lg">
                Importer
            </x-filament::button>

            <x-filament::button tag="a" :href="$this->urlRetour()" color="gray" size="lg">
                Retour
            </x-filament::button>
        </div>
    </form>

    @if($resultatMessage)
        <x-filament::section class="mt-6">
            <x-slot name="heading">Résultat de l'import</x-slot>
            <div class="space-y-2">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    <span class="font-semibold text-success-600">{{ $lignesOk }} ligne(s) importée(s) avec succès</span>
                </p>

                @if($lignesKo > 0)
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        <span class="font-semibold text-danger-600">{{ $lignesKo }} ligne(s) en erreur</span>
                    </p>

                    <ul class="mt-2 list-disc list-inside text-sm text-danger-500">
                        @foreach($erreurs as $erreur)
                            <li>{{ $erreur }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>