/**
 * DMS Global Dynamic Search, Filter, and Sorting Handler
 * Provides seamless zero-reload dynamic updates across all listings.
 */
(function () {
    let currentController = null;
    let debounceTimer = null;

    function getContainer(target) {
        if (target) {
            const explicit = target.closest('[data-dynamic-container]') || target.closest('#listing-container');
            if (explicit) return explicit;
        }
        return document.querySelector('[data-dynamic-container]') || document.querySelector('#listing-container');
    }

    function buildUrlWithParams(container, overrides = {}) {
        const url = new URL(window.location.href);

        // Gather all dynamic inputs within or associated with the container
        const searchInput = container.querySelector('[data-dynamic-search]');
        if (searchInput) {
            const val = searchInput.value.trim();
            const name = searchInput.getAttribute('name') || 'search';
            if (val) {
                url.searchParams.set(name, val);
            } else {
                url.searchParams.delete(name);
                // Also clean up alternative name if present
                if (name === 'search') url.searchParams.delete('q');
                if (name === 'q') url.searchParams.delete('search');
            }
        }

        const filterInputs = container.querySelectorAll('[data-dynamic-filter]');

        // Reset array checkbox params once before appending checked values.
        filterInputs.forEach(input => {
            const name = input.getAttribute('name');
            if (input.type === 'checkbox' && name && name.endsWith('[]')) {
                const baseName = name.slice(0, -2);
                url.searchParams.delete(name);
                url.searchParams.delete(baseName);
                url.searchParams.delete(`${baseName}[]`);
            }
        });

        filterInputs.forEach(input => {
            const name = input.getAttribute('name');
            if (!name) return;

            if (input.type === 'checkbox') {
                if (!input.checked) {
                    if (!name.endsWith('[]')) {
                        url.searchParams.delete(name);
                    }
                    return;
                }
                if (name.endsWith('[]')) {
                    url.searchParams.append(name, input.value);
                } else {
                    url.searchParams.set(name, input.value);
                }
                return;
            }

            // Multi-select filters must append every selected value.
            if (input.tagName === 'SELECT' && input.multiple) {
                const baseName = name.endsWith('[]') ? name.slice(0, -2) : name;
                url.searchParams.delete(name);
                url.searchParams.delete(baseName);
                url.searchParams.delete(`${baseName}[]`);
                Array.from(input.selectedOptions).forEach(opt => {
                    if (opt.value !== '') {
                        url.searchParams.append(`${baseName}[]`, opt.value);
                    }
                });
                return;
            }

            const val = input.value;
            if (val !== '' && val !== null && val !== undefined) {
                url.searchParams.set(name, val);
            } else {
                url.searchParams.delete(name);
            }
        });

        // Attendance KPI Type replaced legacy ?status= — drop stale status when kpi_type is managed.
        if (container.querySelector('[name="kpi_type"]')) {
            url.searchParams.delete('status');
            if (!url.searchParams.get('kpi_type')) {
                url.searchParams.delete('kpi_type');
            }
        }

        // Apply explicit overrides
        Object.keys(overrides).forEach(key => {
            const val = overrides[key];
            if (val === null || val === undefined || val === '') {
                url.searchParams.delete(key);
            } else {
                url.searchParams.set(key, val);
            }
        });

        return url.toString();
    }

    async function fetchAndSwap(targetUrl, pushState = false, container = null) {
        const targetContainer = container || getContainer();
        if (!targetContainer) return;

        // Cancel any pending request
        if (currentController) {
            currentController.abort();
        }
        currentController = new AbortController();

        try {
            const res = await fetch(targetUrl, {
                signal: currentController.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-DMS-Dynamic': '1',
                },
            });

            if (!res.ok) {
                window.location.href = targetUrl;
                return;
            }

            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const containerId = targetContainer.id;
            let newContainer = null;

            if (containerId) {
                newContainer = doc.getElementById(containerId);
            }
            if (!newContainer) {
                newContainer = doc.querySelector('[data-dynamic-container]');
            }

            if (newContainer) {
                // Preserve active search input focus and cursor position if user is typing
                const activeEl = document.activeElement;
                const wasSearchFocused = activeEl && activeEl.hasAttribute('data-dynamic-search');
                const cursorStart = wasSearchFocused ? activeEl.selectionStart : null;
                const cursorEnd = wasSearchFocused ? activeEl.selectionEnd : null;

                targetContainer.innerHTML = newContainer.innerHTML;

                // Re-sync attributes
                Array.from(newContainer.attributes).forEach(attr => {
                    targetContainer.setAttribute(attr.name, attr.value);
                });

                // Re-init Alpine on swapped markup so search/toolbar/row actions keep working.
                if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                    try {
                        window.Alpine.initTree(targetContainer);
                    } catch (e) {
                        console.warn('Alpine re-init after dynamic table swap failed', e);
                    }
                }

                let historyUrl = targetUrl;
                try {
                    const historyUrlObj = new URL(targetUrl, window.location.origin);
                    if (historyUrlObj.searchParams.has('reset_filters')) {
                        historyUrlObj.searchParams.delete('reset_filters');
                        historyUrl = historyUrlObj.pathname + (historyUrlObj.searchParams.toString() ? '?' + historyUrlObj.searchParams.toString() : '') + historyUrlObj.hash;
                    }
                } catch (err) {
                    // keep targetUrl
                }

                if (pushState) {
                    window.history.pushState(null, '', historyUrl);
                } else {
                    window.history.replaceState(null, '', historyUrl);
                }

                // If user was typing in the search box, restore focus
                if (wasSearchFocused) {
                    const restoredInput = targetContainer.querySelector('[data-dynamic-search]');
                    if (restoredInput) {
                        restoredInput.focus();
                        if (cursorStart !== null && cursorEnd !== null) {
                            restoredInput.setSelectionRange(cursorStart, cursorEnd);
                        }
                    }
                }
            } else {
                // Fallback to normal navigation if structure differs
                window.location.href = targetUrl;
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error('Dynamic table update failed:', err);
            }
        } finally {
            currentController = null;
        }
    }

    function runSearch(input) {
        const container = getContainer(input);
        if (!container) return;

        clearTimeout(debounceTimer);
        const newUrl = buildUrlWithParams(container, { page: null });
        fetchAndSwap(newUrl, false, container);
    }

    // Search runs when the user presses Enter, not on every keystroke.
    document.addEventListener('keydown', function (e) {
        const input = e.target.closest('[data-dynamic-search]');
        if (!input || e.key !== 'Enter') return;

        e.preventDefault();
        runSearch(input);
    });

    document.addEventListener('dms:search', function (e) {
        const input = e.target.closest ? e.target.closest('[data-dynamic-search]') : null;
        if (!input) return;
        runSearch(input);
    });

    // Instant filter select / date changes
    document.addEventListener('change', function (e) {
        const filter = e.target.closest('[data-dynamic-filter]');
        if (!filter) return;

        const container = getContainer(filter);
        if (!container) return;

        const newUrl = buildUrlWithParams(container, { page: null });
        fetchAndSwap(newUrl, false, container);
    });

    // Intercept clicks on sort headers, apply/reset links, and pagination links
    document.addEventListener('click', function (e) {
        // Attendance KPI cards (Total Records clears kpi_type; others set it)
        const kpiCard = e.target.closest('[data-kpi-filter]');
        if (kpiCard) {
            const container = getContainer(kpiCard);
            if (container) {
                e.preventDefault();
                const kpi = kpiCard.getAttribute('data-kpi-filter');
                const overrides = { page: null, status: null };
                if (!kpi || kpi === 'all') {
                    overrides.kpi_type = null;
                } else {
                    overrides.kpi_type = kpi;
                }
                const newUrl = buildUrlWithParams(container, overrides);
                fetchAndSwap(newUrl, false, container);
                return;
            }
        }

        // Apply filters / search (parties-style toolbar)
        const applyBtn = e.target.closest('[data-apply-filters]');
        if (applyBtn) {
            e.preventDefault();
            const container = getContainer(applyBtn);
            if (!container) return;
            const newUrl = buildUrlWithParams(container, { page: null });
            fetchAndSwap(newUrl, false, container);
            return;
        }

        // Sort headers
        const sortLink = e.target.closest('[data-sort-link]');
        if (sortLink) {
            const container = getContainer(sortLink);
            // Report pages (and any view without a dynamic listing container) must
            // do a normal navigation — otherwise preventDefault leaves sorting dead.
            if (!container) {
                return;
            }
            e.preventDefault();
            fetchAndSwap(sortLink.href, false, container);
            return;
        }

        // Reset filter button — always clear persisted listing filters
        const resetLink = e.target.closest('[data-reset-filters]');
        if (resetLink) {
            e.preventDefault();
            const container = getContainer(resetLink);
            const resetUrl = new URL(resetLink.href, window.location.origin);
            const keepTab = resetUrl.searchParams.get('tab');
            resetUrl.search = '';
            if (keepTab) {
                resetUrl.searchParams.set('tab', keepTab);
            }
            resetUrl.searchParams.set('reset_filters', '1');
            fetchAndSwap(resetUrl.toString(), false, container);
            return;
        }

        // Clear party filter button
        const clearPartyBtn = e.target.closest('[data-clear-party-filter]');
        if (clearPartyBtn) {
            e.preventDefault();
            const container = getContainer(clearPartyBtn);
            if (container) {
                const partyInput = container.querySelector('input[name="party_id"]');
                if (partyInput) partyInput.value = '';

                const searchInput = container.querySelector('[data-dynamic-search]');
                if (searchInput) {
                    searchInput.value = '';
                    searchInput.dispatchEvent(new Event('input', { bubbles: true }));
                }

                const url = new URL(window.location.href);
                url.searchParams.delete('party_id');
                url.searchParams.delete('search');
                url.searchParams.delete('q');
                url.searchParams.delete('page');

                fetchAndSwap(url.toString(), false, container);
            }
            return;
        }

        // Pagination links
        const paginationLink = e.target.closest('.pagination a') || e.target.closest('[rel="prev"]') || e.target.closest('[rel="next"]');
        if (paginationLink) {
            const container = getContainer(paginationLink);
            if (container) {
                e.preventDefault();
                fetchAndSwap(paginationLink.href, true, container);
            }
        }
    });

    // Handle browser forward / back navigation
    window.addEventListener('popstate', function () {
        const container = getContainer();
        if (container) {
            fetchAndSwap(window.location.href, false, container);
        }
    });

    // Expose global controller
    window.DmsDynamicTables = {
        getContainer,
        buildUrlWithParams,
        fetchAndSwap,
        runSearch,
    };
})();

