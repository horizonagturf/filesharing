{{-- Read-only link field with an explicit Copy button. $name matches copynotify.{key}; $field is the bundle property. --}}
@props(['name', 'field', 'inputId', 'label'])

<div>
    <x-ui.label :for="$inputId">{{ $label }}</x-ui.label>
    <div class="mt-1 flex overflow-hidden rounded-lg ring-1 ring-gray-300 focus-within:ring-2 focus-within:ring-primary">
        <input
            id="{{ $inputId }}"
            x-model="bundle.{{ $field }}"
            class="fi-input !rounded-none !shadow-none !ring-0 flex-1"
            type="text"
            readonly
            x-on:click="selectCopy($el)"
        />
        <button
            type="button"
            class="flex shrink-0 items-center gap-1.5 border-l border-gray-300 bg-gray-50 px-3 text-sm font-medium hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary"
            :class="copynotify.{{ $name }} === 'copied' ? 'text-green-700' : 'text-gray-700'"
            x-on:click="copyLink('{{ $name }}')"
        >
            <span x-show="copynotify.{{ $name }} === 'copied'" x-cloak><x-ui.icon name="check-circle" class="h-4 w-4" /></span>
            <span aria-live="polite">
                <span x-show="copynotify.{{ $name }} !== 'copied'">@lang('app.copy')</span>
                <span x-show="copynotify.{{ $name }} === 'copied'" x-cloak>@lang('app.copied')</span>
            </span>
        </button>
        <a class="flex items-center border-l border-gray-300 px-3 text-gray-500 hover:text-primary" title="@lang('app.open-in-a-new-tab')" :href="bundle.{{ $field }}" target="_blank" rel="noopener">
            <x-ui.icon name="arrow-top-right-on-square" class="h-4 w-4" />
            <span class="sr-only">@lang('app.open-in-a-new-tab')</span>
        </a>
    </div>
    <p class="mt-1 text-xs text-amber-700" x-show="copynotify.{{ $name }} === 'failed'" x-cloak role="status">@lang('app.copy-failed')</p>
</div>
