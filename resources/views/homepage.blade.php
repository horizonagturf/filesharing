@extends('layout')

@push('scripts')
<script>
    window.__bundles = @js($bundles);
    window.__pendingLabel = @js(__('app.pending'));
    window.__pendingApprovalLabel = @js(__('approval.status-pending_approval'));
    window.__deniedLabel = @js(__('approval.status-denied'));
    window.__activeLabel = @js(__('app.active'));
    window.__expiredLabel = @js(__('app.expired'));
    window.__foreverLabel = @js(__('app.forever'));
    window.__untitledLabel = @js(__('approval.untitled-bundle'));
    window.__showExpiredLabel = @js(__('app.show-expired'));
    window.__createdAtLabel = @js(__('app.created-at'));
</script>
@endpush

@section('content')
    <div x-data="bundle">
        <x-ui.page-header :title="__('app.existing-bundles')">
            <x-slot:actions>
                <x-ui.badge variant="primary" x-show="hasBundles()" x-text="bundles.length"></x-ui.badge>
                <x-ui.button
                    variant="primary"
                    icon="plus"
                    x-on:click="newBundle()"
                    busy="loading"
                >
                    @lang('app.create-new-upload')
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        @auth
            <template x-if="! hasBundles()">
                <x-ui.empty-state
                    icon="folder-open"
                    :title="__('app.no-existing-bundle')"
                    :description="__('app.or-create')"
                >
                    <x-ui.button variant="primary" icon="plus" x-on:click="newBundle()" busy="loading">
                        @lang('app.create-new-upload')
                    </x-ui.button>
                </x-ui.empty-state>
            </template>

            <template x-if="hasBundles()">
                <div class="space-y-6">
                    <div x-show="bundles.length > 5" x-cloak>
                        <label for="bundle-search" class="sr-only">@lang('app.search-bundles')</label>
                        <input
                            id="bundle-search"
                            type="search"
                            class="fi-input max-w-sm"
                            placeholder="{{ __('app.search-bundles') }}"
                            autocomplete="off"
                            x-model.debounce.150ms="search"
                        />
                    </div>

                    <p class="py-6 text-center text-sm text-gray-500" x-show="allGrouped().length === 0" x-cloak role="status">
                        @lang('app.no-search-results')
                    </p>

                    <template x-for="group in allGrouped()" :key="group.key">
                        <section>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <h3 class="flex items-center gap-2 text-sm font-semibold text-gray-700">
                                    <span x-text="group.label"></span>
                                    <x-ui.badge variant="gray" x-text="group.items.length"></x-ui.badge>
                                </h3>
                                <button
                                    type="button"
                                    class="fi-btn-link"
                                    x-show="group.key === 'expired' && ! isSearching()"
                                    x-on:click="showExpired = ! showExpired"
                                    x-bind:aria-expanded="showExpired"
                                    x-text="showExpired ? @js(__('app.hide-expired')) : showExpiredLabel(group.items.length)"
                                ></button>
                            </div>

                            <div class="overflow-hidden rounded-lg ring-1 ring-gray-950/5" x-show="! isCollapsed(group)">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th scope="col" class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">@lang('app.upload-title')</th>
                                            <th scope="col" class="hidden px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500 sm:table-cell">@lang('app.files')</th>
                                            <th scope="col" class="hidden px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500 md:table-cell">@lang('app.upload-expiry')</th>
                                            <th scope="col" class="hidden px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500 md:table-cell">@lang('app.created-at')</th>
                                            <th scope="col" class="px-4 py-2 text-right"><span class="sr-only">@lang('app.open')</span></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <template x-for="bundle in group.items" :key="bundle.slug">
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3">
                                                    <a
                                                        :href="openUrl(bundle)"
                                                        class="text-sm font-medium text-gray-900 hover:text-primary hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                        x-text="bundleTitle(bundle)"
                                                    ></a>
                                                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                                                        <span x-show="statusLabel(bundle)" :class="statusBadgeClass(bundle)" x-text="statusLabel(bundle)"></span>
                                                        <span class="text-xs text-gray-500 sm:hidden" x-text="filesCount(bundle) + ' · ' + humanSize(bundle.fullsize) + ' · ' + dayjs(bundle.created_at).fromNow()"></span>
                                                    </div>
                                                </td>
                                                <td class="hidden whitespace-nowrap px-4 py-3 text-sm text-gray-500 sm:table-cell" x-text="filesCount(bundle) + ' · ' + humanSize(bundle.fullsize)"></td>
                                                <td class="hidden whitespace-nowrap px-4 py-3 text-sm text-gray-500 md:table-cell" :title="expiryTitle(bundle)" x-text="expiryLabel(bundle)"></td>
                                                <td class="hidden whitespace-nowrap px-4 py-3 text-sm text-gray-500 md:table-cell" x-text="dayjs(bundle.created_at).fromNow()"></td>
                                                <td class="px-4 py-3 text-right">
                                                    <a :href="openUrl(bundle)" class="fi-btn-ghost !px-3 !py-1.5 !text-xs" :aria-label="@js(__('app.open')) + ': ' + bundleTitle(bundle)">
                                                        @lang('app.open')
                                                        <x-ui.icon name="chevron-right" class="h-4 w-4" />
                                                    </a>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </template>
                </div>
            </template>
        @else
            <x-ui.empty-state
                icon="folder-open"
                :title="__('app.no-existing-bundle')"
            >
                <p class="text-sm text-gray-500">
                    <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">@lang('app.do-login')</a>
                    @lang('app.to-get-bundles')
                </p>
            </x-ui.empty-state>
        @endauth
    </div>
@endsection
