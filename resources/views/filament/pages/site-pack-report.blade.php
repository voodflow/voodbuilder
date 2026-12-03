@if (is_array($report))
    <div class="mt-6 space-y-4" wire:key="site-pack-report-{{ md5(json_encode($report['messages']) ?: '') }}">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach ([
                'created' => ['label' => __('voodbuilder::admin.site_pack.created'), 'tone' => 'text-success-600 dark:text-success-400'],
                'updated' => ['label' => __('voodbuilder::admin.site_pack.updated'), 'tone' => 'text-info-600 dark:text-info-400'],
                'duplicated' => ['label' => __('voodbuilder::admin.site_pack.duplicated'), 'tone' => 'text-primary-600 dark:text-primary-400'],
                'skipped' => ['label' => __('voodbuilder::admin.site_pack.skipped'), 'tone' => 'text-gray-600 dark:text-gray-400'],
                'failed' => ['label' => __('voodbuilder::admin.site_pack.failed'), 'tone' => 'text-danger-600 dark:text-danger-400'],
            ] as $key => $meta)
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div class="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        {{ $meta['label'] }}
                    </div>
                    <div class="mt-1 text-2xl font-semibold {{ $meta['tone'] }}">
                        {{ (int) ($report[$key] ?? 0) }}
                    </div>
                </div>
            @endforeach
        </div>

        @if (filled($report['messages'] ?? []))
            <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="max-h-[28rem] divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
                    @foreach ($report['messages'] as $message)
                        @php
                            $level = $message['level'] ?? 'info';
                            $tone = match ($level) {
                                'error' => 'text-danger-600 dark:text-danger-400',
                                'warning' => 'text-warning-600 dark:text-warning-400',
                                default => 'text-gray-600 dark:text-gray-400',
                            };
                        @endphp
                        <div class="flex items-start gap-3 bg-white px-4 py-2 text-sm dark:bg-gray-900">
                            <span class="mt-0.5 font-mono text-xs uppercase {{ $tone }}">{{ $level }}</span>
                            <span class="text-gray-700 dark:text-gray-200">{{ $message['message'] ?? '' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif
