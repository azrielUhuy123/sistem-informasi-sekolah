@props([
    'columns' => [],
])

@foreach ($columns as $key => $config)
    @php
        $columnKey = is_string($key) ? $key : ($config['key'] ?? '');
        $label = is_array($config) ? ($config['label'] ?? $columnKey) : $config;
        $visible = is_array($config) ? ($config['visible'] ?? true) : true;
        $locked = is_array($config) ? ($config['locked'] ?? false) : false;
    @endphp
    @if ($columnKey !== '')
        <label class="dt-column-menu__option">
            <input
                type="checkbox"
                data-dt-column="{{ $columnKey }}"
                @checked($visible)
                @disabled($locked)
            >
            <span>{{ $label }}</span>
        </label>
    @endif
@endforeach
