(() => {
    const typeOrder = ['projects', 'users', 'materials'];
    const prefixScopes = { p: 'projects', u: 'users', m: 'materials' };

    function currentScopeForQuery(query, selectedScope) {
        const match = query.trim().match(/^([pum]):\s*/i);
        return match ? prefixScopes[match[1].toLowerCase()] : selectedScope;
    }

    function appendText(parent, tagName, className, value) {
        const element = document.createElement(tagName);
        if (className) element.className = className;
        element.textContent = value || '';
        parent.appendChild(element);
        return element;
    }

    function initializeSearch(form) {
        const root = form.querySelector('.global-search-root');
        const input = form.querySelector('[data-global-search-input]');
        const typeInput = form.querySelector('[data-global-search-type]');
        const popover = form.querySelector('[data-global-search-popover]');
        const resultsElement = form.querySelector('[data-global-search-results]');
        const fullResultsLink = form.querySelector('[data-global-search-full-results]');
        const scopeButtons = Array.from(form.querySelectorAll('[data-search-scope]'));
        const defaultScope = form.dataset.defaultScope || 'all';
        let selectedScope = ['all', ...typeOrder].includes(typeInput.value)
            ? typeInput.value
            : defaultScope;
        let debounceTimer;
        let activeRequest;

        const setExpanded = (expanded) => {
            popover.classList.toggle('d-none', !expanded);
            input.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        };

        const selectScope = (scope) => {
            selectedScope = scope;
            typeInput.value = scope;
            scopeButtons.forEach((button) => {
                const isSelected = button.dataset.searchScope === scope;
                button.classList.toggle('active', isSelected);
                button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            });
        };

        const updateFullResultsLink = (scope) => {
            const url = new URL(form.dataset.resultsUrl, window.location.origin);
            const query = input.value.trim();
            if (query) url.searchParams.set('q', query);
            url.searchParams.set('type', scope);
            fullResultsLink.href = `${url.pathname}${url.search}`;
        };

        const renderResults = (payload, query) => {
            resultsElement.replaceChildren();
            const scope = payload.scope || selectedScope;
            selectScope(scope);
            updateFullResultsLink(scope);

            const types = scope === 'all' ? typeOrder : [scope];
            let resultCount = 0;

            types.forEach((type) => {
                const rows = payload.results?.[type] || [];
                if (!rows.length) return;

                resultCount += rows.length;
                const section = document.createElement('section');
                section.className = 'mb-2';
                appendText(section, 'h3', 'small text-muted fw-semibold mb-1', root.dataset[`type${type[0].toUpperCase()}${type.slice(1)}`]);

                rows.forEach((result) => {
                    const item = document.createElement('a');
                    item.className = 'list-group-item list-group-item-action px-2 py-2';
                    item.href = result.open_url || fullResultsLink.href;
                    item.setAttribute('role', 'option');
                    item.tabIndex = 0;

                    const heading = document.createElement('div');
                    heading.className = 'd-flex justify-content-between align-items-start gap-2';
                    appendText(heading, 'span', 'fw-semibold text-body', result.title);
                    appendText(heading, 'span', 'badge bg-secondary flex-shrink-0', result.type_label);
                    item.appendChild(heading);

                    if (result.subtitle) {
                        appendText(item, 'span', 'd-block small text-muted', result.subtitle);
                    }
                    if (result.snippet) {
                        appendText(item, 'span', 'd-block small text-body-secondary', result.snippet);
                    }

                    section.appendChild(item);
                });

                resultsElement.appendChild(section);
            });

            if (!resultCount) {
                appendText(
                    resultsElement,
                    'p',
                    'list-group-item small text-muted mb-0',
                    query ? root.dataset.emptyText : root.dataset.typeToSearch
                );
            }
        };

        const showMessage = (message) => {
            resultsElement.replaceChildren();
            appendText(resultsElement, 'p', 'list-group-item small text-muted mb-0', message);
            updateFullResultsLink(selectedScope);
        };

        const fetchSuggestions = async () => {
            const query = input.value.trim();
            const scope = currentScopeForQuery(query, selectedScope);
            selectScope(scope);
            updateFullResultsLink(scope);

            if (query.length > 0 && query.length < 2) {
                showMessage(root.dataset.minQuery);
                return;
            }

            if (activeRequest) activeRequest.abort();
            activeRequest = new AbortController();

            const url = new URL(form.dataset.suggestionsUrl, window.location.origin);
            if (query) url.searchParams.set('q', query);
            url.searchParams.set('scope', scope);
            setExpanded(true);
            showMessage(root.dataset.loadingText);

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: activeRequest.signal,
                });
                if (!response.ok) {
                    throw new Error(`Suggestion request failed with status ${response.status}`);
                }

                renderResults(await response.json(), query);
            } catch (error) {
                if (error.name === 'AbortError') return;
                showMessage(root.dataset.errorText);
                console.error(error);
            }
        };

        selectScope(selectedScope);
        updateFullResultsLink(selectedScope);

        input.addEventListener('focus', () => {
            setExpanded(true);
            if (input.value.trim()) fetchSuggestions();
            else showMessage(root.dataset.typeToSearch);
        });

        input.addEventListener('input', () => {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(fetchSuggestions, 180);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                const firstResult = resultsElement.querySelector('[role="option"]');
                if (firstResult) {
                    event.preventDefault();
                    firstResult.focus();
                }
            } else if (event.key === 'Escape') {
                setExpanded(false);
            }
        });

        scopeButtons.forEach((button) => {
            button.addEventListener('click', () => {
                selectScope(button.dataset.searchScope);
                fetchSuggestions();
                input.focus();
            });
        });

        form.addEventListener('submit', () => {
            typeInput.value = currentScopeForQuery(input.value, selectedScope);
        });

        document.addEventListener('click', (event) => {
            if (!root.contains(event.target) && !event.target.closest('#mobileSearchToggle')) {
                setExpanded(false);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.global-search-form').forEach(initializeSearch);
    });
})();
