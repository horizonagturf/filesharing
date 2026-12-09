@props([
    // Alpine expression that is truthy while the dialog is open.
    'show' => 'false',
    // Alpine expression that closes the dialog (Escape key and backdrop click).
    'onClose' => 'false',
    'title' => null,
    // Alpine expression for a dynamic title; used instead of $title when set.
    'titleExpr' => null,
    // Alpine expression for a dynamic ARIA role (e.g. 'alertdialog' for errors).
    'roleExpr' => null,
])

@php
    $modalId = 'modal-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6));
@endphp

<template x-if="{{ $show }}">
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        @if ($roleExpr) :role="{{ $roleExpr }}" @else role="dialog" @endif
        aria-modal="true"
        aria-labelledby="{{ $modalId }}-title"
        aria-describedby="{{ $modalId }}-body"
        x-dialog="{{ $onClose }}"
    >
        <div class="fixed inset-0 bg-gray-500/75" x-on:click="{{ $onClose }}"></div>

        <div class="relative w-full max-w-md rounded-xl bg-white p-6 shadow-xl ring-1 ring-gray-950/5">
            @isset($icon)
                {{ $icon }}
            @endisset

            <h3
                id="{{ $modalId }}-title"
                class="text-center text-base font-semibold text-gray-900"
                @if ($titleExpr) x-text="{{ $titleExpr }}" @endif
            >{{ $titleExpr ? '' : $title }}</h3>

            <div id="{{ $modalId }}-body" class="mt-2 text-center text-sm text-gray-600">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="mt-6 flex justify-center gap-3">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</template>
