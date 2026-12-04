<x-filament-panels::page>
    <style>
        [x-cloak] { display: none !important; }

        .vsp {
            --vsp-line: color-mix(in oklab, var(--color-gray-950) 10%, transparent);
            --vsp-line-soft: color-mix(in oklab, var(--color-gray-950) 6%, transparent);
            --vsp-surface: color-mix(in oklab, var(--color-gray-950) 3%, var(--color-white));
            --vsp-card: var(--color-white);
            --vsp-ink: var(--color-gray-950);
            --vsp-muted: color-mix(in oklab, var(--color-gray-950) 55%, transparent);
            --vsp-accent: var(--primary-600, #4f46e5);
            --vsp-accent-soft: color-mix(in oklab, var(--primary-600, #4f46e5) 10%, transparent);
            --vsp-radius: 14px;
            display: flex;
            flex-direction: column;
            gap: 1.15rem;
            color: var(--vsp-ink);
        }

        html.dark .vsp {
            --vsp-line: color-mix(in oklab, var(--color-white) 14%, transparent);
            --vsp-line-soft: color-mix(in oklab, var(--color-white) 8%, transparent);
            --vsp-surface: color-mix(in oklab, var(--color-white) 5%, transparent);
            --vsp-card: var(--color-gray-900);
            --vsp-ink: var(--color-white);
            --vsp-muted: color-mix(in oklab, var(--color-white) 58%, transparent);
        }

        .vsp-tabs { display: flex; justify-content: center; }

        /* Intro note */
        .vsp-note { display: flex; align-items: flex-start; gap: .6rem; padding: .8rem 1rem; border-radius: 12px; background: var(--vsp-accent-soft); border: 1px solid color-mix(in oklab, var(--primary-600, #4f46e5) 20%, transparent); font-size: .85rem; line-height: 1.5; }
        .vsp-note b { font-weight: 600; }
        .vsp-note-icon { width: 1.15rem; height: 1.15rem; flex: none; margin-top: 2px; color: var(--vsp-accent); }

        /* Modules: two readable columns, independent of how many modules exist */
        .vsp-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; align-items: start; }
        @media (min-width: 1024px) { .vsp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

        .vsp-card { display: flex; flex-direction: column; background: var(--vsp-card); border: 1px solid var(--vsp-line-soft); border-radius: var(--vsp-radius); overflow: hidden; }
        .vsp-card-head { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1rem .7rem; }
        .vsp-card-head h3 { margin: 0; font-size: .95rem; font-weight: 600; letter-spacing: -.005em; }
        .vsp-count { flex: none; padding: .1rem .5rem; border-radius: 999px; background: var(--vsp-surface); color: var(--vsp-muted); font-size: .75rem; font-weight: 600; }

        .vsp-search { position: relative; padding: 0 1rem .6rem; }
        .vsp-search-icon { position: absolute; left: 1.65rem; top: .42rem; width: 1rem; height: 1rem; color: var(--vsp-muted); }
        .vsp-search input { width: 100%; padding: .5rem .7rem .5rem 2.15rem; border: 1px solid var(--vsp-line-soft); border-radius: 9px; background: var(--vsp-surface); color: var(--vsp-ink); font-size: .85rem; outline: none; }
        .vsp-search input:focus { border-color: var(--vsp-accent); box-shadow: 0 0 0 3px var(--vsp-accent-soft); }

        .vsp-picker { max-height: 18rem; overflow-y: auto; padding: 0 .5rem; scrollbar-width: thin; }
        .vsp-picker::-webkit-scrollbar { width: 8px; }
        .vsp-picker::-webkit-scrollbar-thumb { background: var(--vsp-line); border-radius: 999px; }

        .vsp-row { display: flex; align-items: flex-start; gap: .7rem; padding: .5rem .5rem; border-radius: 9px; cursor: pointer; }
        .vsp-row:hover { background: var(--vsp-surface); }
        .vsp-row input { appearance: none; -webkit-appearance: none; position: relative; flex: none; width: 19px; height: 19px; margin: 1px 0 0; border: 1.5px solid var(--vsp-line); border-radius: 5px; background: transparent; cursor: pointer; transition: .12s; }
        .vsp-row input:hover { border-color: var(--vsp-accent); }
        .vsp-row input:checked { background: var(--vsp-accent); border-color: var(--vsp-accent); }
        .vsp-row input:checked::after { content: ""; position: absolute; left: 6px; top: 2px; width: 5px; height: 9px; border: solid #fff; border-width: 0 2px 2px 0; transform: rotate(45deg); }
        .vsp-row input:focus-visible { outline: 2px solid var(--vsp-accent); outline-offset: 2px; }
        .vsp-row-text { display: flex; flex-direction: column; gap: .1rem; min-width: 0; }
        .vsp-row-label { font-size: .9rem; line-height: 1.35; }
        .vsp-row-key { font-family: var(--mono-font-family, ui-monospace, SFMono-Regular, Menlo, monospace); font-size: .72rem; color: var(--vsp-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .vsp-card-foot { display: flex; align-items: center; gap: .35rem; margin-top: auto; padding: .5rem 1rem .6rem; border-top: 1px solid var(--vsp-line-soft); font-size: .78rem; color: var(--vsp-muted); }
        .vsp-card-foot button { padding: .1rem .25rem; border: 0; border-radius: 6px; background: none; color: inherit; font: inherit; font-weight: 600; cursor: pointer; transition: .12s; }
        .vsp-card-foot button:hover { color: var(--vsp-accent); background: var(--vsp-accent-soft); }

        /* Dropzone and file */
        .vsp-upload-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; }
        @media (min-width: 1024px) { .vsp-upload-grid { grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); } }

        .vsp-drop { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .35rem; padding: 1.75rem 1rem; border: 1.5px dashed var(--vsp-line); border-radius: var(--vsp-radius); background: var(--vsp-surface); text-align: center; cursor: pointer; transition: .15s; }
        .vsp-drop:hover { border-color: var(--vsp-accent); background: var(--vsp-accent-soft); }
        .vsp-drop input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
        .vsp-drop-icon { width: 1.75rem; height: 1.75rem; color: var(--vsp-accent); }
        .vsp-drop-title { font-size: .92rem; font-weight: 600; }
        .vsp-drop-hint { font-size: .8rem; color: var(--vsp-muted); }

        .vsp-file { display: flex; align-items: center; gap: .75rem; padding: .85rem 1rem; background: var(--vsp-card); border: 1px solid var(--vsp-line-soft); border-radius: var(--vsp-radius); }
        .vsp-file-icon { width: 1.35rem; height: 1.35rem; flex: none; color: var(--vsp-accent); }
        .vsp-file-body { min-width: 0; flex: 1; }
        .vsp-file-name { font-size: .9rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vsp-file-meta { font-size: .78rem; color: var(--vsp-muted); }

        /* Conflict mode */
        .vsp-mode { display: flex; flex-direction: column; gap: .5rem; padding: .9rem 1rem; background: var(--vsp-card); border: 1px solid var(--vsp-line-soft); border-radius: var(--vsp-radius); }
        .vsp-kicker { margin: 0; font-size: .7rem; font-weight: 600; letter-spacing: .07em; text-transform: uppercase; color: var(--vsp-muted); }
        .vsp-seg { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 4px; padding: 4px; border: 1px solid var(--vsp-line-soft); border-radius: 11px; background: var(--vsp-surface); }
        .vsp-seg label { position: relative; cursor: pointer; }
        .vsp-seg input { position: absolute; opacity: 0; pointer-events: none; }
        .vsp-seg span { display: block; padding: .45rem .5rem; border-radius: 8px; text-align: center; font-size: .82rem; font-weight: 600; color: var(--vsp-muted); transition: .15s; }
        .vsp-seg input:checked + span { background: var(--vsp-card); color: var(--vsp-ink); box-shadow: 0 1px 2px rgb(0 0 0 / .08); }
        .vsp-seg input:focus-visible + span { outline: 2px solid var(--vsp-accent); outline-offset: 1px; }
        .vsp-hint { margin: 0; font-size: .78rem; line-height: 1.5; color: var(--vsp-muted); }

        /* Action bar: full width, always reachable */
        .vsp-bar { position: sticky; bottom: .75rem; z-index: 5; display: flex; align-items: flex-end; gap: 1rem; flex-wrap: wrap; padding: 1rem 1.15rem; background: var(--vsp-card); border: 1px solid var(--vsp-line-soft); border-radius: var(--vsp-radius); box-shadow: 0 8px 24px -12px rgb(0 0 0 / .25), 0 2px 6px -2px rgb(0 0 0 / .08); }
        .vsp-bar-info { display: flex; flex-direction: column; gap: .15rem; flex: none; min-width: 8rem; }
        .vsp-bar-value { font-size: 1rem; font-weight: 650; }
        .vsp-bar-field { display: flex; flex-direction: column; gap: .3rem; flex: 1; min-width: 12rem; }
        .vsp-field-label { font-size: .8rem; font-weight: 500; color: var(--vsp-muted); }
        .vsp-input { width: 100%; padding: .55rem .7rem; border: 1px solid var(--vsp-line-soft); border-radius: 9px; background: var(--vsp-surface); color: var(--vsp-ink); font-size: .88rem; outline: none; }
        .vsp-input:focus { border-color: var(--vsp-accent); box-shadow: 0 0 0 3px var(--vsp-accent-soft); }
        .vsp-bar-actions { display: flex; align-items: center; gap: .5rem; flex: none; margin-left: auto; }

        .vsp-last { display: flex; align-items: flex-start; gap: .5rem; }
        .vsp-dot { flex: none; width: 9px; height: 9px; margin-top: .35rem; border-radius: 999px; background: var(--vsp-muted); }
        .vsp-last.is-preview .vsp-dot { background: #d97706; }
        .vsp-last.is-applied .vsp-dot { background: #059669; }
        .vsp-last-title { margin: 0 0 .1rem; font-size: .8rem; font-weight: 650; }

        /* Empty state */
        .vsp-empty { display: flex; flex-direction: column; align-items: center; gap: .45rem; padding: 2rem; border: 1px dashed var(--vsp-line); border-radius: var(--vsp-radius); color: var(--vsp-muted); font-size: .88rem; text-align: center; }
        .vsp-empty-icon { width: 1.6rem; height: 1.6rem; }

        /* Report */
        .vsp-report { background: var(--vsp-card); border: 1px solid var(--vsp-line-soft); border-left-width: 3px; border-radius: var(--vsp-radius); overflow: hidden; }
        .vsp-report.is-preview { border-left-color: #f59e0b; }
        .vsp-report.is-applied { border-left-color: #10b981; }
        .vsp-report-head { display: flex; align-items: flex-start; gap: .75rem; flex-wrap: wrap; padding: 1rem 1.15rem; border-bottom: 1px solid var(--vsp-line-soft); }
        .vsp-report-icon { width: 1.25rem; height: 1.25rem; flex: none; margin-top: 1px; }
        .is-preview .vsp-report-icon { color: #d97706; }
        .is-applied .vsp-report-icon { color: #059669; }
        .vsp-report-title { margin: 0; font-size: .95rem; font-weight: 650; }
        .vsp-report-note { margin: .2rem 0 0; font-size: .82rem; line-height: 1.5; color: var(--vsp-muted); }
        .vsp-pill { margin-left: auto; max-width: 100%; padding: .2rem .6rem; border-radius: 999px; background: var(--vsp-surface); color: var(--vsp-muted); font-family: var(--mono-font-family, ui-monospace, monospace); font-size: .72rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vsp-stats { display: flex; flex-wrap: wrap; gap: 1.75rem; padding: 1rem 1.15rem; }
        .vsp-stat { display: flex; flex-direction: column; gap: .1rem; min-width: 4.5rem; }
        .vsp-stat-num { font-size: 1.4rem; font-weight: 700; line-height: 1.1; }
        .vsp-stat-label { font-size: .72rem; letter-spacing: .05em; text-transform: uppercase; color: var(--vsp-muted); }
        .is-created { color: #059669; }
        .is-updated { color: #0284c7; }
        .is-duplicated { color: var(--vsp-accent); }
        .is-skipped { color: var(--vsp-muted); }
        .is-failed { color: #dc2626; }
        html.dark .is-created { color: #34d399; }
        html.dark .is-updated { color: #38bdf8; }
        html.dark .is-failed { color: #f87171; }

        .vsp-log { border-top: 1px solid var(--vsp-line-soft); }
        .vsp-log summary { padding: .7rem 1.15rem; font-size: .82rem; font-weight: 600; color: var(--vsp-muted); cursor: pointer; list-style: none; }
        .vsp-log summary::-webkit-details-marker { display: none; }
        .vsp-log summary::before { content: "▸ "; }
        .vsp-log[open] summary::before { content: "▾ "; }
        .vsp-log-list { max-height: 16rem; overflow-y: auto; margin: 0; padding: 0 .65rem .85rem; list-style: none; scrollbar-width: thin; }
        .vsp-log-row { display: flex; align-items: flex-start; gap: .55rem; padding: .35rem .5rem; border-radius: 7px; font-size: .82rem; }
        .vsp-log-row:hover { background: var(--vsp-surface); }
        .vsp-log-level { flex: none; margin-top: 1px; padding: .05rem .4rem; border-radius: 5px; font-family: var(--mono-font-family, ui-monospace, monospace); font-size: .68rem; text-transform: uppercase; }
        .lv-error { background: #fee2e2; color: #b91c1c; }
        .lv-warning { background: #fef3c7; color: #b45309; }
        .lv-info { background: var(--vsp-surface); color: var(--vsp-muted); }
        html.dark .lv-error { background: rgb(220 38 38 / .2); color: #fca5a5; }
        html.dark .lv-warning { background: rgb(245 158 11 / .2); color: #fcd34d; }

        .vsp-spin { display: inline-block; width: 1rem; height: 1rem; border: 2px solid currentColor; border-right-color: transparent; border-radius: 999px; animation: vsp-spin .6s linear infinite; }
        @keyframes vsp-spin { to { transform: rotate(360deg); } }
    </style>

    <div class="vsp">
        <div class="vsp-tabs">
            <x-filament::tabs>
                <x-filament::tabs.item
                    tag="button"
                    icon="heroicon-m-arrow-down-tray"
                    :active="$tab === 'export'"
                    wire:click="$set('tab', 'export')"
                >
                    {{ __('voodbuilder::admin.site_pack.export_tab') }}
                </x-filament::tabs.item>

                <x-filament::tabs.item
                    tag="button"
                    icon="heroicon-m-arrow-up-tray"
                    :active="$tab === 'import'"
                    wire:click="$set('tab', 'import')"
                >
                    {{ __('voodbuilder::admin.site_pack.import_tab') }}
                </x-filament::tabs.item>
            </x-filament::tabs>
        </div>

        @if ($tab === 'export')
            <div
                x-data="{ selected: {{ $exportSelectedCount }} }"
                @change="selected = $el.querySelectorAll('.vsp-picker input[type=checkbox]:checked').length"
                class="vsp"
                style="gap: 1.15rem"
            >
                <div class="vsp-note">
                    <x-filament::icon icon="heroicon-m-information-circle" class="vsp-note-icon" />

                    <div>
                        <b>{{ __('voodbuilder::admin.site_pack.export_heading') }}</b> —
                        {{ __('voodbuilder::admin.site_pack.export_help') }}
                    </div>
                </div>

                @include('voodbuilder::filament.pages.partials.picker', [
                    'groups' => $exportGroups,
                    'statePath' => 'exportUnits',
                    'empty' => __('voodbuilder::admin.site_pack.export_empty'),
                ])

                <div class="vsp-bar">
                    <div class="vsp-bar-info">
                        <span class="vsp-kicker">{{ __('voodbuilder::admin.site_pack.pack_heading') }}</span>

                        <span class="vsp-bar-value" x-text="selected === 0 ? @js(__('voodbuilder::admin.site_pack.pack_all')) : @js(__('voodbuilder::admin.site_pack.pack_selected')).replace(':count', selected)">{{ $exportSelectedCount === 0
                            ? __('voodbuilder::admin.site_pack.pack_all')
                            : __('voodbuilder::admin.site_pack.pack_selected', ['count' => $exportSelectedCount]) }}</span>
                    </div>

                    <div class="vsp-bar-field">
                        <label class="vsp-field-label" for="vsp-export-label">{{ __('voodbuilder::admin.site_pack.export_label') }}</label>

                        <input
                            id="vsp-export-label"
                            class="vsp-input"
                            type="text"
                            maxlength="60"
                            wire:model="exportLabel"
                            placeholder="{{ config('app.name') }}"
                        >
                    </div>

                    <div class="vsp-bar-actions">
                        <x-filament::button
                            tag="button"
                            icon="heroicon-m-arrow-down-tray"
                            wire:click="export"
                            wire:loading.attr="disabled"
                            wire:target="export"
                        >
                            {{ __('voodbuilder::admin.site_pack.export') }}
                        </x-filament::button>
                    </div>
                </div>

                <p class="vsp-hint">{{ __('voodbuilder::admin.site_pack.export_label_help') }}</p>
            </div>
        @else
            <div
                x-data="{ selected: {{ $importSelectedCount }} }"
                @change="selected = $el.querySelectorAll('.vsp-picker input[type=checkbox]:checked').length"
                class="vsp"
                style="gap: 1.15rem"
            >
                <div class="vsp-upload-grid">
                    @if ($packName === null)
                        <label class="vsp-drop">
                            <input type="file" accept=".zip,application/zip" wire:model="pack">

                            <x-filament::icon icon="heroicon-o-cloud-arrow-up" class="vsp-drop-icon" />
                            <span class="vsp-drop-title">{{ __('voodbuilder::admin.site_pack.drop_title') }}</span>
                            <span class="vsp-drop-hint">{{ __('voodbuilder::admin.site_pack.drop_hint') }}</span>
                        </label>
                    @else
                        <div class="vsp-file">
                            <x-filament::icon icon="heroicon-o-archive-box" class="vsp-file-icon" />

                            <div class="vsp-file-body">
                                <div class="vsp-file-name">{{ $packName }}</div>
                                <div class="vsp-file-meta">{{ __('voodbuilder::admin.site_pack.units_in_pack', ['count' => $importUnitCount]) }}</div>
                            </div>

                            <x-filament::button tag="button" color="gray" size="sm" wire:click="clearPack">
                                {{ __('voodbuilder::admin.site_pack.change_file') }}
                            </x-filament::button>
                        </div>
                    @endif

                    <div class="vsp-mode">
                        <span class="vsp-kicker">{{ __('voodbuilder::admin.site_pack.mode') }}</span>

                        <div class="vsp-seg">
                            @foreach (['skip', 'update', 'duplicate'] as $value)
                                <label>
                                    <input type="radio" wire:model="mode" value="{{ $value }}">
                                    <span>{{ __('voodbuilder::admin.site_pack.mode_'.$value) }}</span>
                                </label>
                            @endforeach
                        </div>

                        <p class="vsp-hint">{{ __('voodbuilder::admin.site_pack.mode_help') }}</p>
                    </div>
                </div>

                <span wire:loading wire:target="pack" class="vsp-hint">{{ __('voodbuilder::admin.site_pack.file_uploading') }}</span>

                @include('voodbuilder::filament.pages.partials.picker', [
                    'groups' => $importGroups,
                    'statePath' => 'importUnits',
                    'empty' => __('voodbuilder::admin.site_pack.units_pending'),
                ])

                <div class="vsp-bar">
                    <div class="vsp-bar-info">
                        <span class="vsp-kicker">{{ __('voodbuilder::admin.site_pack.units_heading') }}</span>

                        <span class="vsp-bar-value" x-text="selected === 0 ? @js(__('voodbuilder::admin.site_pack.pack_all')) : @js(__('voodbuilder::admin.site_pack.pack_selected')).replace(':count', selected)">{{ $importSelectedCount === 0
                            ? __('voodbuilder::admin.site_pack.pack_all')
                            : __('voodbuilder::admin.site_pack.pack_selected', ['count' => $importSelectedCount]) }}</span>
                    </div>

                    <div class="vsp-bar-field">
                        @if (is_array($report))
                            <div @class(['vsp-last', 'is-preview' => $reportIsPreview, 'is-applied' => ! $reportIsPreview])>
                                <span class="vsp-dot"></span>

                                <div>
                                    <p class="vsp-last-title">
                                        {{ $reportIsPreview
                                            ? __('voodbuilder::admin.site_pack.report_preview_title')
                                            : __('voodbuilder::admin.site_pack.report_applied_title') }}
                                    </p>

                                    <p class="vsp-hint">
                                        {{ __('voodbuilder::admin.site_pack.summary', [
                                            'created' => $report['created'] ?? 0,
                                            'updated' => $report['updated'] ?? 0,
                                            'skipped' => $report['skipped'] ?? 0,
                                            'failed' => $report['failed'] ?? 0,
                                        ]) }}
                                    </p>
                                </div>
                            </div>
                        @else
                            <p class="vsp-hint">{{ __('voodbuilder::admin.site_pack.preview_help') }}</p>
                        @endif
                    </div>

                    <div class="vsp-bar-actions">
                        <x-filament::button
                            tag="button"
                            color="gray"
                            icon="heroicon-m-eye"
                            wire:click="preview"
                            wire:loading.attr="disabled"
                            wire:target="preview,import"
                            :disabled="$pack === null"
                        >
                            {{ __('voodbuilder::admin.site_pack.preview') }}
                        </x-filament::button>

                        <x-filament::button
                            tag="button"
                            icon="heroicon-m-arrow-up-tray"
                            wire:click="import"
                            wire:loading.attr="disabled"
                            wire:target="preview,import"
                            wire:confirm="{{ __('voodbuilder::admin.site_pack.import_confirm') }}"
                            :disabled="$pack === null"
                        >
                            {{ __('voodbuilder::admin.site_pack.import') }}
                        </x-filament::button>
                    </div>
                </div>
            </div>
        @endif

        @if (is_array($report))
            <section @class(['vsp-report', 'is-preview' => $reportIsPreview, 'is-applied' => ! $reportIsPreview])>
                <div class="vsp-report-head">
                    <x-filament::icon
                        :icon="$reportIsPreview ? 'heroicon-o-beaker' : 'heroicon-o-check-badge'"
                        class="vsp-report-icon"
                    />

                    <div>
                        <p class="vsp-report-title">
                            {{ $reportIsPreview
                                ? __('voodbuilder::admin.site_pack.report_preview_title')
                                : __('voodbuilder::admin.site_pack.report_applied_title') }}
                        </p>

                        <p class="vsp-report-note">
                            {{ $reportIsPreview
                                ? __('voodbuilder::admin.site_pack.report_preview_note')
                                : __('voodbuilder::admin.site_pack.report_applied_note') }}
                        </p>
                    </div>

                    @if (filled($reportPack))
                        <span class="vsp-pill">{{ $reportPack }}</span>
                    @endif
                </div>

                <div class="vsp-stats">
                    @foreach (['created' => 'success', 'updated' => 'info', 'duplicated' => 'duplicated', 'skipped' => 'skipped', 'failed' => 'failed'] as $key => $tone)
                        <div class="vsp-stat">
                            <span class="vsp-stat-num is-{{ $tone }}">{{ (int) ($report[$key] ?? 0) }}</span>
                            <span class="vsp-stat-label">{{ __('voodbuilder::admin.site_pack.'.$key) }}</span>
                        </div>
                    @endforeach
                </div>

                @php($messages = array_values((array) ($report['messages'] ?? [])))

                @if ($messages !== [])
                    <details class="vsp-log">
                        <summary>{{ __('voodbuilder::admin.site_pack.messages_heading') }} ({{ count($messages) }})</summary>

                        <ul class="vsp-log-list">
                            @foreach (array_slice($messages, 0, 200) as $message)
                                @php($level = $message['level'] ?? 'info')

                                <li class="vsp-log-row">
                                    <span class="vsp-log-level lv-{{ in_array($level, ['error', 'warning'], true) ? $level : 'info' }}">{{ $level }}</span>
                                    <span>{{ $message['message'] ?? '' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>
        @endif
    </div>
</x-filament-panels::page>
