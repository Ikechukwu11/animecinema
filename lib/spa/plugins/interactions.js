export default {
    install() {

        // CLICK ACTIONS
        document.body.addEventListener('click', async (e) => {
            const el = e.target.closest('[data-click], [data-click-confirm], [data-click\\.confirm]');
            if (!el) return;

            const actionAttr = Array.from(el.attributes).find(a =>
                a.name === 'data-click' ||
                a.name === 'data-click-confirm' ||
                a.name === 'data-click.confirm'
            );

            if (!actionAttr) return;

            const action = actionAttr.value;
            const confirmMsg = el.getAttribute('data-click-confirm');
            const isConfirmDot = actionAttr.name === 'data-click.confirm';

            if (confirmMsg || isConfirmDot) {
                const confirmed = await spaShowModal(extractConfirmation(el, confirmMsg));
                if (!confirmed) return;
            }

            const component = el.closest('[data-component]');
            const args = el.getAttribute('data-args');
            const scrollAttr = el.getAttribute('data-scroll');

            const options = {
                scroll: scrollAttr !== null ? scrollAttr === 'true' : true
            };

            if (component && action) {
                triggerAction(component, action, args, options);
            }
        });

        // INPUT HANDLING
        const debouncedSyncModel = debounce((comp) => syncModel(comp), 300);

        document.body.addEventListener('input', (e) => {
            const el = e.target.closest('input, select, textarea');
            if (!el) return;

            const component = el.closest('[data-component]');
            if (!component) return;

            if (el.matches('[data-model\\.live]') &&
                !el.hasAttribute('data-input') &&
                !el.hasAttribute('data-input-debounce')
            ) {
                debouncedSyncModel(component);
                return;
            }

            const actionAttr = Array.from(el.attributes).find(a => a.name.startsWith('data-input'));
            if (!actionAttr) return;

            const action = actionAttr.value;
            const isDebounce = actionAttr.name.includes('debounce');

            if (isDebounce) {
                const match = actionAttr.name.match(/\.(\d+)(ms|s)/);
                let delay = 300;

                if (match) {
                    delay = parseInt(match[1]);
                    if (match[2] === 's') delay *= 1000;
                }

                clearTimeout(el._spaDebounceTimer);
                el._spaDebounceTimer = setTimeout(() => {
                    triggerAction(component, action, el.getAttribute('data-args'));
                }, delay);

            } else {
                triggerAction(component, action, el.getAttribute('data-args'));
            }
        });

        // CHANGE
        document.body.addEventListener('change', (e) => {
            const el = e.target.closest('[data-change]');
            if (!el) return;

            const component = el.closest('[data-component]');
            if (component) {
                triggerAction(component, el.getAttribute('data-change'), el.getAttribute('data-args'));
            }
        });

        // BLUR
        document.body.addEventListener('focusout', (e) => {
            const el = e.target.closest('[data-blur]');
            if (!el) return;

            const component = el.closest('[data-component]');
            if (component) {
                triggerAction(component, el.getAttribute('data-blur'), el.getAttribute('data-args'));
            }
        });

        // KEYUP
        document.body.addEventListener('keyup', (e) => {
            const el = e.target.closest('[data-keyup], [data-keyup-debounce]');
            if (!el) return;

            const actionAttr = Array.from(el.attributes).find(a => a.name.startsWith('data-keyup'));
            if (!actionAttr) return;

            const modifier = actionAttr.name.split('.')[1];
            if (modifier && e.key.toLowerCase() !== modifier.toLowerCase()) return;

            const component = el.closest('[data-component]');
            const action = actionAttr.value;

            if (actionAttr.name.includes('debounce')) {
                const match = actionAttr.name.match(/\.(\d+)(ms|s)/);
                let delay = 300;

                if (match) {
                    delay = parseInt(match[1]);
                    if (match[2] === 's') delay *= 1000;
                }

                clearTimeout(el._spaKeyDebounceTimer);
                el._spaKeyDebounceTimer = setTimeout(() => {
                    triggerAction(component, action, el.getAttribute('data-args'));
                }, delay);
            } else {
                triggerAction(component, action, el.getAttribute('data-args'));
            }
        });

        // KEYDOWN
        document.body.addEventListener('keydown', (e) => {
            const el = e.target.closest('[data-keydown]');
            if (!el) return;

            const actionAttr = Array.from(el.attributes).find(a =>
                a.name === 'data-keydown' || a.name.startsWith('data-keydown.')
            );

            if (!actionAttr) return;

            const modifier = actionAttr.name.split('.')[1];
            if (modifier && e.key.toLowerCase() !== modifier.toLowerCase()) return;

            const component = el.closest('[data-component]');
            if (component) {
                triggerAction(component, actionAttr.value, el.getAttribute('data-args'));
            }
        });

        // SUBMIT
        document.body.addEventListener('submit', async (e) => {
            const el = e.target.closest('[data-submit], [data-submit-confirm], [data-submit\\.confirm]');
            if (!el) return;

            e.preventDefault();

            const actionAttr = Array.from(el.attributes).find(a =>
                a.name === 'data-submit' ||
                a.name === 'data-submit-confirm' ||
                a.name === 'data-submit.confirm'
            );

            if (!actionAttr) return;

            const confirmMsg = el.getAttribute('data-submit-confirm');
            const isConfirmDot = actionAttr.name === 'data-submit.confirm';

            if (confirmMsg || isConfirmDot) {
                const confirmed = await spaShowModal(extractConfirmation(el, confirmMsg));
                if (!confirmed) return;
            }

            const component = el.closest('[data-component]');
            if (component) {
                triggerAction(component, actionAttr.value);
            }
        });
    }
};