<div class="vsp">
    <style>
        [x-cloak] { display: none !important; }

        .vsp {
            --vsp-line: color-mix(in oklab, var(--color-gray-950) 10%, transparent);
            --vsp-line-soft: color-mix(in oklab, var(--color-gray-950) 6%, transparent);
            --vsp-surface: color-mix(in oklab, var(--color-gray-950) 3%, var(--color-white));
            --vsp-card: var(--color-white);
            --vsp-ink: var(--color-gray-950);
            --vsp-muted: color-mix(in oklab, var(--color-gray-950) 52%, transparent);
            --vsp-accent: var(--primary-600, #4f46e5);
            --vsp-accent-soft: color-mix(in oklab, var(--primary-600, #4f46e5) 11%, transparent);
            --vsp-radius: 14px;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            color: var(--vsp-ink);
        }

        html.dark .vsp {
            --vsp-line: color-mix(in oklab, var(--color-white) 12%, transparent);
            --vsp-line-soft: color-mix(in oklab, var(--color-white) 7%, transparent);
            --vsp-surface: color-mix(in oklab, var(--color-white) 5%, transparent);
            --vsp-card: var(--color-gray-900);
            --vsp-ink: var(--color-white);
            --vsp-muted: color-mix(in oklab, var(--color-white) 55%, transparent);
        }

        /* Header */
        .vsp-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
        .vsp-head h1 { margin: 0; font-size: 1.35rem; font-weight: 650; letter-spacing: -.015em; }
        .vsp-head p { margin: .25rem 0 0; font-size: .875rem; color: var(--vsp-muted); }

        .vsp-tabs { display: inline-flex; gap: 4px; padding: 4px; border-radius: 12px; background: var(--vsp-surface); border: 1px solid var(--vsp-line-soft); }
        .vsp-tabs button { display: inline-flex; align-items: center; gap: .45rem; padding: .45rem .95rem; border: 0; border-radius: 9px; background: transparent; color: var(--vsp-muted); font-size: .85rem; font-weight: 600; cursor: pointer; transition: .15s; }
        .vsp-tabs button:hover { color: var(--vsp-ink); }
        .vsp-tabs button.is-on { background: var(--vsp-card); color: var(--vsp-ink); box-shadow: 0 1px 2px rgb(0 0 0 / .09), 0 1px 1px rgb(0 0 0 / .04); }
        .vsp-tab-icon { width: 1rem; height: 1rem; }

        /* Layout */
        .vsp-work { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; align-items: start; }
        @media (min-width: 1024px) {
            .vsp-work { grid-template-columns: minmax(0, 1fr) 300px; }
        }
        .vsp-main { display: flex; flex-direction: column; gap: .85rem; min-width: 0; }
        .vsp-side { position: sticky; top: 1rem; display: flex; flex-direction: column; gap: .75rem; }

        /* Intro note */
        .vsp-note { display: flex; align-items: flex-start; gap: .6rem; padding: .7rem .85rem; border-radius: 12px; background: var(--vsp-accent-soft); border: 1px solid color-mix(in oklab, var(--primary-600, #4f46e5) 20%, transparent); font-size: .8rem; line-height: 1.45; }
        .vsp-note b { font-weight: 600; }
        .vsp-note-icon { width: 1.1rem; height: 1.1rem; flex: none; margin-top: 1px; color: var(--vsp-accent); }

        /* Module cards */
        .vsp-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: .85rem; }
        .vsp-card { display: flex; flex-direction: column; background: var(--vsp-card); border: 1px solid var(--vsp-line-soft); border-radius: var(--vsp-radius); overflow: hidden; }
        .vsp-card-head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .7rem .9rem; border-bottom: 1px solid var(--vsp-line-soft); }
        .vsp-card-title { display: flex; align-items: center; gap: .5rem; min-width: 0; }
        .vsp-card-title h3 { margin: 0; font-size: .85rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vsp-count { flex: none; padding: .05rem .45rem; border-radius: 999px; background: var(--vsp-surface); color: var(--vsp-muted); font-size: .7rem; font-weight: 600; }

        .vsp-quick { display: flex; align-items: center; gap: .3rem; flex: none; font-size: .74rem; color: var(--vsp-muted); }
        .vsp-quick button { padding: .15rem .3rem; border: 0; border-radius: 6px; background: none; color: inherit; font: inherit; cursor: pointer; transition: .12s; }
        .vsp-quick button:hover { color: var(--vsp-accent); background: var(--vsp-accent-soft); }

        .vsp-search { position: relative; padding: .55rem .7rem 0; }
        .vsp-search-icon { position: absolute; left: 1.2rem; top: 1.05rem; width: 1rem; height: 1rem; color: var(--vsp-muted); }
        .vsp-search input { width: 100%; padding: .42rem .6rem .42rem 2rem; border: 1px solid var(--vsp-line-soft); border-radius: 9px; background: var(--vsp-surface); color: var(--vsp-ink); font-size: .8rem; outline: none; }
        .vsp-search input:focus { border-color: var(--vsp-accent); box-shadow: 0 0 0 3px var(--vsp-accent-soft); }

        .vsp-picker { max-height: 16rem; overflow-y: auto; padding: .35rem; scrollbar-width: thin; }

        .vsp-row { display: flex; align-items: flex-start; gap: .6rem; padding: .4rem .5rem; border-radius: 8px; cursor: pointer; }
        .vsp-row:hover { background: var(--vsp-surface); }
        .vsp-row input { appearance: none; -webkit-appearance: none; position: relative; flex: none; width: 18px; height: 18px; margin: 2px 0 0; border: 1.5px solid var(--vsp-line); border-radius: 5px; background: transparent; cursor: pointer; transition: .12s; }
        .vsp-row input:hover { border-color: var(--vsp-accent); }
        .vsp-row input:checked { background: var(--vsp-accent); border-color: var(--vsp-accent); }
        .vsp-row input:checked::after { content: ""; position: absolute; left: 5px; top: 1px; width: 5px; height: 9px; border: solid #fff; border-width: 0 2px 2px 0; transform: rotate(45deg); }
        .vsp-row input:focus-visible { outline: 2px solid var(--vsp-accent); outline-offset: 2px; }
        .vsp-row-text { display: flex; flex-direction: column; min-width: 0; }
        .vsp-row-label { font-size: .83rem; line-height: 1.35; }
        .vsp-row-key { font-family: var(--mono-font-family, ui-monospace, SFMono-Regular, Menlo, monospace); font-size: .68rem; color: var(--vsp-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        /* Sidebar */
        .vsp-side-card { display: flex; flex-direction: column; gap: .75rem; padding: 1rem; background: var(--vsp-card); border: 1px solid var(--vsp-line-soft); border-radius: var(--vsp-radius); }
        .vsp-kicker { margin: 0; font-size: .68rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--vsp-muted); }
        .vsp-side-value { margin: 0; font-size: 1.05rem; font-weight: 650; }
        .vsp-label { font-size: .78rem; font-weight: 500; color: var(--vsp-muted); }
        .vsp-input { width: 100%; padding: .5rem .6rem; border: 1px solid var(--vsp-line-soft); border-radius: 9px; background: var(--vsp-surface); color: var(--vsp-ink); font-size: .83rem; outline: none; }
        .vsp-input:focus { border-color: var(--vsp-accent); box-shadow: 0 0 0 3px var(--vsp-accent-soft); }
        .vsp-hint { margin: 0; font-size: .72rem; line-height: 1.45; color: var(--vsp-muted); }
        .vsp-field { display: flex; flex-direction: column; gap: .3rem; }

        /* Buttons */
        .vsp-btn { display: inline-flex; align-items: center; justify-content: center; gap: .45rem; padding: .55rem .9rem; border: 1px solid transparent; border-radius: 10px; font-size: .83rem; font-weight: 600; cursor: pointer; transition: .15s; }
        .vsp-btn:disabled { opacity: .5; cursor: not-allowed; }
        .vsp-btn-primary { background: var(--vsp-accent); color: #fff; box-shadow: 0 1px 2px rgb(0 0 0 / .14); }
        .vsp-btn-primary:not(:disabled):hover { filter: brightness(1.08); }
        .vsp-btn-ghost { background: transparent; border-color: var(--vsp-line); color: var(--vsp-ink); }
        .vsp-btn-ghost:not(:disabled):hover { background: var(--vsp-surface); }
        .vsp-btn-block { width: 100%; }
        .vsp-btn-icon { display: inline-flex; align-items: center; justify-content: center; width: 1rem; height: 1rem; }
        .vsp-spin { display: inline-block; width: 1rem; height: 1rem; border: 2px solid currentColor; border-right-color: transparent; border-radius: 999px; animation: vsp-spin .6s linear infinite; }
        @keyframes vsp-spin { to { transform: rotate(360deg); } }

        /* Dropzone and file */
        .vsp-drop { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .3rem; padding: 1.6rem 1rem; border: 1.5px dashed var(--vsp-line); border-radius: var(--vsp-radius); background: var(--vsp-surface); text-align: center; cursor: pointer; transition: .15s; }
        .vsp-drop:hover { border-color: var(--vsp-accent); background: var(--vsp-accent-soft); }
        .vsp-drop input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
        .vsp-drop-icon { width: 1.6rem; height: 1.6rem; color: var(--vsp-accent); }
        .vsp-drop-title { font-size: .88rem; font-weight: 600; }
        .vsp-drop-hint { font-size: .75rem; color: var(--vsp-muted); }
        .vsp-file { display: flex; align-items: center; gap: .65rem; padding: .65rem .8rem; background: var(--vsp-card); border: 1px solid var(--vsp-line-soft); border-radius: 11px; }
        .vsp-file-icon { width: 1.2rem; height: 1.2rem; flex: none; color: var(--vsp-accent); }
        .vsp-file-body { min-width: 0; flex: 1; }
        .vsp-file-name { font-size: .83rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vsp-file-meta { font-size: .72rem; color: var(--vsp-muted); }

        /* Segmented control */
        .vsp-seg { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 4px; padding: 4px; border: 1px solid var(--vsp-line-soft); border-radius: 11px; background: var(--vsp-surface); }
        .vsp-seg label { position: relative; cursor: pointer; }
        .vsp-seg input { position: absolute; opacity: 0; pointer-events: none; }
        .vsp-seg span { display: block; padding: .4rem .5rem; border-radius: 8px; text-align: center; font-size: .78rem; font-weight: 600; color: var(--vsp-muted); transition: .15s; }
        .vsp-seg input:checked + span { background: var(--vsp-card); color: var(--vsp-ink); box-shadow: 0 1px 2px rgb(0 0 0 / .08); }
        .vsp-seg input:focus-visible + span { outline: 2px solid var(--vsp-accent); outline-offset: 1px; }

        /* Empty state */
        .vsp-empty { display: flex; flex-direction: column; align-items: center; gap: .4rem; padding: 1.6rem; border: 1px dashed var(--vsp-line); border-radius: var(--vsp-radius); color: var(--vsp-muted); font-size: .83rem; text-align: center; }
        .vsp-empty-icon { width: 1.5rem; height: 1.5rem; }

        .vsp-last { display: flex; align-items: flex-start; gap: .5rem; padding: .6rem .7rem; border-radius: 10px; background: var(--vsp-surface); border: 1px solid var(--vsp-line-soft); }
        .vsp-last.is-preview { border-color: color-mix(in oklab, #f59e0b 45%, transparent); background: color-mix(in oklab, #f59e0b 10%, transparent); }
        .vsp-last.is-applied { border-color: color-mix(in oklab, #10b981 45%, transparent); background: color-mix(in oklab, #10b981 10%, transparent); }
        .vsp-dot { flex: none; width: 8px; height: 8px; margin-top: .35rem; border-radius: 999px; background: var(--vsp-muted); }
        .vsp-last.is-preview .vsp-dot { background: #d97706; }
        .vsp-last.is-applied .vsp-dot { background: #059669; }
        .vsp-last-title { margin: 0 0 .1rem; font-size: .76rem; font-weight: 650; }

        /* Report */
        .vsp-report { background: var(--vsp-card); border: 1px solid var(--vsp-line-soft); border-left-width: 3px; border-radius: var(--vsp-radius); overflow: hidden; }
        .vsp-report.is-preview { border-left-color: #f59e0b; }
        .vsp-report.is-applied { border-left-color: #10b981; }
        .vsp-report-head { display: flex; align-items: flex-start; gap: .7rem; flex-wrap: wrap; padding: .9rem 1rem; border-bottom: 1px solid var(--vsp-line-soft); }
        .vsp-report-icon { width: 1.15rem; height: 1.15rem; flex: none; margin-top: 1px; }
        .is-preview .vsp-report-icon { color: #d97706; }
        .is-applied .vsp-report-icon { color: #059669; }
        .vsp-report-title { margin: 0; font-size: .9rem; font-weight: 650; }
        .vsp-report-note { margin: .15rem 0 0; font-size: .78rem; line-height: 1.45; color: var(--vsp-muted); }
        .vsp-pill { margin-left: auto; max-width: 100%; padding: .2rem .55rem; border-radius: 999px; background: var(--vsp-surface); color: var(--vsp-muted); font-family: var(--mono-font-family, ui-monospace, monospace); font-size: .7rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vsp-stats { display: flex; flex-wrap: wrap; gap: 1.4rem; padding: .9rem 1rem; }
        .vsp-stat { display: flex; flex-direction: column; gap: .1rem; min-width: 4.5rem; }
        .vsp-stat-num { font-size: 1.3rem; font-weight: 700; line-height: 1.1; }
        .vsp-stat-label { font-size: .7rem; letter-spacing: .06em; text-transform: uppercase; color: var(--vsp-muted); }
        .is-created { color: #059669; }
        .is-updated { color: #0284c7; }
        .is-duplicated { color: var(--vsp-accent); }
        .is-skipped { color: var(--vsp-muted); }
        .is-failed { color: #dc2626; }
        html.dark .is-created { color: #34d399; }
        html.dark .is-updated { color: #38bdf8; }
        html.dark .is-failed { color: #f87171; }

        .vsp-log { border-top: 1px solid var(--vsp-line-soft); }
        .vsp-log summary { padding: .6rem 1rem; font-size: .78rem; font-weight: 600; color: var(--vsp-muted); cursor: pointer; list-style: none; }
        .vsp-log summary::-webkit-details-marker { display: none; }
        .vsp-log summary::before { content: "▸ "; }
        .vsp-log[open] summary::before { content: "▾ "; }
        .vsp-log-list { max-height: 16rem; overflow-y: auto; margin: 0; padding: .25rem .5rem .75rem; list-style: none; scrollbar-width: thin; }
        .vsp-log-row { display: flex; align-items: flex-start; gap: .5rem; padding: .3rem .5rem; border-radius: 7px; font-size: .78rem; }
        .vsp-log-row:hover { background: var(--vsp-surface); }
        .vsp-log-level { flex: none; margin-top: 1px; padding: .05rem .35rem; border-radius: 5px; font-family: var(--mono-font-family, ui-monospace, monospace); font-size: .65rem; text-transform: uppercase; }
        .lv-error { background: #fee2e2; color: #b91c1c; }
        .lv-warning { background: #fef3c7; color: #b45309; }
        .lv-info { background: var(--vsp-surface); color: var(--vsp-muted); }
        html.dark .lv-error { background: rgb(220 38 38 / .2); color: #fca5a5; }
        html.dark .lv-warning { background: rgb(245 158 11 / .2); color: #fcd34d; }

        @media (max-width: 640px) {
            .vsp-side { position: static; }
            .vsp-cards { grid-template-columns: minmax(0, 1fr); }
        }
    </style>

    <header class="vsp-head">
        <div>
            <h1>{{ $this->getTitle() }}</h1>
            <p>{{ __('voodbuilder::admin.site_pack.subtitle') }}</p>
        </div>

        <div class="vsp-tabs" role="tablist">
            <button
                type="button"
                role="tab"
                aria-selected="{{ $tab === 'export' ? 'true' : 'false' }}"
                @class(['is-on' => $tab === 'export'])
                wire:click="$set('tab', 'export')"
            >
                <x-filament::icon icon="heroicon-m-arrow-down-tray" class="vsp-tab-icon" />
                {{ __('voodbuilder::admin.site_pack.export_tab') }}
            </button>

            <button
                type="button"
                role="tab"
                aria-selected="{{ $tab === 'import' ? 'true' : 'false' }}"
                @class(['is-on' => $tab === 'import'])
                wire:click="$set('tab', 'import')"
            >
                <x-filament::icon icon="heroicon-m-arrow-up-tray" class="vsp-tab-icon" />
                {{ __('voodbuilder::admin.site_pack.import_tab') }}
            </button>
        </div>
    </header>

    @if ($tab === 'export')
        <div
            class="vsp-work"
            x-data="{ selected: {{ $exportSelectedCount }} }"
            @change="selected = $el.querySelectorAll('.vsp-picker input[type=checkbox]:checked').length"
        >
            <div class="vsp-main">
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
            </div>

            <aside class="vsp-side">
                <div class="vsp-side-card">
                    <p class="vsp-kicker">{{ __('voodbuilder::admin.site_pack.pack_heading') }}</p>

                    <p class="vsp-side-value">
                        <span x-text="selected === 0 ? @js(__('voodbuilder::admin.site_pack.pack_all')) : @js(__('voodbuilder::admin.site_pack.pack_selected')).replace(':count', selected)">{{ $exportSelectedCount === 0
                            ? __('voodbuilder::admin.site_pack.pack_all')
                            : __('voodbuilder::admin.site_pack.pack_selected', ['count' => $exportSelectedCount]) }}</span>
                    </p>

                    <div class="vsp-field">
                        <label class="vsp-label" for="vsp-export-label">{{ __('voodbuilder::admin.site_pack.export_label') }}</label>

                        <input
                            id="vsp-export-label"
                            class="vsp-input"
                            type="text"
                            maxlength="60"
                            wire:model="exportLabel"
                            placeholder="{{ config('app.name') }}"
                        >
                    </div>

                    <button
                        type="button"
                        class="vsp-btn vsp-btn-primary vsp-btn-block"
                        wire:click="export"
                        wire:loading.attr="disabled"
                        wire:target="export"
                    >
                        <span wire:loading.remove wire:target="export" class="vsp-btn-icon">
                            <x-filament::icon icon="heroicon-m-arrow-down-tray" class="vsp-btn-icon" />
                        </span>
                        <span wire:loading wire:target="export" class="vsp-spin"></span>

                        {{ __('voodbuilder::admin.site_pack.export') }}
                    </button>

                    <p class="vsp-hint">{{ __('voodbuilder::admin.site_pack.export_label_help') }}</p>
                </div>
            </aside>
        </div>
    @else
        <div
            class="vsp-work"
            x-data="{ selected: {{ $importSelectedCount }} }"
            @change="selected = $el.querySelectorAll('.vsp-picker input[type=checkbox]:checked').length"
        >
            <div class="vsp-main">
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

                        <button type="button" class="vsp-btn vsp-btn-ghost" wire:click="clearPack">
                            {{ __('voodbuilder::admin.site_pack.change_file') }}
                        </button>
                    </div>
                @endif

                <span wire:loading wire:target="pack" class="vsp-hint">{{ __('voodbuilder::admin.site_pack.file_uploading') }}</span>

                <div class="vsp-field">
                    <span class="vsp-label">{{ __('voodbuilder::admin.site_pack.mode') }}</span>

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

                @include('voodbuilder::filament.pages.partials.picker', [
                    'groups' => $importGroups,
                    'statePath' => 'importUnits',
                    'empty' => __('voodbuilder::admin.site_pack.units_pending'),
                ])
            </div>

            <aside class="vsp-side">
                <div class="vsp-side-card">
                    <p class="vsp-kicker">{{ __('voodbuilder::admin.site_pack.units_heading') }}</p>

                    <p class="vsp-side-value">
                        <span x-text="selected === 0 ? @js(__('voodbuilder::admin.site_pack.pack_all')) : @js(__('voodbuilder::admin.site_pack.pack_selected')).replace(':count', selected)">{{ $importSelectedCount === 0
                            ? __('voodbuilder::admin.site_pack.pack_all')
                            : __('voodbuilder::admin.site_pack.pack_selected', ['count' => $importSelectedCount]) }}</span>
                    </p>

                    <p class="vsp-hint">{{ __('voodbuilder::admin.site_pack.units_help') }}</p>

                    <button
                        type="button"
                        class="vsp-btn vsp-btn-ghost vsp-btn-block"
                        wire:click="preview"
                        wire:loading.attr="disabled"
                        wire:target="preview,import"
                        @disabled($pack === null)
                    >
                        <x-filament::icon icon="heroicon-m-eye" class="vsp-btn-icon" />
                        {{ __('voodbuilder::admin.site_pack.preview') }}
                    </button>

                    <button
                        type="button"
                        class="vsp-btn vsp-btn-primary vsp-btn-block"
                        wire:click="import"
                        wire:loading.attr="disabled"
                        wire:target="preview,import"
                        wire:confirm="{{ __('voodbuilder::admin.site_pack.import_confirm') }}"
                        @disabled($pack === null)
                    >
                        <x-filament::icon icon="heroicon-m-arrow-up-tray" class="vsp-btn-icon" />
                        {{ __('voodbuilder::admin.site_pack.import') }}
                    </button>

                    <p class="vsp-hint">{{ __('voodbuilder::admin.site_pack.preview_help') }}</p>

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
                    @endif
                </div>
            </aside>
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
