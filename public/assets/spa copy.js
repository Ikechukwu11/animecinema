document.addEventListener('DOMContentLoaded', () => {
    // 1. History popstate handling for back/forward buttons
    window.addEventListener('popstate', async (e) => {
        if (e.state && e.state.url) {
            await navigate(e.state.url, false);
        }
    });

    // 2. Delegated event listener for links restricting hijacks strictly to opt-in explicit markers
    document.body.addEventListener('click', (e) => {
        const link = e.target.closest('a[data-navigate], a[data-prefetch]');
        if (link && link.origin === window.location.origin && !link.hasAttribute('download') && link.target !== '_blank') {
            e.preventDefault();
            navigate(link.href, true);
        }
        
        // 3. Delegated event listener for component actions
        const actionBtn = e.target.closest('[data-action]');
        if (actionBtn) {
            e.preventDefault();
            const component = actionBtn.closest('[data-component]');
            if (component) {
                triggerAction(component, actionBtn.getAttribute('data-action'), actionBtn.getAttribute('data-args'));
            }
        }
    });

    // 4. Prefetching Implementation
    const prefetchCache = new Map();
    document.body.addEventListener('mouseover', (e) => {
        const link = e.target.closest('a[data-prefetch]');
        if (link && !prefetchCache.has(link.href)) {
            // Initiate background fetch
            const fetchPromise = fetchPage(link.href).catch(() => null);
            prefetchCache.set(link.href, fetchPromise);
        }
    });

    // Capture initial layout from document if we want
    window.currentLayout = 'app'; // Assuming 'app' initially. A robust implementation parses meta tags.

    // 5. Two-way databinding delegation (Debounced)
    document.body.addEventListener('input', debounce((e) => {
        const modelInput = e.target.closest('[data-model]');
        if (modelInput) {
            const component = modelInput.closest('[data-component]');
            if (component) {
                syncModel(component);
            }
        }
    }, 300));

    // 6. Lazy initialization on startup
    initLazyComponents(document.body);
});

// Debounce helper to prevent spamming server on typing
function debounce(func, wait) {
    let timeout;
    return (...args) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => func(...args), wait);
    };
}

// Fetch a raw procedural server-driven SPA page
async function fetchPage(url) {
    const res = await fetch(url, { headers: { 'X-SPA': 'true' } });
    if (!res.ok) throw new Error('Network error');
    
    const redirectUrl = res.headers.get('X-SPA-Redirect');
    const layout = res.headers.get('X-SPA-Layout');
    const title = res.headers.get('X-SPA-Title');
    
    return { html: await res.text(), layout, redirectUrl, title };
}

// SPA Page Navigation
async function navigate(url, pushState = true) {
    toggleGlobalLoading(true);
    let html = '';
    let redirectUrl = null;
    try {
        const data = await fetchPage(url);
        redirectUrl = data.redirectUrl;
        
        if (redirectUrl) {
            // Transparently follow server redirect
            return navigate(redirectUrl, true);
        }
        
        if (window.currentLayout && window.currentLayout !== data.layout) {
            // If the procedural layout requested by the new page is different, force a hard reload
            window.location = url;
            return;
        }
        window.currentLayout = data.layout;
        html = data.html;
        if (data.title) {
            document.title = decodeURIComponent(data.title);
        }
    } catch (err) {
        window.location = url; // fallback native page load
        return;
    }
    
    document.querySelector('#spa-root').innerHTML = html;
    
    // Evaluate Javascript appended by dynamic SPA blocks natively!
    const scripts = document.querySelector('#spa-root').querySelectorAll('script');
    scripts.forEach(oldScript => {
        const newScript = document.createElement('script');
        Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
        newScript.text = oldScript.innerText;
        oldScript.parentNode.replaceChild(newScript, oldScript);
    });
    
    if (pushState) {
        window.history.pushState({ url }, '', url);
    }
    
    // Scan new content for lazy components
    initLazyComponents(document.querySelector('#spa-root'));
    toggleGlobalLoading(false);
}

// Visual feedback for page transitions
let progressInterval;
function toggleGlobalLoading(isLoading) {
    const bar = document.getElementById('spa-progress');
    const spinner = document.getElementById('spa-spinner');
    if (!bar || !spinner) return;

    if (isLoading) {
        spinner.style.display = 'block';
        bar.style.opacity = '1';
        bar.style.transition = 'none';
        bar.style.transform = 'translateX(-100%)';
        // Force reflow
        void bar.offsetWidth;
        bar.style.transition = 'transform 0.2s ease';
        
        let progress = -100;
        clearInterval(progressInterval);
        progressInterval = setInterval(() => {
            progress += (0 - progress) * 0.1; // approach 0 asymptotically
            if (progress > -5) progress = -5; // max 95% width until finished
            bar.style.transform = `translateX(${progress}%)`;
        }, 100);
    } else {
        clearInterval(progressInterval);
        bar.style.transform = `translateX(0%)`;
        setTimeout(() => {
            bar.style.opacity = '0';
            spinner.style.display = 'none';
        }, 300); // fade out duration
    }
}

// Extract component details from data attributes
function getComponentData(componentEl) {
    const name = componentEl.getAttribute('data-component');
    const stateStr = componentEl.getAttribute('data-state');
    const state = JSON.parse(stateStr || '{}');
    return { name, state };
}

// Interact with a procedural component backend
async function triggerAction(componentEl, action, argsStr = "[]") {
    // Add loading class so css spinner shows
    componentEl.classList.add('active-loader');
    
    const { name, state } = getComponentData(componentEl);
    let args = [];
    try {
        args = argsStr ? JSON.parse(argsStr) : [];
        if (!Array.isArray(args)) args = [args];
    } catch(e) { console.error('Invalid args format, must be JSON array'); }
    
    // Aggregate model changes from inputs inside this component
    const model = {};
    componentEl.querySelectorAll('[data-model]').forEach(input => {
        if (input.type === 'checkbox') {
            model[input.getAttribute('data-model')] = input.checked;
        } else {
            model[input.getAttribute('data-model')] = input.value;
        }
    });

    try {
        const res = await fetch(window.location.pathname, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-SPA-Action': 'true'
            },
            body: JSON.stringify({ component: name, state, action, args, model })
        });
        
        if (res.ok) {
            const newHtml = await res.text();
            
            // Employ DOM Diffing to preserve input focus / cursor state
            const tmp = document.createElement('div');
            tmp.innerHTML = newHtml;
            const newNode = tmp.firstElementChild;
            
            if (newNode) {
                diffDOM(componentEl, newNode);
                // Scan for new lazy nodes inside the DOM area
                initLazyComponents(componentEl);
            }
        } else {
            componentEl.classList.remove('active-loader');
        }
    } catch (err) {
        console.error('Component action failed:', err);
        componentEl.classList.remove('active-loader');
    }
}

// ---------------- DOM DIFFING ENGINE ----------------
function preserveInput(oldNode, newNode) {
    if ((oldNode.tagName === "INPUT" || oldNode.tagName === "TEXTAREA") && newNode.tagName === oldNode.tagName) {
        // Prevent overwriting value if user is actively typing, except if explicitly bound via data-model
        // For standard inputs, morph the value.
        newNode.value = oldNode.value;
        if (oldNode.type === 'checkbox' || oldNode.type === 'radio') {
            newNode.checked = oldNode.checked;
        }
        if (oldNode.selectionStart !== undefined && oldNode.type !== 'checkbox' && oldNode.type !== 'radio') {
            try { newNode.setSelectionRange(oldNode.selectionStart, oldNode.selectionEnd); } catch(e){}
        }
    }
}

function diffDOM(oldNode, newNode) {
    if (!oldNode || !newNode) return;
    
    // Text node update
    if (oldNode.nodeType === Node.TEXT_NODE && newNode.nodeType === Node.TEXT_NODE) {
        if (oldNode.textContent !== newNode.textContent) {
            oldNode.textContent = newNode.textContent;
        }
        return;
    }
    
    // Element attributes update
    if (oldNode.nodeType === Node.ELEMENT_NODE && newNode.nodeType === Node.ELEMENT_NODE) {
        Array.from(newNode.attributes).forEach((attr) => {
            if (oldNode.getAttribute(attr.name) !== attr.value) {
                oldNode.setAttribute(attr.name, attr.value);
            }
        });
        Array.from(oldNode.attributes).forEach((attr) => {
            if (!newNode.hasAttribute(attr.name)) oldNode.removeAttribute(attr.name);
        });
    }

    // Children depth-first diffing
    const oldChildren = Array.from(oldNode.childNodes);
    const newChildren = Array.from(newNode.childNodes);
    const max = Math.max(oldChildren.length, newChildren.length);

    for (let i = 0; i < max; i++) {
        if (!oldChildren[i] && newChildren[i]) {
            oldNode.appendChild(newChildren[i].cloneNode(true));
        } else if (oldChildren[i] && !newChildren[i]) {
            oldNode.removeChild(oldChildren[i]);
        } else if (oldChildren[i] && newChildren[i]) {
            preserveInput(oldChildren[i], newChildren[i]);
            diffDOM(oldChildren[i], newChildren[i]);
        }
    }
}
// ----------------------------------------------------

// Synchronize state back to the server without a specific named action
async function syncModel(componentEl) {
    await triggerAction(componentEl, null, null);
    
    // Optionally restore focus on the changed input after DOM replacement
    // To implement perfectly, you would need morphdom to preserve input cursor focus.
}

// Lazy load skeleton components
function initLazyComponents(container) {
    const nodes = container.querySelectorAll('[data-lazy]');
    nodes.forEach(el => {
        if (!el.hasAttribute('data-lazy-loaded')) {
            el.setAttribute('data-lazy-loaded', 'true');
            // Trigger an internal init action on the component to fetch real content
            triggerAction(el, 'init');
        }
    });
}
