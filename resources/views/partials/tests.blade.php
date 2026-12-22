<div class="mb-card">
    <h3>{{ $t('tests.title') }}</h3>
    @if ($run->tests === [])
        <p class="mb-muted">{{ $t('tests.empty') }}</p>
    @else
        <table class="mb-table">
            <thead><tr><th style="width:3rem">#</th><th>{{ $t('tests.mods') }}</th><th>{{ $t('tests.result') }}</th><th style="width:6rem">{{ $t('tests.duration') }}</th></tr></thead>
            <tbody>
                @foreach (array_reverse($run->tests) as $test)
                    <tr>
                        <td>{{ $test['number'] }}</td>
                        <td>
                            {{ $t('tests.on', ['on' => count($test['enabled']), 'total' => count($run->units)]) }}
                            @if (count($test['enabled']) <= 4)
                                <div class="mb-file">{{ implode(', ', array_map($run->label(...), $test['enabled'])) ?: $t('tests.none') }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($test['problem'])
                                <span class="mb-bad">✗ {{ $t('tests.reasons.' . ($test['reason'] === 'user' ? ($test['problem'] ? 'user_problem' : 'user_ok') : $test['reason'])) }}</span>
                                @if ($test['line'])<div class="mb-file">{{ \Illuminate\Support\Str::limit($test['line'], 160) }}</div>@endif
                            @else
                                <span class="mb-ok">✓ {{ $t('tests.reasons.' . ($test['reason'] === 'user' ? ($test['problem'] ? 'user_problem' : 'user_ok') : $test['reason'])) }}</span>
                            @endif
                        </td>
                        <td class="mb-muted">{{ $test['seconds'] !== null ? gmdate($test['seconds'] >= 3600 ? 'G:i:s' : 'i:s', $test['seconds']) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
