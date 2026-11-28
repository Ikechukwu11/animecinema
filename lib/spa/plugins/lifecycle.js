
export default {
    install() {
        // Initial layout
        window.currentLayout = 'app';

        // Initial lazy load
        initLazyComponents(document.body);
    }
};