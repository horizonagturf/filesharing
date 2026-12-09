<div x-cloak x-show="step == 1">
    <x-ui.page-header :title="__('app.upload-settings')" />

    <div class="space-y-4">
        <x-ui.input
            id="upload-title"
            type="text"
            name="title"
            maxlength="70"
            :label="__('app.upload-title')"
            required
            x-model="bundle.title"
        />

        <div>
            <x-ui.label for="upload-description">@lang('app.upload-description')</x-ui.label>
            <textarea
                id="upload-description"
                name="description"
                maxlength="300"
                class="mt-1"
            ></textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.select id="upload-expiry" name="expiry" :label="__('app.upload-expiry')" required x-model="bundle.expiry">
                @if (config('sharing.allow_forever', true))
                    <option value="forever">@lang('app.forever')</option>
                @endif
                @foreach (config('sharing.expiry_values') as $k => $e)
                    <option value="{{ Upload::getExpirySeconds($k) }}">@lang('app.'.$e)</option>
                @endforeach
            </x-ui.select>

            <x-ui.input
                id="upload-max-downloads"
                type="number"
                name="max_downloads"
                min="0"
                max="999"
                :label="__('app.max-downloads')"
                x-model="bundle.max_downloads"
            />
        </div>

        <div class="space-y-1" x-data="{ reveal: false }">
            <x-ui.label for="upload-password">@lang('app.bundle-password')</x-ui.label>
            <div class="flex gap-2">
                <input
                    id="upload-password"
                    name="password"
                    maxlength="100"
                    autocomplete="new-password"
                    class="fi-input min-w-0 flex-1"
                    placeholder="{{ __('app.leave-empty') }}"
                    :type="reveal ? 'text' : 'password'"
                    x-model="bundle.password"
                />
                <x-ui.button variant="secondary" x-on:click="reveal = ! reveal" x-bind:aria-pressed="reveal">
                    <span x-show="! reveal">@lang('app.show-password')</span>
                    <span x-show="reveal" x-cloak>@lang('app.hide-password')</span>
                </x-ui.button>
                <x-ui.button variant="secondary" x-on:click="generatePassword(); reveal = true">
                    @lang('app.generate-password')
                </x-ui.button>
            </div>
        </div>

        @include('upload._share-mode')
        @include('upload._otp-setting', ['canChooseOtp' => $canChooseOtp])
        @include('upload._recipients')
    </div>

    <div class="mt-8 flex justify-end">
        <x-ui.button variant="primary" icon="chevron-right" busy="busy" x-on:click="uploadStep()">
            @lang('app.start-uploading')
        </x-ui.button>
    </div>
</div>
