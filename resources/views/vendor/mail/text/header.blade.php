@props([
    'url',
    'badge' => null,
])
Sentosa Mart{{ filled($badge) ? ' · '.$badge : '' }}
