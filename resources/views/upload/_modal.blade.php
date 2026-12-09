<template x-if="modal.show">
    <div
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        :role="modal.type === 'error' ? 'alertdialog' : 'dialog'"
        aria-modal="true"
        aria-labelledby="upload-modal-title"
        aria-describedby="upload-modal-text"
        x-on:keydown.escape.window="closeModal()"
    >
        <div class="fixed inset-0 bg-gray-500/75" x-on:click="closeModal()"></div>
        <div class="relative w-full max-w-md rounded-xl bg-white p-6 shadow-xl ring-1 ring-gray-950/5">
            <div
                class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full"
                :class="{
                    'bg-amber-100': modal.type === 'confirm',
                    'bg-red-100': modal.type === 'error',
                    'bg-green-100': modal.type === 'info',
                }"
            >
                <template x-if="modal.type === 'confirm'">
                    <x-ui.icon name="exclamation-triangle" class="h-6 w-6 text-amber-600" />
                </template>
                <template x-if="modal.type === 'error'">
                    <x-ui.icon name="x-circle" class="h-6 w-6 text-red-600" />
                </template>
                <template x-if="modal.type === 'info'">
                    <x-ui.icon name="check-circle" class="h-6 w-6 text-green-600" />
                </template>
            </div>

            <h3 id="upload-modal-title" class="text-center text-base font-semibold text-gray-900">
                <span x-show="modal.type === 'confirm'">@lang('app.confirmation')</span>
                <span x-show="modal.type === 'error'" x-cloak>@lang('app.error')</span>
                <span x-show="modal.type === 'info'" x-cloak>@lang('app.information')</span>
            </h3>
            <p id="upload-modal-text" class="mt-2 text-center text-sm text-gray-600" x-text="modal.text"></p>

            <div class="mt-6 flex justify-center gap-3">
                <template x-if="modal.type === 'confirm'">
                    <div class="flex justify-center gap-3">
                        <x-ui.button variant="secondary" size="sm" x-on:click="closeModal()">@lang('app.cancel')</x-ui.button>
                        <x-ui.button variant="primary" size="sm" x-on:click="confirmModal()">@lang('app.confirm')</x-ui.button>
                    </div>
                </template>
                <template x-if="modal.type !== 'confirm'">
                    <x-ui.button variant="primary" size="sm" x-on:click="closeModal()" x-init="$nextTick(() => $el.focus())">@lang('app.ok')</x-ui.button>
                </template>
            </div>
        </div>
    </div>
</template>
