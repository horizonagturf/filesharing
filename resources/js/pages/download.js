import { humanSize } from '../lib/human-size.js';

export function registerAlpineComponents() {
    Alpine.data('download', () => ({
        metadata: window.__bundle ?? {},
        created_at: null,
        expires_at: null,
        password: '',
        unlocking: false,
        unlockError: null,

        init() {
            this.updateTimes();
        },

        get downloadsUnlocked() {
            return ! this.metadata.password_required || this.metadata.password_unlocked;
        },

        // Only meaningful when the sender set a limit (max_downloads > 0).
        get downloadsRemaining() {
            return Math.max(0, (this.metadata.max_downloads ?? 0) - (this.metadata.downloads ?? 0));
        },

        parseExpiresAt(expiresAt) {
            if (expiresAt == null || expiresAt === '') {
                return null;
            }

            const parsed = dayjs(expiresAt);
            return parsed.isValid() ? parsed : null;
        },

        updateTimes() {
            this.created_at = dayjs(this.metadata.created_at).fromNow();

            if (this.metadata.expiry) {
                const expiresAt = this.parseExpiresAt(this.metadata.expires_at);
                this.expires_at = expiresAt != null && expiresAt.isValid() ? expiresAt.fromNow() : null;
            }
        },

        humanSize(val) {
            return humanSize(val);
        },

        downloadAll() {
            if (! this.downloadsUnlocked) {
                return;
            }

            window.location.href = this.metadata.download_link;
        },

        downloadFile(file) {
            if (! this.downloadsUnlocked || ! file?.download_url) {
                return;
            }

            window.location.href = file.download_url;
        },

        unlock() {
            if (! this.metadata.unlock_url || this.unlocking) {
                return;
            }

            this.unlocking = true;
            this.unlockError = null;

            axios.post(this.metadata.unlock_url, { password: this.password })
                .then((response) => {
                    if (response.data?.result === true) {
                        // File list and description are only sent once unlocked,
                        // so reload to fetch them.
                        this.password = '';
                        window.location.reload();
                    }
                })
                .catch((error) => {
                    this.unlockError = error.response?.data?.message
                        || window.__bundlePasswordIncorrect
                        || 'Incorrect password';
                })
                .finally(() => {
                    this.unlocking = false;
                });
        },
    }));
}
