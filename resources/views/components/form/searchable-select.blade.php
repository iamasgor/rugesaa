@props(['id', 'options' => [], 'placeholder' => 'Select', 'searchPlaceholder' => 'Type to search...', 'emptyText' => 'No match'])

{{--
    A dropdown that looks like a select list, with a search box at the top of the opened list.
    Bind it with wire:model like a select. $options: array<string, string> of value => label;
    the placeholder is the first choice and clears the value.
--}}
@php
    $choices = collect($options)->map(fn ($label, $value): array => ['value' => (string) $value, 'label' => (string) $label])->values();
@endphp

<div
    x-data="{
        value: '',
        open: false,
        query: '',
        active: '',
        choices: @js($choices),
        get visible() {
            const query = this.query.trim().toLowerCase();

            return query === ''
                ? [{ value: '', label: '' }, ...this.choices]
                : this.choices.filter((choice) => choice.label.toLowerCase().includes(query));
        },
        isVisible(value) {
            return this.visible.some((choice) => choice.value === value);
        },
        get selectedLabel() {
            return this.choices.find((choice) => choice.value === String(this.value ?? ''))?.label ?? null;
        },
        show() {
            this.open = true;
            this.query = '';
            this.active = String(this.value ?? '');
            this.$nextTick(() => {
                this.$refs.search.focus();
                this.$refs.list.querySelector('[aria-selected=true]')?.scrollIntoView({ block: 'nearest' });
            });
        },
        close(returnFocus = true) {
            if (! this.open) return;
            this.open = false;
            if (returnFocus) this.$refs.trigger.focus();
        },
        choose(value) {
            this.value = value;
            this.close();
        },
        move(step) {
            const values = this.visible.map((choice) => choice.value);
            if (values.length === 0) return;
            const index = values.indexOf(this.active);
            this.active = values[(index + step + values.length) % values.length];
            this.$nextTick(() => this.$refs.list.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' }));
        },
        chooseActive() {
            const values = this.visible.map((choice) => choice.value);
            if (values.length === 0) return;
            this.choose(values.includes(this.active) ? this.active : values[0]);
        },
    }"
    x-modelable="value"
    {{ $attributes->whereStartsWith('wire:model') }}
    x-on:click.outside="close(false)"
    x-on:keydown.escape.prevent.stop="close()"
    x-effect="if (! open) return; if (! isVisible(active)) active = visible[0]?.value ?? ''"
    class="relative"
>
    <button
        type="button"
        id="{{ $id }}"
        x-ref="trigger"
        x-on:click="open ? close() : show()"
        x-on:keydown.arrow-down.prevent="show()"
        aria-haspopup="listbox"
        x-bind:aria-expanded="open"
        aria-controls="{{ $id }}-list"
        aria-describedby="{{ $id }}-value"
        {{ $attributes->whereDoesntStartWith('wire:model')->class(['flex w-full cursor-pointer items-center justify-between gap-2 text-left']) }}
    >
        <span id="{{ $id }}-value" x-text="selectedLabel ?? @js($placeholder)">{{ $placeholder }}</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0 text-muted transition-transform motion-reduce:transition-none" x-bind:class="open && 'rotate-180'"><path d="M6 9l6 6 6-6"></path></svg>
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.100ms class="absolute inset-x-0 top-full z-30 mt-1 overflow-hidden rounded-lg border border-line bg-white shadow-lg">
        <div class="relative border-b border-line p-2">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-5 -translate-y-1/2 text-muted"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>
            <input
                type="text"
                x-ref="search"
                x-model="query"
                x-on:keydown.arrow-down.prevent="move(1)"
                x-on:keydown.arrow-up.prevent="move(-1)"
                x-on:keydown.enter.prevent="chooseActive()"
                x-on:keydown.tab="close(false)"
                inputmode="numeric"
                autocomplete="off"
                placeholder="{{ $searchPlaceholder }}"
                aria-label="{{ $searchPlaceholder }}"
                aria-controls="{{ $id }}-list"
                x-bind:aria-activedescendant="'{{ $id }}-option-' + (active === '' ? 'none' : active)"
                class="min-h-10 w-full rounded-md border border-line bg-paper px-3 pl-9 text-base focus:outline-2 focus:outline-offset-1 focus:outline-forest"
            >
        </div>

        <ul x-ref="list" id="{{ $id }}-list" role="listbox" aria-labelledby="{{ $id }}" class="max-h-64 overflow-y-auto py-1">
            <li
                id="{{ $id }}-option-none"
                role="option"
                x-show="isVisible('')"
                x-on:click="choose('')"
                x-on:mousemove="active = ''"
                x-bind:aria-selected="String(value ?? '') === ''"
                x-bind:data-active="active === ''"
                class="cursor-pointer px-4 py-2 text-base text-muted data-[active=true]:bg-paper-dim"
            >{{ $placeholder }}</li>
            @foreach ($choices as $choice)
                <li
                    wire:key="{{ $id }}-option-{{ $choice['value'] }}"
                    id="{{ $id }}-option-{{ $choice['value'] }}"
                    role="option"
                    x-show="isVisible(@js($choice['value']))"
                    x-on:click="choose(@js($choice['value']))"
                    x-on:mousemove="active = @js($choice['value'])"
                    x-bind:aria-selected="String(value ?? '') === @js($choice['value'])"
                    x-bind:data-active="active === @js($choice['value'])"
                    class="flex cursor-pointer items-center justify-between gap-2 px-4 py-2 text-base aria-selected:font-bold aria-selected:text-forest data-[active=true]:bg-paper-dim"
                >
                    {{ $choice['label'] }}
                    <svg x-show="String(value ?? '') === @js($choice['value'])" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"></path></svg>
                </li>
            @endforeach
            <li x-show="visible.length === 0" class="px-4 py-3 text-base text-muted" role="presentation">{{ $emptyText }}</li>
        </ul>
    </div>
</div>
