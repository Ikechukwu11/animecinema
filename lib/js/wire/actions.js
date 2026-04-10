/**
 * Wire Component Action Engine
 * Handles triggering procedural actions and model sync.
 */
export function initActions(Wire) {
    let debounceTimer;

    const loadingRegistry = new Set();

    Wire.triggerAction = async (componentEl, action, argsStr = "[]") => {
        const name = componentEl.getAttribute('data-component');
        
        // Prevent duplicate 'init' for same element
        if (action === 'init') {
            if (loadingRegistry.has(componentEl)) return;
            loadingRegistry.add(componentEl);
        }

        componentEl.classList.add('active-loader');
        
        const state = JSON.parse(componentEl.getAttribute('data-state') || '{}');
        let args = [];
        try { args = JSON.parse(argsStr || '[]'); } catch(e) {}

        const model = {};
        componentEl.querySelectorAll('[data-model]').forEach(input => {
            model[input.getAttribute('data-model')] = input.type === 'checkbox' ? input.checked : input.value;
        });

        // Lifecycle Event: action-sent
        window.dispatchEvent(new CustomEvent('wire:action-sent', { detail: { component: name, action }}));

        try {
            const res = await fetch('/wire/update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    type: 'action', 
                    component: name, 
                    state, 
                    action, 
                    args, 
                    model 
                })
            });

            const data = await res.json();
            
            // Lifecycle Event: action-received
            window.dispatchEvent(new CustomEvent('wire:action-received', { detail: { component: name, data }}));

            if (data.html) {
                const tmp = document.createElement('div');
                tmp.innerHTML = data.html;
                const newNode = tmp.firstElementChild;
                if (newNode) {
                    // CRITICAL: Strip lazy-loading attributes from the fresh component 
                    // to prevent it from being picked up by 'initLazyComponents' again.
                    if (action === 'init') {
                        newNode.removeAttribute('data-lazy');
                        newNode.removeAttribute('data-lazy-loaded');
                    }
                    
                    componentEl.replaceWith(newNode);
                    
                    // If it still has lazy children, find them
                    Wire.initLazyComponents(newNode);
                }
            }
            
            if (data.events) {
                Wire.handleServerEvents(data.events);
            }
        } catch (err) {
            console.error('Wire action failed:', err);
        } finally {
            componentEl.classList.remove('active-loader');
            if (action === 'init') loadingRegistry.delete(componentEl);
        }
    };

    Wire.debouncedSyncModel = (componentEl) => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            Wire.triggerAction(componentEl, 'sync');
        }, 300);
    };

    Wire.initLazyComponents = (container) => {
        const nodes = container.querySelectorAll('[data-lazy]');
        nodes.forEach(el => {
            if (!el.hasAttribute('data-lazy-loaded')) {
                el.setAttribute('data-lazy-loaded', 'true');
                Wire.triggerAction(el, 'init', "[]");
            }
        });
    };
}
