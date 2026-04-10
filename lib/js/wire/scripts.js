/**
 * Wire Script Re-injection Engine
 * Extracts and re-executes page-specific JS fromFragments.
 */
export function initScripts(Wire) {
    Wire.reinjectScripts = (container) => {
        const scripts = container.querySelectorAll('script');
        scripts.forEach(oldScript => {
            // CRITICAL: Skip already processed scripts to prevent infinite loops or 
            // multiple event listener attachments if a script is in the body.
            if (oldScript.hasAttribute('data-wire-injected')) return;

            const newScript = document.createElement('script');
            
            // 1. Copy all attributes
            Array.from(oldScript.attributes).forEach(attr => 
                newScript.setAttribute(attr.name, attr.value)
            );
            
            // 2. Handle external vs inline content
            if (oldScript.src) {
                newScript.src = oldScript.src;
            } else {
                newScript.textContent = oldScript.textContent;
            }
            
            // 3. Mark script for re-injection
            newScript.setAttribute('data-wire-injected', 'true');
            
            // 4. Swap and Re-execute
            oldScript.parentNode.replaceChild(newScript, oldScript);
        });
    };
}
