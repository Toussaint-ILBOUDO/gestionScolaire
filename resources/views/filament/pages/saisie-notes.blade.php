<x-filament-panels::page>
    <div class="space-y-6">
        @if(count($this->classes()) === 0)
            <x-filament::section icon="heroicon-o-exclamation-triangle" icon-color="warning">
                <x-slot name="heading">Aucune année scolaire active</x-slot>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Activez une année scolaire avec des classes, des matières et des inscriptions avant de saisir les notes.
                </p>
            </x-filament::section>
        @else
            <x-filament::section>
                <x-slot name="heading">Filtres</x-slot>
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300" for="classe-filtre">Classe</label>
                        <select id="classe-filtre" wire:model.live="classeId"
                                class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                            <option value="">— Choisir une classe —</option>
                            @foreach($this->classes() as $id => $libelle)
                                <option value="{{ $id }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300" for="periode-filtre">Trimestre</label>
                        <select id="periode-filtre" wire:model.live="periodeId"
                                class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                            <option value="">— Choisir un trimestre —</option>
                            @foreach($this->periodes() as $id => $libelle)
                                <option value="{{ $id }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300" for="matiere-filtre">Matière</label>
                        <select id="matiere-filtre" wire:model.live="matiereClasseId"
                                class="fi-input block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
                                @disabled($classeId === null)>
                            <option value="">— Choisir une matière —</option>
                            @foreach($this->matieres() as $id => $libelle)
                                <option value="{{ $id }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </x-filament::section>

            @if($classeId !== null && $periodeId !== null && $matiereClasseId !== null)
                @if(count($lignes) === 0)
                    <x-filament::section icon="heroicon-o-information-circle">
                        <x-slot name="heading">Aucun élève inscrit</x-slot>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Aucun élève « ACTIF » n'est inscrit dans cette classe. Importez ou inscrivez des élèves pour saisir des notes.
                        </p>
                    </x-filament::section>
                @else
                    <x-filament::section>
                        <x-slot name="heading">Grille de saisie</x-slot>
                        <x-slot name="description">
                            Devoir 1 — Devoir 2 — Composition. Notes de 0 à 20, pas de 0,25. « Dispensé » exclut la matière du calcul.
                            En cas d'absence à une évaluation, saisissez 0.
                        </x-slot>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-max divide-y divide-gray-200 dark:divide-gray-700">
                                <thead>
                                <tr class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                    <th class="px-3 py-3">Élève</th>
                                    <th class="px-3 py-3 text-center">Devoir 1</th>
                                    <th class="px-3 py-3 text-center">Devoir 2</th>
                                    <th class="px-3 py-3 text-center">Composition</th>
                                    <th class="px-3 py-3 text-center">Dispensé</th>
                                    <th class="px-3 py-3 text-center">Moy. Devoirs</th>
                                </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($lignes as $index => $ligne)
                                    <tr x-data="ligneNote"
                                        data-base="lignes.{{ $index }}"
                                        data-d1="@js($ligne['d1'] ?? null)"
                                        data-d2="@js($ligne['d2'] ?? null)"
                                        data-compo="@js($ligne['compo'] ?? null)"
                                        data-disp="{{ $ligne['dispense'] ? '1' : '0' }}"
                                        :class="disp ? 'bg-gray-50 opacity-60 dark:bg-gray-800/50' : ''">
                                        <td class="px-3 py-2">
                                            <div class="flex items-center gap-3">
                                                @if($ligne['photo'])
                                                    <img src="{{ $ligne['photo'] }}" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover">
                                                @else
                                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-200 text-xs font-bold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                                        {{ mb_strtoupper(mb_substr($ligne['prenom'] ?? '?', 0, 1)) }}
                                                    </div>
                                                @endif
                                                <div class="min-w-0 leading-tight">
                                                    <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">
                                                        {{ $ligne['nom'] }} {{ $ligne['prenom'] }}
                                                    </p>
                                                    <p class="text-xs text-gray-500">{{ $ligne['matricule'] }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <input type="text" inputmode="decimal" placeholder="—"
                                                   :disabled="disp" x-model="d1" @input="syncer('d1')"
                                                   :class="couleur(d1)"
                                                   class="w-20 rounded-md border border-gray-300 bg-white px-2 py-1.5 text-center text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <input type="text" inputmode="decimal" placeholder="—"
                                                   :disabled="disp" x-model="d2" @input="syncer('d2')"
                                                   :class="couleur(d2)"
                                                   class="w-20 rounded-md border border-gray-300 bg-white px-2 py-1.5 text-center text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <input type="text" inputmode="decimal" placeholder="—"
                                                   :disabled="disp" x-model="compo" @input="syncer('compo')"
                                                   :class="couleur(compo)"
                                                   class="w-20 rounded-md border border-gray-300 bg-white px-2 py-1.5 text-center text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <input type="checkbox" :checked="disp" @change="onDispense($event)"
                                                   class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-gray-600">
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <span x-text="moyenne()"
                                                  class="font-semibold text-gray-900 dark:text-gray-100"></span>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <x-filament::button wire:click="enregistrer" size="lg" icon="heroicon-o-check">
                                Enregistrer tout
                            </x-filament::button>

                            <x-filament::button tag="a" href="{{ \App\Filament\Pages\ImportNotes::getUrl() }}" color="gray" size="lg" icon="heroicon-o-arrow-up-tray">
                                Importer CSV
                            </x-filament::button>

                            <x-filament::button tag="a" href="{{ \App\Filament\Resources\AbsenceResource::getUrl('index') }}" color="gray" size="lg" icon="heroicon-o-user-minus">
                                Voir absences
                            </x-filament::button>

                            <x-filament::button tag="a" href="{{ \App\Filament\Resources\EvaluationResource::getUrl('index') }}" color="gray" size="lg" icon="heroicon-o-clipboard-document-list">
                                Évaluations
                            </x-filament::button>
                        </div>
                    </x-filament::section>
                @endif
            @endif
        @endif
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('ligneNote', () => ({
                disp: false,
                d1: null,
                d2: null,
                compo: null,
                base: null,

                init() {
                    this.base = this.$root.dataset.base;
                    this.d1 = this.$root.dataset.d1 || null;
                    this.d2 = this.$root.dataset.d2 || null;
                    this.compo = this.$root.dataset.compo || null;
                    this.disp = this.$root.dataset.disp === '1';
                },

                moyenne() {
                    const normaliser = (v) => {
                        if (v === null || v === '') return null;
                        const n = parseFloat(String(v).replace(',', '.'));
                        return Number.isNaN(n) ? null : n;
                    };
                    const a = normaliser(this.d1);
                    const b = normaliser(this.d2);
                    if (a === null || b === null) return '';
                    return ((a + b) / 2).toFixed(2);
                },

                couleur(v) {
                    if (v === null || v === '') return '';
                    const n = parseFloat(String(v).replace(',', '.'));
                    if (Number.isNaN(n)) return 'border-red-500';
                    if (n < 10) return 'text-red-600';
                    if (n <= 12) return 'text-orange-600';
                    return 'text-gray-900 dark:text-gray-100';
                },

                syncer(key) {
                    $wire.set(this.base + '.' + key, this[key], false);
                },

                onDispense(ev) {
                    this.disp = ev.target.checked;
                    if (this.disp) {
                        this.d1 = null;
                        this.d2 = null;
                        this.compo = null;
                    }
                    this.syncer('dispense');
                    this.syncer('d1');
                    this.syncer('d2');
                    this.syncer('compo');
                },
            }));
        });
    </script>
</x-filament-panels::page>