@blaze

@props([
    'scope' => 'col',
    'numeric' => false,
])

<th scope="{{ $scope }}" {{ $attributes->class([
    'border-b border-stroke-primary px-4',
    'bg-surface-secondary py-2.25 text-left text-caption font-semibold text-content-secondary' => $scope === 'col',
    'py-3 text-left align-top font-semibold text-content-primary' => $scope === 'row',
    'text-right tabular-nums whitespace-nowrap' => $numeric,
]) }}>{{ $slot }}</th>
