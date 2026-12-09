const FOCUSABLE = 'a[href], button:not([disabled]), textarea:not([disabled]), input:not([type="hidden"]):not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * x-dialog="closeExpression" — accessible modal behaviour for an element:
 *  - moves focus into the dialog when it appears (first focusable, or [data-autofocus])
 *  - keeps Tab / Shift+Tab inside the dialog
 *  - runs the expression on Escape
 *  - returns focus to the previously focused element when the dialog is removed
 */
export function registerDialogDirective(Alpine) {
    Alpine.directive('dialog', (el, { expression }, { evaluate, cleanup }) => {
        const previouslyFocused = document.activeElement;

        const focusable = () => [...el.querySelectorAll(FOCUSABLE)].filter((node) => node.offsetParent !== null);

        const onKeydown = (event) => {
            if (event.key === 'Escape') {
                if (expression) {
                    event.preventDefault();
                    event.stopPropagation();
                    evaluate(expression);
                }

                return;
            }

            if (event.key !== 'Tab') {
                return;
            }

            const items = focusable();
            if (items.length === 0) {
                event.preventDefault();

                return;
            }

            const first = items[0];
            const last = items[items.length - 1];

            if (! el.contains(document.activeElement)) {
                event.preventDefault();
                first.focus();
            } else if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (! event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };

        document.addEventListener('keydown', onKeydown);

        // Wait a frame so x-show / x-if children are rendered before looking for a target.
        requestAnimationFrame(() => {
            const target = el.querySelector('[data-autofocus]') ?? focusable()[0];
            if (target) {
                target.focus();
            } else {
                el.setAttribute('tabindex', '-1');
                el.focus();
            }
        });

        cleanup(() => {
            document.removeEventListener('keydown', onKeydown);

            if (previouslyFocused && document.contains(previouslyFocused)) {
                previouslyFocused.focus();
            }
        });
    });
}
