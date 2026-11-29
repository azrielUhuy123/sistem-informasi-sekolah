@props([
    'fluid' => true,
])

<div {{ $attributes->class([
    $fluid ? 'container-fluid' : 'container',
    'dt-page',
]) }}>
    {{ $slot }}
</div>
