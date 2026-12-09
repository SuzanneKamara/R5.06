document.querySelectorAll('[data-site-search]').forEach((form) => {
    const input = form.querySelector('input[name="q"]');
    const wrapper = form.closest('.site-search-wrap');
    const panel = wrapper?.querySelector('[data-search-suggestions]');
    const results = panel?.querySelector('[data-search-results]');
    const status = panel?.querySelector('[data-search-status]');

    if (!(input instanceof HTMLInputElement) || !(panel instanceof HTMLElement) || !(results instanceof HTMLElement)) {
        return;
    }

    let timer;
    let controller;

    const closePanel = () => {
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    };

    const showStatus = (message) => {
        if (!(status instanceof HTMLElement)) {
            return;
        }

        status.textContent = message;
        status.hidden = '' === message;
        panel.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    const makeSuggestion = (item) => {
        const link = document.createElement('a');
        link.className = 'search-suggestion';
        link.href = item.url;

        const image = document.createElement('img');
        image.src = item.avatar;
        image.alt = '';

        const copy = document.createElement('span');
        copy.className = 'search-suggestion-copy';
        const label = document.createElement('strong');
        label.textContent = item.label;
        const detail = document.createElement('span');
        detail.textContent = item.detail;

        copy.append(label, detail);
        link.append(image, copy);
        return link;
    };

    const appendGroup = (title, items) => {
        if (items.length === 0) {
            return;
        }

        const group = document.createElement('section');
        group.className = 'search-suggestion-group';
        const heading = document.createElement('h2');
        heading.className = 'search-suggestion-heading';
        heading.textContent = title;
        group.append(heading);
        items.forEach((item) => group.append(makeSuggestion(item)));
        results.append(group);
    };

    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        controller?.abort();

        const query = input.value.trim();
        if (query.length < 2) {
            results.replaceChildren();
            closePanel();
            return;
        }

        timer = window.setTimeout(async () => {
            controller = new AbortController();
            const url = new URL(form.dataset.suggestionsUrl, window.location.origin);
            url.searchParams.set('q', query);

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: controller.signal,
                });
                if (!response.ok) {
                    throw new Error(`Suggestion request failed: ${response.status}`);
                }

                const data = await response.json();
                results.replaceChildren();
                appendGroup('Utilisateurs', Array.isArray(data.users) ? data.users : []);
                appendGroup('Wishlists', Array.isArray(data.wishlists) ? data.wishlists : []);

                if (results.childElementCount === 0) {
                    showStatus('Aucun résultat pour cette recherche.');
                    return;
                }

                if (status instanceof HTMLElement) {
                    status.hidden = true;
                    status.textContent = '';
                }
                panel.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            } catch (error) {
                if (error instanceof DOMException && 'AbortError' === error.name) {
                    return;
                }
                showStatus('La recherche est momentanément indisponible.');
            }
        }, 180);
    });

    input.addEventListener('focus', () => {
        if (input.value.trim().length >= 2 && results.childElementCount > 0) {
            panel.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }
    });

    input.addEventListener('keydown', (event) => {
        if ('Escape' === event.key) {
            closePanel();
        }
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !wrapper?.contains(event.target)) {
            closePanel();
        }
    });
});
