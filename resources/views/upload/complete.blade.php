<template x-if="step == 3">
    <div x-show="step == 3">
        <template x-if="bundle.status === 'pending_approval'">
            <div>
                <x-ui.page-header :title="__('approval.status-pending_approval')" />
                <x-ui.alert variant="info">@lang('approval.pending-message')</x-ui.alert>
                <template x-if="isInvitationMode() && bundle.recipients && bundle.recipients.length">
                    <p class="mt-2 text-sm text-gray-500">@lang('invitation.recipients-pending')</p>
                </template>
            </div>
        </template>

        <template x-if="isInvitationMode() && (bundle.status === 'sent' || bundle.status === 'approved') && bundle.recipients && bundle.recipients.length">
            <div>
                <x-ui.page-header :title="__('invitation.recipients-sent')" />
                <ul class="divide-y divide-gray-100 rounded-lg ring-1 ring-gray-950/5">
                    <template x-for="recipient in bundle.recipients" :key="recipient.id">
                        <li class="flex items-center justify-between px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-gray-900" x-text="recipient.email"></p>
                                <p class="text-xs text-gray-500">
                                    <span x-show="recipient.revoked_at">@lang('invitation.recipient-revoked')</span>
                                    <span x-show="! recipient.revoked_at && recipient.verified_at">@lang('invitation.recipient-verified')</span>
                                    <span x-show="! recipient.revoked_at && ! recipient.verified_at && recipient.invited_at">@lang('invitation.recipient-invited')</span>
                                    <span x-show="! recipient.revoked_at && ! recipient.invited_at">@lang('invitation.recipient-pending')</span>
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                            <x-ui.button
                                variant="link"
                                size="sm"
                                x-on:click="resendInvitation(recipient)"
                                x-show="recipient.invited_at && ! recipient.revoked_at"
                            >
                                @lang('invitation.resend-invitation')
                            </x-ui.button>
                            <x-ui.button
                                variant="link"
                                size="sm"
                                class="!text-red-600"
                                x-on:click="revokeInvitation(recipient)"
                                x-show="recipient.invited_at && ! recipient.revoked_at"
                            >
                                @lang('invitation.revoke-invitation')
                            </x-ui.button>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
        </template>

        <template x-if="bundle.preview_link">
            <div>
                <x-ui.page-header :title="__('app.download-links')" />

                <div class="space-y-4">
                    <x-upload.copy-link name="preview" field="preview_link" input-id="copy-preview" :label="__('app.preview-link')" />
                    <x-upload.copy-link name="direct_download" field="download_link" input-id="copy-direct-download" :label="__('app.direct-link')" />
                </div>

                <div class="mt-8 flex justify-end">
                    <template x-if="! isBundleExpired()">
                        <x-ui.button variant="danger" icon="trash" busy="busy" x-on:click="deleteBundle()">
                            @lang('app.delete-bundle')
                        </x-ui.button>
                    </template>
                    <template x-if="isBundleExpired()">
                        <p class="text-sm text-gray-500">@lang('app.bundle-expired')</p>
                    </template>
                </div>
            </div>
        </template>
    </div>
</template>
