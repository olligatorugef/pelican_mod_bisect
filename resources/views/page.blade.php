@php
    $run = $this->run();
    $canManage = $this->canManage();
    $open = $run?->isOpen() ?? false;
    $setup = !$open && ($run === null || $this->showSetup || !in_array($run->status, ['finished', 'aborted', 'failed'], true));
    $t = fn (string $key, array $params = []) => __('mod-bisect::strings.' . $key, $params);
    $pollMode = $run?->isActive() ? 'fast' : ($run?->status === 'waiting' ? 'slow' : 'off');
    $poll = ['fast' => 'wire:poll.3s', 'slow' => 'wire:poll.10s', 'off' => ''][$pollMode];
@endphp

<x-filament-panels::page>
    {{-- A new key when the refresh rate changes: Livewire then sets up wire:poll on the new element. --}}
    <div class="mb" wire:key="mod-bisect-{{ $pollMode }}" {!! $poll !!}>
        <style>
            .mb { --mb-border: rgba(127, 127, 127, .22); --mb-muted: rgb(113, 113, 122); --mb-soft: rgba(127, 127, 127, .07); display: flex; flex-direction: column; gap: 1rem; }
            .mb-card { border: 1px solid var(--mb-border); border-radius: .875rem; padding: 1.125rem 1.25rem; display: flex; flex-direction: column; gap: .875rem; background: var(--mb-soft); }
            .mb-card h2 { font-size: 1.0625rem; font-weight: 600; }
            .mb-card h3 { font-size: .875rem; font-weight: 600; }
            .mb-muted { color: var(--mb-muted); font-size: .8125rem; line-height: 1.45; }
            .mb-row { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
            .mb-between { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between; }
            .mb-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: .875rem 1rem; }
            .mb-grid3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: .875rem 1rem; }
            @media (max-width: 900px) { .mb-grid, .mb-grid3 { grid-template-columns: minmax(0, 1fr); } }
            .mb-field { display: flex; flex-direction: column; gap: .3rem; font-size: .8125rem; }
            .mb-field > span { font-weight: 500; }
            .mb-field small { color: var(--mb-muted); font-size: .75rem; }
            .mb-field textarea { width: 100%; min-height: 7rem; font-family: ui-monospace, monospace; font-size: .75rem; border-radius: .5rem; border: 1px solid var(--mb-border); background: transparent; padding: .5rem .625rem; }
            .mb-check { display: flex; gap: .625rem; align-items: flex-start; font-size: .8125rem; }
            .mb-check small { display: block; color: var(--mb-muted); font-size: .75rem; }
            .mb-segment { display: inline-flex; border: 1px solid var(--mb-border); border-radius: .625rem; overflow: hidden; }
            .mb-segment button { padding: .5rem .875rem; font-size: .8125rem; text-align: left; }
            .mb-segment button + button { border-left: 1px solid var(--mb-border); }
            .mb-segment button.on { background: color-mix(in oklab, var(--primary-500) 18%, transparent); font-weight: 600; }
            .mb-steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); gap: .75rem; }
            @media (max-width: 900px) { .mb-steps { grid-template-columns: minmax(0, 1fr); } }
            .mb-step { display: flex; gap: .75rem; align-items: flex-start; }
            .mb-step b { display: inline-flex; width: 1.75rem; height: 1.75rem; flex: none; align-items: center; justify-content: center; border-radius: 9999px; background: color-mix(in oklab, var(--primary-500) 18%, transparent); color: var(--primary-500); font-size: .8125rem; }
            .mb-progress { height: .625rem; border-radius: 9999px; background: rgba(127, 127, 127, .2); overflow: hidden; }
            .mb-progress div { height: 100%; border-radius: 9999px; background: var(--primary-500); transition: width .6s; }
            .mb-big { font-size: 1.5rem; font-weight: 700; font-variant-numeric: tabular-nums; }
            .mb-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(8.5rem, 1fr)); gap: .75rem; }
            @media (max-width: 900px) { .mb-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
            .mb-stat { border: 1px solid var(--mb-border); border-radius: .75rem; padding: .75rem .875rem; }
            .mb-stat span { display: block; font-size: .75rem; color: var(--mb-muted); }
            .mb-table { width: 100%; font-size: .8125rem; border-collapse: collapse; }
            .mb-table th { text-align: left; font-weight: 500; color: var(--mb-muted); font-size: .75rem; padding: .375rem .5rem; border-bottom: 1px solid var(--mb-border); }
            .mb-table td { padding: .45rem .5rem; border-bottom: 1px solid var(--mb-border); vertical-align: top; }
            .mb-table tr:last-child td { border-bottom: 0; }
            .mb-scroll { max-height: 26rem; overflow: auto; border: 1px solid var(--mb-border); border-radius: .75rem; }
            .mb-file { font-family: ui-monospace, monospace; font-size: .75rem; color: var(--mb-muted); word-break: break-all; }
            .mb-pill { display: inline-block; font-size: .6875rem; padding: .05rem .45rem; border-radius: 9999px; border: 1px solid var(--mb-border); color: var(--mb-muted); margin: .1rem .15rem 0 0; }
            .mb-ok { color: rgb(22, 163, 74); }
            .mb-bad { color: rgb(220, 38, 38); }
            .mb-warn { border-color: rgba(234, 179, 8, .55); background: rgba(234, 179, 8, .08); }
            .mb-danger { border-color: rgba(220, 38, 38, .45); background: rgba(220, 38, 38, .06); }
            .mb-success { border-color: rgba(22, 163, 74, .45); background: rgba(22, 163, 74, .06); }
            .mb-culprit { display: flex; gap: .875rem; align-items: center; border: 1px solid rgba(220, 38, 38, .35); border-radius: .75rem; padding: .75rem .875rem; background: rgba(220, 38, 38, .05); }
            .mb-culprit .mb-icon { width: 2.25rem; height: 2.25rem; flex: none; border-radius: .625rem; display: flex; align-items: center; justify-content: center; background: rgba(220, 38, 38, .14); color: rgb(220, 38, 38); }
            .mb-console { font-family: ui-monospace, monospace; font-size: .72rem; line-height: 1.5; background: #0b0d12; color: #d4d4d8; border-radius: .625rem; padding: .75rem .875rem; max-height: 18rem; overflow: auto; word-break: break-all; }
            .mb-console div { white-space: pre-wrap; min-height: 1em; }
            .mb-console mark { background: rgba(220, 38, 38, .35); color: #fff; border-radius: .2rem; }
            .mb-dot { display: inline-block; width: .5rem; height: .5rem; border-radius: 9999px; background: currentColor; margin-right: .35rem; vertical-align: middle; }
            .mb-pulse { animation: mb-pulse 1.4s ease-in-out infinite; }
            @keyframes mb-pulse { 50% { opacity: .35; } }
            details.mb-details summary { cursor: pointer; font-size: .8125rem; font-weight: 500; }
        </style>

        {{-- ================================================================ setup --}}
        @if ($setup)
            <div class="mb-card">
                <div>
                    <h2>{{ $t('intro.title') }}</h2>
                    <p class="mb-muted">{{ $t('intro.text') }}</p>
                </div>
                <div class="mb-steps">
                    @foreach (['scan', 'bisect', 'result'] as $i => $step)
                        <div class="mb-step">
                            <b>{{ $i + 1 }}</b>
                            <div>
                                <h3>{{ $t('intro.steps.' . $step . '.title') }}</h3>
                                <p class="mb-muted">{{ $t('intro.steps.' . $step . '.text') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if (!$canManage)
                <div class="mb-card mb-warn"><p class="mb-muted">{{ $t('setup.no_permission') }}</p></div>
            @else
                <div class="mb-card">
                    <h2>{{ $t('setup.title') }}</h2>

                    <div class="mb-grid3">
                        <label class="mb-field">
                            <span>{{ $t('setup.preset') }}</span>
                            <x-filament::input.wrapper>
                                <x-filament::input.select wire:model.live="preset">
                                    @foreach ($this->presets() as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </x-filament::input.select>
                            </x-filament::input.wrapper>
                        </label>
                        <label class="mb-field">
                            <span>{{ $t('setup.folder') }}</span>
                            <x-filament::input.wrapper :valid="!$errors->has('folder')">
                                <x-filament::input type="text" wire:model="folder" placeholder="mods" />
                            </x-filament::input.wrapper>
                            @error('folder') <small class="mb-bad">{{ $message }}</small> @else <small>{{ $t('setup.folder_help') }}</small> @enderror
                        </label>
                        <label class="mb-field">
                            <span>{{ $t('setup.pattern') }}</span>
                            <x-filament::input.wrapper>
                                <x-filament::input type="text" wire:model="pattern" placeholder="*.jar" />
                            </x-filament::input.wrapper>
                            <small>{{ $t('setup.pattern_help') }}</small>
                        </label>
                    </div>

                    <div class="mb-field">
                        <span>{{ $t('setup.mode') }}</span>
                        <div class="mb-segment">
                            <button type="button" class="{{ $mode === 'auto' ? 'on' : '' }}" wire:click="$set('mode', 'auto')">
                                {{ $t('setup.modes.auto') }}<br><small>{{ $t('setup.modes.auto_help') }}</small>
                            </button>
                            <button type="button" class="{{ $mode === 'manual' ? 'on' : '' }}" wire:click="$set('mode', 'manual')">
                                {{ $t('setup.modes.manual') }}<br><small>{{ $t('setup.modes.manual_help') }}</small>
                            </button>
                        </div>
                    </div>

                    @if ($mode === 'auto')
                        <div class="mb-grid">
                            <label class="mb-field">
                                <span>{{ $t('setup.errors') }}</span>
                                <textarea wire:model="errorLines" spellcheck="false"></textarea>
                                <small>{{ $t('setup.errors_help') }}</small>
                            </label>
                            <div style="display:flex;flex-direction:column;gap:.875rem">
                                <div class="mb-grid">
                                    <label class="mb-field">
                                        <span>{{ $t('setup.stable') }}</span>
                                        <x-filament::input.wrapper suffix="s">
                                            <x-filament::input type="number" min="5" max="3600" wire:model="stableSeconds" />
                                        </x-filament::input.wrapper>
                                        <small>{{ $t('setup.stable_help') }}</small>
                                    </label>
                                    <label class="mb-field">
                                        <span>{{ $t('setup.timeout') }}</span>
                                        <x-filament::input.wrapper suffix="s">
                                            <x-filament::input type="number" min="30" max="7200" wire:model="startTimeout" />
                                        </x-filament::input.wrapper>
                                        <small>{{ $t('setup.timeout_help') }}</small>
                                    </label>
                                </div>
                                <label class="mb-field">
                                    <span>{{ $t('setup.repeats') }}</span>
                                    <x-filament::input.wrapper>
                                        <x-filament::input.select wire:model="repeats">
                                            @foreach ([1, 2, 3] as $n)
                                                <option value="{{ $n }}">{{ trans_choice('mod-bisect::strings.setup.repeats_option', $n, ['n' => $n]) }}</option>
                                            @endforeach
                                        </x-filament::input.select>
                                    </x-filament::input.wrapper>
                                    <small>{{ $t('setup.repeats_help') }}</small>
                                </label>
                                <label class="mb-check">
                                    <x-filament::input.checkbox wire:model="aliveOk" />
                                    <span>{{ $t('setup.alive_ok') }}<small>{{ $t('setup.alive_ok_help') }}</small></span>
                                </label>
                            </div>
                        </div>
                    @endif

                    <div class="mb-grid">
                        <label class="mb-check">
                            <x-filament::input.checkbox wire:model="dependencies" />
                            <span>{{ $t('setup.dependencies') }}<small>{{ $t('setup.dependencies_help') }}</small></span>
                        </label>
                        @if ($this->canBackup())
                            <label class="mb-check">
                                <x-filament::input.checkbox wire:model="backup" />
                                <span>{{ $t('setup.backup') }}<small>{{ $t('setup.backup_help') }}</small></span>
                            </label>
                        @endif
                    </div>

                    <div class="mb-row">
                        <x-filament::button icon="tabler-search" wire:click="scan" wire:loading.attr="disabled">{{ $t('setup.scan') }}</x-filament::button>
                        @if ($run && $this->showSetup)
                            <x-filament::button color="gray" wire:click="$set('showSetup', false)">{{ $t('common.back') }}</x-filament::button>
                        @endif
                    </div>
                </div>
            @endif

        {{-- ================================================================ scanning --}}
        @elseif ($run->status === 'scanning')
            @php $inspected = collect($run->units)->where('inspected', true)->count(); @endphp
            <div class="mb-card">
                <div class="mb-row"><x-filament::loading-indicator class="h-5 w-5" /><h2>{{ $t('scan.title') }}</h2></div>
                <p class="mb-muted">{{ $run->units === [] ? $t('scan.listing', ['folder' => $run->settings['folder']]) : $t('scan.reading', ['done' => $inspected, 'total' => count($run->units)]) }}</p>
                <div class="mb-progress"><div style="width: {{ $run->units === [] ? 5 : round(100 * $inspected / max(1, count($run->units))) }}%"></div></div>
                @if ($canManage)
                    <div><x-filament::button color="gray" size="sm" wire:click="abort">{{ $t('common.cancel') }}</x-filament::button></div>
                @endif
            </div>

        {{-- ================================================================ ready --}}
        @elseif ($run->status === 'ready')
            @php
                $units = $run->units;
                $suspects = count($units) - count(array_intersect($this->pinned, array_column($units, 'key')));
                $tests = $this->estimate($suspects);
                $links = collect($units)->sum(fn ($unit) => count($unit['needs']));
            @endphp
            <div class="mb-card">
                <div class="mb-between">
                    <div>
                        <h2>{{ $t('ready.title', ['count' => count($units)]) }}</h2>
                        <p class="mb-muted">{{ $t('ready.summary', ['folder' => $run->settings['folder'], 'links' => $links]) }}</p>
                    </div>
                    @if ($canManage)
                        <div class="mb-row">
                            <x-filament::button color="gray" wire:click="abort">{{ $t('common.cancel') }}</x-filament::button>
                            <x-filament::button icon="tabler-player-play" wire:click="start" wire:confirm="{{ $t('ready.confirm', ['tests' => $tests]) }}">{{ $t('ready.start') }}</x-filament::button>
                        </div>
                    @endif
                </div>

                <div class="mb-stats">
                    <div class="mb-stat"><span>{{ $t('ready.stats.mods') }}</span><div class="mb-big">{{ count($units) }}</div></div>
                    <div class="mb-stat"><span>{{ $t('ready.stats.pinned') }}</span><div class="mb-big">{{ count($units) - $suspects }}</div></div>
                    <div class="mb-stat"><span>{{ $t('ready.stats.tests') }}</span><div class="mb-big">≈ {{ $tests }}</div></div>
                    <div class="mb-stat"><span>{{ $t('ready.stats.mode') }}</span><div class="mb-big" style="font-size:1rem;padding-top:.35rem">{{ $t('setup.modes.' . ($run->settings['mode'] ?? 'auto')) }}</div></div>
                </div>

                <div class="mb-card mb-warn" style="padding:.75rem .875rem">
                    <p class="mb-muted">{{ ($run->settings['mode'] ?? 'auto') === 'manual' ? $t('ready.warning_manual', ['tests' => $tests]) : $t('ready.warning', ['tests' => $tests]) }}</p>
                </div>

                <div class="mb-between">
                    <p class="mb-muted">{{ $t('ready.pin_help') }}</p>
                    <x-filament::input.wrapper prefix-icon="tabler-search" style="min-width:16rem">
                        <x-filament::input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ $t('ready.search') }}" />
                    </x-filament::input.wrapper>
                </div>

                <div class="mb-scroll">
                    <table class="mb-table">
                        <thead><tr><th style="width:5.5rem">{{ $t('ready.always_on') }}</th><th>{{ $t('ready.mod') }}</th><th>{{ $t('ready.version') }}</th><th>{{ $t('ready.needs') }}</th></tr></thead>
                        <tbody>
                            @foreach ($this->visibleUnits($run) as $unit)
                                <tr wire:key="unit-{{ md5($unit['key']) }}">
                                    <td><x-filament::input.checkbox wire:model.live="pinned" value="{{ $unit['key'] }}" :disabled="!$canManage" aria-label="{{ $t('ready.always_on') }}: {{ $unit['name'] ?? $unit['key'] }}" /></td>
                                    <td>
                                        <div>{{ $unit['name'] ?? $unit['key'] }} @if ($unit['loader'])<span class="mb-pill">{{ $unit['loader'] }}</span>@endif @if ($unit['directory'])<span class="mb-pill">{{ $t('ready.folder') }}</span>@endif</div>
                                        @if ($unit['name'])<div class="mb-file">{{ $unit['key'] }}</div>@endif
                                    </td>
                                    <td class="mb-file">{{ $unit['version'] ?? '—' }}</td>
                                    <td>@forelse ($unit['needs'] as $need)<span class="mb-pill">{{ $run->label($need) }}</span>@empty<span class="mb-muted">—</span>@endforelse</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        {{-- ================================================================ running, waiting, restoring --}}
        @elseif (in_array($run->status, ['running', 'waiting', 'restoring'], true))
            @php
                $p = $this->progress($run);
                $current = $run->current ?? [];
                $on = count($current['enabled'] ?? []);
                $total = count($run->units);
                $state = $current['state'] ?? null;
                $phase = $run->status === 'restoring' ? 'restoring' : $run->phase;
                $watchFor = isset($current['ready_at']) ? now()->timestamp - $current['ready_at'] : null;
            @endphp

            @if ($run->status === 'waiting')
                <div class="mb-card mb-warn">
                    <h2>{{ $t('ask.title', ['number' => $current['number'] ?? $p['done'] + 1]) }}</h2>
                    <p>{{ $t('ask.text', ['on' => $on, 'total' => $total]) }}</p>
                    @if ($canManage)
                        <div class="mb-row">
                            <x-filament::button color="danger" icon="tabler-bug" wire:click="answer(true)">{{ $t('ask.problem') }}</x-filament::button>
                            <x-filament::button color="success" icon="tabler-circle-check" wire:click="answer(false)">{{ $t('ask.fine') }}</x-filament::button>
                        </div>
                    @endif
                    <details class="mb-details">
                        <summary>{{ $t('ask.list', ['on' => $on]) }}</summary>
                        <p class="mb-muted" style="margin-top:.5rem">{{ implode(' · ', array_map($run->label(...), $current['enabled'] ?? [])) ?: '—' }}</p>
                    </details>
                </div>
            @endif

            <div class="mb-card">
                <div class="mb-between">
                    <div class="mb-row">
                        @if ($run->status !== 'waiting')<x-filament::loading-indicator class="h-5 w-5" />@endif
                        <h2>{{ $run->status === 'restoring' ? $t('run.restoring_title') : $t('run.title') }}</h2>
                    </div>
                    @if ($canManage && $run->status !== 'restoring')
                        <x-filament::button color="danger" size="sm" icon="tabler-player-stop" wire:click="abort" wire:confirm="{{ $t('run.abort_confirm') }}">{{ $t('run.abort') }}</x-filament::button>
                    @endif
                </div>

                <div class="mb-progress"><div style="width: {{ max(4, $p['percent']) }}%"></div></div>

                <div class="mb-stats">
                    <div class="mb-stat"><span>{{ $t('run.stats.tests') }}</span><div class="mb-big">{{ $p['done'] }}</div></div>
                    <div class="mb-stat"><span>{{ $t('run.stats.left') }}</span><div class="mb-big">≈ {{ $p['left'] }}</div></div>
                    <div class="mb-stat"><span>{{ $t('run.stats.suspects') }}</span><div class="mb-big">{{ $p['candidates'] }}</div></div>
                    <div class="mb-stat"><span>{{ $t('run.stats.on') }}</span><div class="mb-big">{{ $on }} <span style="display:inline;font-size:.875rem">/ {{ $total }}</span></div></div>
                </div>

                <p class="mb-muted">
                    @if ($phase === 'watching' && $watchFor !== null)
                        <span class="mb-ok"><span class="mb-dot mb-pulse"></span></span>{{ $t('run.phases.stable', ['seconds' => $watchFor, 'target' => $run->settings['stable_seconds']]) }}
                    @else
                        <span class="mb-dot mb-pulse" style="color:var(--primary-500)"></span>{{ $t('run.phases.' . $phase, ['number' => $current['number'] ?? '', 'state' => $state ? $t('states.' . $state) : '…', 'attempt' => $current['attempt'] ?? 1]) }}
                    @endif
                    @if (($current['errors'] ?? 0) > 0)
                        <br><span class="mb-bad">{{ $t('run.retrying', ['message' => $current['last_error'] ?? '']) }}</span>
                    @endif
                </p>
            </div>

            @include('mod-bisect::partials.tests', ['run' => $run, 't' => $t])

        {{-- ================================================================ finished --}}
        @else
            @if ($run->status === 'finished' && $run->outcome === 'found')
                @php $excerpt = $this->excerpt($run); @endphp
                @php $units = $run->unitsByKey(); @endphp
                <div class="mb-card mb-danger">
                    <div class="mb-between">
                        <div>
                            <h2>{{ trans_choice('mod-bisect::strings.result.found_title', count($run->culprits ?? []), ['count' => count($run->culprits ?? [])]) }}</h2>
                            <p class="mb-muted">{{ $t('result.found_text', ['tests' => count($run->tests), 'minutes' => max(1, (int) round(($run->finished_at?->diffInSeconds($run->started_at, true) ?? 0) / 60))]) }}</p>
                        </div>
                        <div class="mb-row">
                            @if ($canManage && $this->canDisable() && !($run->current['culprits_disabled'] ?? false))
                                <x-filament::button color="danger" icon="tabler-plug-off" wire:click="disableCulprits" wire:confirm="{{ $t('result.disable_confirm', ['folder' => $run->settings['folder'] . '-disabled']) }}">{{ trans_choice('mod-bisect::strings.result.disable', count($run->culprits ?? [])) }}</x-filament::button>
                            @endif
                            @if ($canManage)
                                <x-filament::button color="gray" icon="tabler-refresh" wire:click="newHunt">{{ $t('result.new') }}</x-filament::button>
                            @endif
                        </div>
                    </div>

                    @if (count($run->culprits ?? []) > 1)
                        <p class="mb-muted"><b>{{ $t('result.together') }}</b></p>
                    @endif

                    @foreach ($run->culprits ?? [] as $key)
                        @php $unit = $units[$key] ?? ['key' => $key, 'name' => null, 'version' => null, 'needs' => [], 'loader' => null]; @endphp
                        <div class="mb-culprit">
                            <div class="mb-icon"><x-filament::icon icon="tabler-bug" class="h-5 w-5" /></div>
                            <div style="min-width:0">
                                <div style="font-weight:600">{{ $unit['name'] ?? $key }} @if ($unit['version'])<span class="mb-pill">{{ $unit['version'] }}</span>@endif @if ($unit['loader'])<span class="mb-pill">{{ $unit['loader'] }}</span>@endif</div>
                                <div class="mb-file">{{ $run->settings['folder'] }}/{{ $key }}</div>
                                @if ($unit['needs'] !== [])
                                    <div class="mb-muted">{{ $t('result.needs') }} {{ implode(', ', array_map($run->label(...), $unit['needs'])) }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if ($run->current['culprits_disabled'] ?? false)
                        <p class="mb-ok" style="font-size:.8125rem">✓ {{ $t('result.disabled_body', ['folder' => $run->settings['folder'] . '-disabled']) }}</p>
                    @endif

                    @if ($excerpt !== [])
                        <div>
                            <h3 style="margin-bottom:.4rem">{{ $t('result.console', ['number' => $excerpt['number']]) }}</h3>
                            <div class="mb-console">
                                @foreach ($excerpt['excerpt'] ?: [$excerpt['line']] as $line)
                                    <div>@if ($excerpt['line'] && $line === $excerpt['line'])<mark>{{ $line }}</mark>@else{{ $line === '' ? ' ' : $line }}@endif</div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <p class="mb-muted">{{ $t('result.restored') }}</p>
                </div>
            @elseif ($run->status === 'finished')
                <div class="mb-card mb-warn">
                    <h2>{{ $t('outcome.' . $run->outcome . '.title') }}</h2>
                    <p class="mb-muted">{{ $t('outcome.' . $run->outcome . '.text') }}</p>
                    @if ($canManage)<div><x-filament::button color="gray" icon="tabler-refresh" wire:click="newHunt">{{ $t('result.new') }}</x-filament::button></div>@endif
                </div>
            @elseif ($run->status === 'failed')
                <div class="mb-card mb-danger">
                    <h2>{{ $t('failed.title') }}</h2>
                    <p class="mb-muted">{{ $t('errors.' . ($run->error ?? 'daemon')) }}</p>
                    @if ($canManage)<div><x-filament::button color="gray" icon="tabler-refresh" wire:click="newHunt">{{ $t('result.new') }}</x-filament::button></div>@endif
                </div>
            @else
                <div class="mb-card">
                    <h2>{{ $t('aborted.title') }}</h2>
                    <p class="mb-muted">{{ $t('aborted.text') }}</p>
                    @if ($canManage)<div><x-filament::button color="gray" icon="tabler-refresh" wire:click="newHunt">{{ $t('result.new') }}</x-filament::button></div>@endif
                </div>
            @endif

            @if ($run->tests !== [])
                @include('mod-bisect::partials.tests', ['run' => $run, 't' => $t])
            @endif
        @endif

        {{-- ================================================================ history --}}
        @php $history = $this->history()->reject(fn ($old) => $old->id === $run?->id); @endphp
        @if ($history->isNotEmpty())
            <details class="mb-card mb-details">
                <summary>{{ $t('history.title', ['count' => $history->count()]) }}</summary>
                <table class="mb-table" style="margin-top:.5rem">
                    <thead><tr><th>{{ $t('history.date') }}</th><th>{{ $t('history.result') }}</th><th>{{ $t('history.tests') }}</th><th>{{ $t('history.by') }}</th></tr></thead>
                    <tbody>
                        @foreach ($history as $old)
                            <tr>
                                <td>{{ $old->started_at?->diffForHumans() }}</td>
                                <td>
                                    @if ($old->outcome === 'found')
                                        <span class="mb-bad">{{ implode(', ', array_map($old->label(...), $old->culprits ?? [])) }}</span>
                                    @elseif ($old->status === 'finished')
                                        {{ $t('outcome.' . $old->outcome . '.title') }}
                                    @else
                                        <span class="mb-muted">{{ $t('history.status.' . $old->status) }}</span>
                                    @endif
                                </td>
                                <td>{{ count($old->tests) }}</td>
                                <td>{{ $old->user?->username }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @endif
    </div>
</x-filament-panels::page>
