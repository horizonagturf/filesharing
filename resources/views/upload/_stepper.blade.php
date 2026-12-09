<ol class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3" aria-label="@lang('app.step')">
    <template x-for="(s, i) in steps" :key="i">
        <li class="flex items-start gap-3" :aria-current="(i + 1) === step ? 'step' : null">
            <div
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold transition"
                :class="{
                    'bg-primary text-white': (i + 1) < step,
                    'bg-white text-primary ring-2 ring-primary': (i + 1) === step,
                    'bg-gray-200 text-gray-500': (i + 1) > step,
                }"
            >
                <template x-if="(i + 1) < step">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </template>
                <template x-if="(i + 1) >= step">
                    <span x-text="i + 1"></span>
                </template>
            </div>
            <div class="min-w-0 pt-0.5">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                    <span x-text="@js(__('app.step')) + ' ' + (i + 1)"></span>
                    <span class="sr-only" x-show="(i + 1) < step" x-text="'(' + @js(__('app.step-completed')) + ')'"></span>
                    <span class="sr-only" x-show="(i + 1) === step" x-text="'(' + @js(__('app.step-current')) + ')'"></span>
                </p>
                <p class="text-sm font-semibold" :class="(i + 1) > step ? 'text-gray-400' : 'text-gray-900'" x-text="s.title"></p>
            </div>
        </li>
    </template>
</ol>
