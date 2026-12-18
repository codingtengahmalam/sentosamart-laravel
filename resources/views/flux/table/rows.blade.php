{{-- Flux table rows, published and restyled to Nabita (ADR 0001): the last row has no bottom border. --}}
<tbody {{ $attributes->class('[&>tr:last-child>*]:border-b-0') }} data-flux-rows>
    {{ $slot }}
</tbody>
