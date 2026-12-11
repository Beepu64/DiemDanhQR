const authContext = document.querySelector('meta[name="app-auth-context"]')?.content;

if (authContext) {
    function withAuthContext(value) {
        const url = new URL(value, window.location.href);
        if (url.origin === window.location.origin) {
            url.searchParams.set('auth_context', authContext);
        }
        return url;
    }

    function applyAuthContextToPage() {
        const currentUrl = withAuthContext(window.location.href);
        if (currentUrl.href !== window.location.href) {
            window.history.replaceState(null, '', currentUrl);
        }

        document.querySelectorAll('a[href]').forEach((link) => {
            link.href = withAuthContext(link.href).href;
        });

        document.querySelectorAll('form').forEach((form) => {
            const actionAttribute = form.getAttribute('action');
            const actionUrl = withAuthContext(actionAttribute || window.location.href);
            if (actionUrl.origin === window.location.origin) {
                form.action = actionUrl.href;
                if (!form.querySelector('input[name="auth_context"]')) {
                    const contextInput = document.createElement('input');
                    contextInput.type = 'hidden';
                    contextInput.name = 'auth_context';
                    contextInput.value = authContext;
                    form.append(contextInput);
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyAuthContextToPage, {once: true});
    } else {
        applyAuthContextToPage();
    }

    const originalFetch = window.fetch.bind(window);
    window.fetch = (input, init = {}) => {
        const target = input instanceof Request ? input.url : input;
        const targetUrl = new URL(target, window.location.href);
        if (targetUrl.origin !== window.location.origin) {
            return originalFetch(input, init);
        }
        const headers = new Headers(init.headers || (input instanceof Request ? input.headers : undefined));
        headers.set('X-Auth-Context', authContext);
        return originalFetch(input, {...init, headers});
    };
}
