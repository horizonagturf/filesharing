import axios from '../lib/http.js';

export function registerAlpineComponents() {
    Alpine.data('login', () => ({
        user: {
            login: null,
            password: null,
        },
        error: null,
        loading: false,

        loginUser() {
            if (this.loading) {
                return false;
            }

            const fields = [
                ['user-login', this.user.login],
                ['user-password', this.user.password],
            ];
            let firstInvalid = null;

            fields.forEach(([id, value]) => {
                const input = document.getElementById(id);
                input.setCustomValidity(value ? '' : (window.__fieldRequired ?? 'This field is required'));

                if (! value && firstInvalid === null) {
                    firstInvalid = input;
                }
            });

            if (firstInvalid !== null) {
                firstInvalid.reportValidity();

                return false;
            }

            this.loading = true;
            this.error = null;

            axios({
                url: BASE_URL + '/login',
                method: 'POST',
                data: {
                    login: this.user.login,
                    password: this.user.password,
                },
            })
                .then((response) => {
                    if (response.data.result === true) {
                        const params = new URLSearchParams(window.location.search);
                        const redirect = params.get('redirect');

                        if (redirect && redirect.startsWith('/') && ! redirect.startsWith('//')) {
                            window.location.href = BASE_URL + redirect;
                        } else {
                            window.location.href = BASE_URL + '/';
                        }
                    }
                })
                .catch((error) => {
                    this.error = error.response?.data?.message ?? 'Login failed';
                })
                .finally(() => {
                    this.loading = false;
                });
        },
    }));
}
