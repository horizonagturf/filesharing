<div x-cloak x-show="step == 2">
    <div x-cloak x-show="bundle.status === 'denied'" class="mb-5">
        <x-ui.alert variant="danger">
            <p class="font-medium">@lang('approval.denied-message')</p>
            <p x-show="bundle.denial_reason" class="mt-1 text-sm">
                @lang('approval.denied-reason'): <span x-text="bundle.denial_reason"></span>
            </p>
            <p class="mt-1 text-sm">@lang('approval.resubmit-hint')</p>
        </x-ui.alert>
    </div>

    <x-ui.page-header :title="__('app.upload-files-title')">
        <x-slot:actions>
            <div class="flex items-center gap-2 text-xs">
                <span class="text-gray-500" x-show="countFilesOnServer() > 0" x-cloak :title="@js(__('app.fullsize'))" x-text="humanSize(totalUploadedSize())"></span>
                <x-ui.badge variant="primary" x-text="countFilesOnServer()"></x-ui.badge>
                <span class="text-gray-400">/</span>
                <x-ui.badge variant="gray" x-text="maxFiles"></x-ui.badge>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="min-w-0 lg:col-span-1">
            <form class="dropzone relative min-h-[160px] rounded-lg" id="upload-frm" enctype="multipart/form-data">
                <div class="absolute bottom-2 right-2 text-[.65rem] italic text-gray-500">
                    @lang('app.maximum-filesize') {{ Upload::fileMaxSize(true) }}
                </div>
            </form>
        </div>

        <div class="min-w-0 lg:col-span-2">
            <p class="text-sm text-gray-400" x-show="Object.keys(bundle.files).length == 0">@lang('app.no-file')</p>

            <ul class="max-h-80 divide-y divide-gray-100 overflow-y-auto rounded-lg ring-1 ring-gray-950/5" x-show="Object.keys(bundle.files).length > 0">
                <template x-for="(f, k) in bundle.files" :key="k">
                    <li class="relative flex items-center px-3 py-2 text-sm hover:bg-gray-50">
                        <div class="absolute inset-y-0 left-0 bg-primary/20 transition-all" :style="'width: ' + (f.progress || 0) + '%;'"></div>

                        <div class="relative flex w-full items-center gap-2">
                            <template x-if="f.preview_url || thumbnailSrc(f)">
                                <img
                                    :src="f.preview_url || thumbnailSrc(f)"
                                    :alt="f.original"
                                    class="h-10 w-10 shrink-0 rounded object-cover ring-1 ring-gray-200"
                                />
                            </template>
                            <span class="w-5 shrink-0" x-show="! f.preview_url && ! thumbnailSrc(f)">
                                <template x-if="f.status === true">
                                    <x-ui.icon name="check-circle" class="h-4 w-4 text-green-600" />
                                </template>
                                <template x-if="f.status === false">
                                    <x-ui.icon name="x-circle" class="h-4 w-4 text-red-600" />
                                </template>
                                <template x-if="f.status === 'uploading'">
                                    <x-ui.icon name="clock" class="h-4 w-4 text-amber-600" />
                                </template>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-gray-900" x-text="f.original"></span>
                                <span class="block text-xs text-red-600" x-show="f.status === false && f.message" x-cloak x-text="f.message" role="status"></span>
                            </span>
                            <span class="shrink-0 text-xs text-gray-500" x-text="humanSize(f.filesize)"></span>
                            <button
                                type="button"
                                class="shrink-0 rounded p-2.5 text-gray-400 sm:p-1.5 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                                :aria-label="deleteLabel(f)"
                                :title="deleteLabel(f)"
                                x-show="f.status !== 'uploading'"
                                x-on:click="deleteFile(f)"
                            >
                                <x-ui.icon name="trash" class="h-4 w-4" />
                            </button>
                        </div>
                    </li>
                </template>
            </ul>
        </div>
    </div>

    <div class="mt-8 flex items-start justify-between gap-4">
        <x-ui.button variant="secondary" icon="chevron-left" icon-position="left" disabled-when="busy" x-on:click="back()">
            @lang('app.back')
        </x-ui.button>
        <div class="flex flex-col items-end gap-1">
            <x-ui.button
                variant="primary"
                icon="chevron-right"
                busy="busy"
                disabled-when="! canComplete()"
                aria-describedby="complete-upload-hint"
                x-on:click="completeStep()"
            >
                @lang('app.complete-upload')
            </x-ui.button>
            <p id="complete-upload-hint" class="text-right text-xs text-gray-500" aria-live="polite">
                <span x-show="hasUploadsInProgress()" x-cloak>@lang('app.wait-for-uploads')</span>
                <span x-show="! hasUploadsInProgress() && countFilesOnServer() === 0" x-cloak>@lang('app.add-files-first')</span>
            </p>
        </div>
    </div>
</div>
