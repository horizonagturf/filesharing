@extends('layout')

@section('page_title', __('app.authentication'))

@php($ssoEnabled = config('sso.enabled'))

@push('scripts')
<script>
    window.__fieldRequired = @js(__('app.field-required'));
</script>
@endpush

@section('content')
    <div @if (! $ssoEnabled) x-data="login" @endif>
        <x-ui.page-header :title="__('app.authentication')" />

        @if (session('status'))
            <x-ui.alert variant="info" class="mb-4">{{ session('status') }}</x-ui.alert>
        @endif

        @if (session('sso_error'))
            <x-ui.alert variant="danger" class="mb-4">{{ session('sso_error') }}</x-ui.alert>
        @endif

        @if ($ssoEnabled)
            <p class="mb-6 text-gray-600">@lang('sso.sso-login-intro')</p>
            @include('partials.microsoft-sign-in-button')
        @else
            <template x-if="error">
                <x-ui.alert variant="danger" class="mb-4" x-text="error"></x-ui.alert>
            </template>

            <form class="max-w-md space-y-4" novalidate x-on:submit.prevent="loginUser()">
                <x-ui.input
                    id="user-login"
                    type="text"
                    name="login"
                    maxlength="40"
                    autocomplete="username"
                    :label="__('app.login')"
                    required
                    x-model="user.login"
                />

                <x-ui.input
                    id="user-password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    :label="__('app.password')"
                    required
                    x-model="user.password"
                />

                <div class="flex justify-end pt-2">
                    <x-ui.button type="submit" variant="primary" icon="chevron-right" busy="loading">
                        @lang('app.do-login')
                    </x-ui.button>
                </div>
            </form>
        @endif
    </div>
@endsection
