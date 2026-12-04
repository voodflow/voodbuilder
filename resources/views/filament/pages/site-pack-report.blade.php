@if (is_array($report))
    @php
        $messages = array_values((array) ($report['messages'] ?? []));
        $stats = [
            'created' => ['color' => 'success'],
            'updated' => ['color' => 'info'],
            'duplicated' => ['color' => 'primary'],
            'skipped' => ['color' => 'gray'],
            'failed' => ['color' => 'danger'],
        ];
    @endphp

    <div class="mt-6" wire:key="site-pack-report-{{ md5((string) json_encode($messages)) }}">
        <x-filament::section
            :heading="__('voodbuilder::admin.site_pack.report_heading')"
            icon="heroicon-o-clipboard-document-check"
        >
            <div class="flex flex-wrap items-center gap-6">
                @foreach ($stats as $key => $meta)
                    <div class="flex items-center gap-2">
                        <x-filament::badge :color="$meta['color']" size="lg">
                            {{ (int) ($report[$key] ?? 0) }}
                        </x-filament::badge>

                        <span class="text-sm text-gray-500 dark:text-gray-400">
                            {{ __('voodbuilder::admin.site_pack.'.$key) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        @if ($messages !== [])
            <div class="mt-4">
                <x-filament::section
                    :heading="__('voodbuilder::admin.site_pack.messages_heading')"
                    icon="heroicon-o-chat-bubble-left-ellipsis"
                    collapsible
                    collapsed
                >
                    <div class="space-y-2">
                        @foreach (array_slice($messages, 0, 100) as $message)
                            @php
                                $level = $message['level'] ?? 'info';
                                $color = match ($level) {
                                    'error' => 'danger',
                                    'warning' => 'warning',
                                    'success' => 'success',
                                    default => 'gray',
                                };
                            @endphp

                            <div class="flex items-center gap-3">
                                <x-filament::badge :color="$color">
                                    {{ $level }}
                                </x-filament::badge>

                                <span class="text-sm text-gray-700 dark:text-gray-200">
                                    {{ $message['message'] ?? '' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            </div>
        @endif
    </div>
@endif
