@aware([
    'value' => null,
])

@props([
    'name',
])

<button
    type="button"
    role="tab"
    aria-selected="{{ $value === $name ? 'true' : 'false' }}"
    x-bind:aria-selected="selected === @js($name) ? 'true' : 'false'"
    x-bind:tabindex="selected === @js($name) || selected === null ? 0 : -1"
    x-on:click="selected = @js($name)"
    x-on:keydown.right.prevent="$el.nextElementSibling?.focus()"
    x-on:keydown.left.prevent="$el.previousElementSibling?.focus()"
    {{ $attributes->class('-mb-px cursor-pointer border-b-2 border-transparent px-3 py-2 text-heading-sm whitespace-nowrap text-content-secondary transition-colors hover:text-content-primary focus-ring aria-selected:border-content-brand aria-selected:text-content-brand') }}
>{{ $slot }}</button>
