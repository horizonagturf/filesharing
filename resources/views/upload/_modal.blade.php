<x-ui.modal
    show="modal.show"
    on-close="closeModal()"
    :title-expr="'{ confirm: ' . json_encode(__('app.confirmation')) . ', error: ' . json_encode(__('app.error')) . ', info: ' . json_encode(__('app.information')) . ' }[modal.type]'"
    role-expr="modal.type === 'error' ? 'alertdialog' : 'dialog'"
>
    <x-slot:icon>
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
    </x-slot:icon>

    <span x-text="modal.text"></span>

    <x-slot:footer>
        <template x-if="modal.type === 'confirm'">
            <div class="flex justify-center gap-3">
                <x-ui.button variant="secondary" size="sm" x-on:click="closeModal()">@lang('app.cancel')</x-ui.button>
                <x-ui.button variant="primary" size="sm" x-on:click="confirmModal()">@lang('app.confirm')</x-ui.button>
            </div>
        </template>
        <template x-if="modal.type !== 'confirm'">
            <x-ui.button variant="primary" size="sm" x-on:click="closeModal()">@lang('app.ok')</x-ui.button>
        </template>
    </x-slot:footer>
</x-ui.modal>
