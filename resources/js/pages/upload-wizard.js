import { humanSize } from '../lib/human-size.js';

export function registerUploadWizard() {
    const config = window.__uploadConfig ?? {};

    Alpine.data('upload', () => ({
        bundle: null,
        dropzone: null,
        easymde: null,
        completed: false,
        step: 0,
        maxFiles: config.maxFiles ?? 0,
        // false | 'copied' | 'failed'
        copynotify: {
            preview: false,
            direct_download: false,
        },
        copyTimers: {},
        busy: false,
        modal: {
            show: false,
            type: 'confirm',
            text: '',
            callback: null,
        },
        steps: config.steps ?? [],

        init() {
            this.bundle = config.bundle;

            if (! this.bundle.share_mode) {
                this.bundle.share_mode = config.invitationMode ? 'invitation' : 'static_link';
            }

            if (config.invitationMode && ! this.bundle.recipients) {
                this.bundle.recipients = [];
            }

            this.bundle.require_otp = this.normalizeRequireOtp(this.bundle.require_otp);

            if (config.invitationMode && this.bundle.recipients?.length > 0) {
                this.bundle.recipients_text = this.bundle.recipients.map((r) => r.email).join('\n');
            } else if (config.invitationMode) {
                this.bundle.recipients_text = '';
            }

            if (this.bundle.status === 'pending_approval' || this.bundle.status === 'approved' || this.bundle.status === 'sent' || (this.bundle.completed === true && this.bundle.status !== 'denied')) {
                this.step = 3;
            } else if (this.bundle.title) {
                this.step = 2;
                if (this.bundle.is_editable !== false) {
                    this.startDropzone();
                }
            } else {
                this.step = 1;
            }

            this.easymde = new EasyMDE({
                element: document.getElementById('upload-description'),
                maxHeight: '50px',
                forceSync: false,
                initialValue: this.bundle.description ?? '',
                spellChecker: false,
                status: false,
                autofocus: false,
                autoDownloadFontAwesome: false,
            });
        },

        isBlockedFilename(name) {
            const parts = name.split('.');
            if (parts.length <= 1) {
                return false;
            }

            parts.shift();
            const blocked = new Set((config.blockedExtensions ?? []).map((ext) => ext.toLowerCase()));

            return parts.some((part) => blocked.has(part.toLowerCase()));
        },

        isInvitationMode() {
            return this.bundle.share_mode === 'invitation';
        },

        normalizeRequireOtp(value) {
            if (value === true || value === 1 || value === '1' || value === 'true') {
                return true;
            }

            if (value === false || value === 0 || value === '0' || value === 'false') {
                return false;
            }

            return config.defaultRequireOtp ?? true;
        },

        otpIsRequired() {
            return this.isInvitationMode() && this.normalizeRequireOtp(this.bundle.require_otp);
        },

        setShareMode(mode) {
            this.bundle.share_mode = mode;
            config.invitationMode = mode === 'invitation';
            if (config.invitationMode && ! this.bundle.recipients) {
                this.bundle.recipients = [];
                this.bundle.recipients_text = '';
            }
            if (mode === 'static_link') {
                this.bundle.require_otp = true;
            } else {
                this.bundle.require_otp = this.normalizeRequireOtp(this.bundle.require_otp);
            }
        },

        uploadStep() {
            if (this.busy || ! this.validateSettingsStep()) {
                return false;
            }

            this.busy = true;

            axios({
                url: BASE_URL + '/upload/' + this.bundle.slug,
                method: 'POST',
                data: {
                    expiry: this.bundle.expiry == null ? '' : String(this.bundle.expiry),
                    title: this.bundle.title,
                    description: this.easymde ? this.easymde.value() : (this.bundle.description ?? ''),
                    max_downloads: this.bundle.max_downloads,
                    password: this.bundle.password,
                    recipients: this.isInvitationMode() ? this.parseRecipients(this.bundle.recipients_text || '') : [],
                    share_mode: this.bundle.share_mode,
                    require_otp: this.isInvitationMode() ? this.normalizeRequireOtp(this.bundle.require_otp) : true,
                    auth: this.bundle.owner_token,
                },
            })
                .then((response) => {
                    this.syncData(response.data);
                    this.step = 2;
                    this.startDropzone();
                })
                .catch((error) => {
                    this.handleRequestError(error);
                })
                .finally(() => {
                    this.busy = false;
                });
        },

        handleRequestError(error, fallbackMessage = config.unexpectedError ?? 'Request failed') {
            if (window.isAuthFailure?.(error)) {
                return;
            }

            const status = error.response?.status;
            const message = error.response?.data?.message
                ?? (status ? config.dictResponseError?.replace('{{statusCode}}', status) : null)
                ?? fallbackMessage;

            this.showError(message);
        },

        validateSettingsStep() {
            const required = config.fieldRequired ?? 'This field is required';
            // Field ids in page order, so the first problem is the one the user is shown.
            const ids = ['upload-title', 'upload-expiry', 'upload-max-downloads', 'upload-recipients'];
            const problems = {};

            if (! this.bundle.title) {
                problems['upload-title'] = required;
            }

            if (this.bundle.expiry == null || this.bundle.expiry === '') {
                problems['upload-expiry'] = required;
            }

            const maxDownloads = Number(this.bundle.max_downloads);
            if (Number.isNaN(maxDownloads) || maxDownloads < 0 || maxDownloads > 999) {
                problems['upload-max-downloads'] = config.invalidMaxDownloads ?? 'Invalid number of downloads';
            }

            if (this.otpIsRequired() && this.parseRecipients(this.bundle.recipients_text || '').length === 0) {
                problems['upload-recipients'] = required;
            }

            ids.forEach((id) => {
                document.getElementById(id)?.setCustomValidity(problems[id] ?? '');
            });

            const firstInvalid = ids.find((id) => problems[id]);
            if (firstInvalid) {
                document.getElementById(firstInvalid)?.reportValidity();

                return false;
            }

            return true;
        },

        totalUploadedSize() {
            return Object.values(this.bundle?.files ?? {})
                .filter((file) => file.status === true)
                .reduce((sum, file) => sum + (Number(file.filesize) || 0), 0);
        },

        // Random password from an alphabet without look-alike characters (0/O, 1/l/I).
        generatePassword() {
            const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
            const length = 16;
            const limit = 256 - (256 % alphabet.length);
            let result = '';

            while (result.length < length) {
                const bytes = crypto.getRandomValues(new Uint8Array(length));
                for (const byte of bytes) {
                    // Rejection sampling keeps every character equally likely.
                    if (byte < limit && result.length < length) {
                        result += alphabet[byte % alphabet.length];
                    }
                }
            }

            this.bundle.password = result;
        },

        hasUploadsInProgress() {
            return Object.values(this.bundle?.files ?? {}).some((file) => file.status === 'uploading');
        },

        canComplete() {
            return this.countFilesOnServer() > 0 && ! this.hasUploadsInProgress();
        },

        completeStep() {
            if (this.busy || ! this.canComplete()) {
                return false;
            }

            const confirmText = this.bundle.requires_approval
                ? config.confirmCompleteApproval
                : config.confirmCompleteDirect;

            this.showModal(confirmText, () => {
                this.busy = true;

                axios({
                    url: BASE_URL + '/upload/' + this.bundle.slug + '/complete',
                    method: 'POST',
                    data: {
                        auth: this.bundle.owner_token,
                    },
                })
                    .then((response) => {
                        this.step = 3;
                        this.syncData(response.data);
                    })
                    .catch((error) => {
                        this.handleRequestError(error);
                    })
                    .finally(() => {
                        this.busy = false;
                    });
            });
        },

        back() {
            if (this.step > 1) {
                this.step--;
            }
        },

        startDropzone() {
            if (this.dropzone) {
                return;
            }

            this.maxFiles = this.maxFiles - this.countFilesOnServer() >= 0
                ? this.maxFiles - this.countFilesOnServer()
                : 0;

            this.dropzone = new Dropzone('#upload-frm', {
                url: BASE_URL + '/upload/' + this.bundle.slug + '/file',
                method: 'POST',
                headers: {
                    'X-Upload-Auth': this.bundle.owner_token,
                },
                createImageThumbnails: false,
                disablePreviews: true,
                clickable: true,
                paramName: 'file',
                maxFiles: config.maxFiles,
                maxFilesize: (config.maxFileSize / 1000000),
                parallelUploads: 1,
                dictMaxFilesExceeded: config.dictMaxFilesExceeded,
                dictFileTooBig: config.dictFileTooBig,
                dictDefaultMessage: config.dictDefaultMessage,
                dictResponseError: config.dictResponseError,
                accept: (file, done) => {
                    if (this.isBlockedFilename(file.name)) {
                        done(config.fileTypeBlockedMessage);
                    } else {
                        done();
                    }
                },
            });

            this.dropzone.on('addedfile', (file) => {
                file.uuid = this.uuid();

                const entry = {
                    uuid: file.uuid,
                    original: file.name,
                    filesize: file.size,
                    fullpath: '',
                    filename: file.name,
                    created_at: dayjs().unix(),
                    status: 'uploading',
                    preview_url: null,
                    thumbnail_url: null,
                    is_image: false,
                };

                if (file.type && file.type.startsWith('image/')) {
                    entry.preview_url = URL.createObjectURL(file);
                    entry.is_image = true;
                }

                this.bundle.files.unshift(entry);
            });

            this.dropzone.on('sending', (file, xhr, formData) => {
                formData.append('uuid', file.uuid);
                const csrf = document.head.querySelector('meta[name="csrf-token"]');
                if (csrf) {
                    formData.append('_token', csrf.content);
                }
            });

            this.dropzone.on('uploadprogress', (file, progress) => {
                const fileIndex = this.findFileIndex(file.uuid);
                if (fileIndex !== null) {
                    this.bundle.files[fileIndex].progress = Math.round(progress);
                }
            });

            this.dropzone.on('error', (file, message, xhr) => {
                if (xhr && window.isAuthFailure?.(xhr.status)) {
                    window.redirectToLogin?.();

                    return;
                }

                const fileIndex = this.findFileIndex(file.uuid);
                if (fileIndex === null) {
                    return;
                }

                this.bundle.files[fileIndex].status = false;
                this.bundle.files[fileIndex].message = this.uploadErrorText(message, xhr);
            });

            this.dropzone.on('success', (file, response) => {
                const fileIndex = this.findFileIndex(file.uuid);
                if (fileIndex === null) {
                    return;
                }

                const data = response?.data ?? response;
                this.revokePreviewUrl(this.bundle.files[fileIndex]);

                this.bundle.files[fileIndex] = {
                    ...this.bundle.files[fileIndex],
                    ...data,
                    preview_url: null,
                    status: true,
                    progress: 0,
                };
            });

            this.dropzone.on('complete', (file) => {
                const fileIndex = this.findFileIndex(file.uuid);
                if (fileIndex === null) {
                    return;
                }

                this.bundle.files[fileIndex].progress = 0;

                if (file.status === 'success') {
                    this.maxFiles--;
                    this.bundle.files[fileIndex].status = true;
                }
            });
        },

        thumbnailSrc(file) {
            if (! file?.thumbnail_url) {
                return null;
            }

            if (! this.bundle?.owner_token) {
                return file.thumbnail_url;
            }

            if (file.thumbnail_url.includes('auth=')) {
                return file.thumbnail_url;
            }

            const separator = file.thumbnail_url.includes('?') ? '&' : '?';

            return `${file.thumbnail_url}${separator}auth=${encodeURIComponent(this.bundle.owner_token)}`;
        },

        revokePreviewUrl(file) {
            if (file?.preview_url) {
                URL.revokeObjectURL(file.preview_url);
                file.preview_url = null;
            }
        },

        deleteFile(file) {
            if (file.status === true) {
                this.showModal(config.confirmDelete, () => {
                    axios({
                        url: BASE_URL + '/upload/' + this.bundle.slug + '/file',
                        method: 'DELETE',
                        data: {
                            uuid: file.uuid,
                            auth: this.bundle.owner_token,
                        },
                    })
                        .then((response) => {
                            this.revokePreviewUrl(file);
                            this.syncData(response.data);
                        })
                        .catch((error) => {
                            this.handleRequestError(error);
                        });
                });
            } else if (file.status === false) {
                const fileIndex = this.findFileIndex(file.uuid);
                if (fileIndex !== null) {
                    this.revokePreviewUrl(this.bundle.files[fileIndex]);
                    this.bundle.files.splice(fileIndex, 1);
                }
            }
        },

        deleteBundle() {
            this.showModal(config.confirmDeleteBundle, () => {
                this.busy = true;

                axios({
                    url: BASE_URL + '/upload/' + this.bundle.slug + '/delete',
                    method: 'DELETE',
                    data: {
                        auth: this.bundle.owner_token,
                    },
                })
                    .then(() => {
                        window.location.href = '/';
                    })
                    .catch((error) => {
                        this.handleRequestError(error);
                        this.busy = false;
                    });
            });
        },

        findFileIndex(uuid) {
            for (const i in this.bundle.files) {
                if (this.bundle.files[i].uuid === uuid) {
                    return i;
                }
            }

            return null;
        },

        syncData(payload) {
            const bundle = payload?.data ?? payload;

            if (Object.keys(bundle).length > 0) {
                this.bundle = bundle;
                this.bundle.require_otp = this.normalizeRequireOtp(this.bundle.require_otp);
                if (bundle.share_mode) {
                    config.invitationMode = bundle.share_mode === 'invitation';
                }
            }
        },

        humanSize(val) {
            return humanSize(val);
        },

        uuid() {
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
                const r = Math.random() * 16 | 0;
                const v = c === 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            });
        },

        // Ask the user to confirm an action; callback runs only on "Confirm".
        showModal(text, callback) {
            this.openModal('confirm', text, callback);
        },

        // Report a failure; the user can only acknowledge it.
        showError(text) {
            this.openModal('error', text, null);
        },

        // Report a success or other notice; the user can only acknowledge it.
        showInfo(text) {
            this.openModal('info', text, null);
        },

        openModal(type, text, callback) {
            this.modal.type = type;
            this.modal.text = text;
            this.modal.callback = callback;
            this.modal.show = true;
        },

        closeModal() {
            this.modal.show = false;
            this.modal.callback = null;
        },

        confirmModal() {
            const callback = this.modal.callback;
            this.closeModal();
            if (callback) {
                callback();
            }
        },

        selectCopy(el) {
            this.copyLink(el.id === 'copy-preview' ? 'preview' : 'direct_download');
        },

        copyLink(key) {
            const el = document.getElementById(key === 'preview' ? 'copy-preview' : 'copy-direct-download');
            if (! el) {
                return;
            }

            el.select();
            el.setSelectionRange(0, el.value.length);

            const finish = (ok) => {
                this.copynotify[key] = ok ? 'copied' : 'failed';
                clearTimeout(this.copyTimers[key]);
                this.copyTimers[key] = setTimeout(() => {
                    this.copynotify[key] = false;
                }, ok ? 2000 : 8000);
            };

            // execCommand works on plain-HTTP origins where the async clipboard API is unavailable.
            const legacyCopy = () => {
                try {
                    return document.execCommand('copy');
                } catch {
                    return false;
                }
            };

            if (navigator.clipboard?.writeText) {
                navigator.clipboard.writeText(el.value).then(() => finish(true), () => finish(legacyCopy()));
            } else {
                finish(legacyCopy());
            }
        },

        // Dropzone hands us a string, a Laravel error object, or a raw proxy page (e.g. a 413 HTML body).
        // Show something short and readable in every case.
        uploadErrorText(message, xhr) {
            const text = typeof message === 'string' ? message : message?.message;
            const looksLikeHtml = typeof text === 'string' && /^\s*</.test(text);

            if (text && ! looksLikeHtml && text.length <= 200) {
                return text;
            }

            const status = xhr?.status;

            return status
                ? config.dictResponseError?.replace('{{statusCode}}', status)
                : config.dictResponseError?.replace('{{statusCode}}', '');
        },

        deleteLabel(file) {
            return (config.deleteFileLabel ?? 'Delete :name').replace(':name', file?.original ?? '');
        },

        parseExpiresAt(expiresAt) {
            if (expiresAt == null || expiresAt === '') {
                return null;
            }

            const parsed = dayjs(expiresAt);
            return parsed.isValid() ? parsed : null;
        },

        isBundleExpired() {
            const expiresAt = this.parseExpiresAt(this.bundle.expires_at);
            if (expiresAt == null || ! expiresAt.isValid()) {
                return false;
            }

            return expiresAt.isBefore(dayjs());
        },

        parseRecipients(text) {
            return text
                .split(/[\s,;]+/)
                .map((email) => email.trim().toLowerCase())
                .filter((email) => email.length > 0);
        },

        resendInvitation(recipient) {
            axios({
                url: BASE_URL + '/upload/' + this.bundle.slug + '/recipients/' + recipient.id + '/resend',
                method: 'POST',
                data: {
                    auth: this.bundle.owner_token,
                },
            })
                .then(() => {
                    this.showInfo(config.invitationResent);
                })
                .catch((error) => {
                    this.handleRequestError(error);
                });
        },

        revokeInvitation(recipient) {
            this.showModal(config.confirmRevokeInvitation, () => {
                axios({
                    url: BASE_URL + '/upload/' + this.bundle.slug + '/recipients/' + recipient.id + '/revoke',
                    method: 'POST',
                    data: {
                        auth: this.bundle.owner_token,
                    },
                })
                    .then((response) => {
                        recipient.revoked_at = response.data.revoked_at ?? new Date().toISOString();
                        this.showInfo(config.invitationRevoked);
                    })
                    .catch((error) => {
                        this.handleRequestError(error);
                    });
            });
        },

        countFilesOnServer() {
            let count = 0;

            if (this.bundle?.files && Object.keys(this.bundle.files).length > 0) {
                for (const i in this.bundle.files) {
                    if (this.bundle.files[i].status === true) {
                        count++;
                    }
                }
            }

            return count;
        },
    }));
}
