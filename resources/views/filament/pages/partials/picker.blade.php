{{--
    Unit picker: one card per module, native checkboxes bound to
    `{statePath}.{module}`. Filtering and "tutte / nessuna" are pure Alpine, so
    they never cost a round trip; only the checkbox change reaches Livewire.

    @var array<string, array{label: string, units: list<\Voodflow\Voodbuilder\SitePack\SitePackUnit>}> $groups
    @var string $statePath
    @var string $empty
--}}

@if ($groups === [])
    <div class="vsp-empty">
        <x-filament::icon icon="heroicon-o-archive-box-x-mark" class="vsp-empty-icon" />
        <p>{{ $empty }}</p>
    </div>
@else
    <div class="vsp-grid">
        @foreach ($groups as $module => $group)
            @php($total = count($group['units']))

            <section class="vsp-card" x-data="{ q: '' }" wire:key="{{ $statePath }}-{{ $module }}">
                <header class="vsp-card-head">
                    <h3>{{ $group['label'] }}</h3>

                    <span class="vsp-count">{{ $total }}</span>
                </header>

                @if ($total > 8)
                    <div class="vsp-search">
                        <x-filament::icon icon="heroicon-m-magnifying-glass" class="vsp-search-icon" />

                        <input
                            type="search"
                            x-model="q"
                            placeholder="{{ __('voodbuilder::admin.site_pack.search_unit') }}"
                            aria-label="{{ __('voodbuilder::admin.site_pack.search_unit') }}"
                        >
                    </div>
                @endif

                <div class="vsp-picker" x-ref="list">
                    @foreach ($group['units'] as $unit)
                        <label
                            class="vsp-row"
                            wire:key="{{ $statePath }}-{{ $module }}-{{ md5($unit->key) }}"
                            data-search="{{ mb_strtolower($unit->label.' '.$unit->key) }}"
                            x-show="q === '' || $el.dataset.search.includes(q.toLowerCase())"
                        >
                            <input
                                type="checkbox"
                                wire:model="{{ $statePath }}.{{ $module }}"
                                value="{{ $unit->key }}"
                            >

                            <span class="vsp-row-text">
                                <span class="vsp-row-label">{{ $unit->label }}</span>
                                <span class="vsp-row-key">{{ $unit->key }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <footer class="vsp-card-foot">
                    <button
                        type="button"
                        @click="$refs.list.querySelectorAll('input[type=checkbox]').forEach(cb => { if (! cb.checked) { cb.checked = true; cb.dispatchEvent(new Event('change', { bubbles: true })) } })"
                    >{{ __('voodbuilder::admin.site_pack.select_all') }}</button>

                    <span aria-hidden="true">·</span>

                    <button
                        type="button"
                        @click="$refs.list.querySelectorAll('input[type=checkbox]').forEach(cb => { if (cb.checked) { cb.checked = false; cb.dispatchEvent(new Event('change', { bubbles: true })) } })"
                    >{{ __('voodbuilder::admin.site_pack.clear_all') }}</button>
                </footer>
            </section>
        @endforeach
    </div>
@endif
