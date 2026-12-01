(() => {
    const forms = document.querySelectorAll('form[data-live-filter][data-live-target]');
    if (!forms.length) return;

    forms.forEach(form => {
        const target = document.querySelector(form.dataset.liveTarget);
        if (!target) return;

        let debounceTimer;
        let activeController = null;
        const status = document.createElement('div');
        status.className = 'live-filter-status text-muted small mt-2';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        form.insertAdjacentElement('afterend', status);

        const currentQuery = () => {
            const url = new URL(form.action || window.location.href, window.location.origin);
            url.search = '';
            const values = new FormData(form);
            for (const [key, value] of values.entries()) {
                if (typeof value === 'string' && value.trim() !== '') url.searchParams.append(key, value);
            }
            url.searchParams.delete('page');
            return url;
        };

        const syncForm = url => {
            const params = new URL(url, window.location.origin).searchParams;
            form.querySelectorAll('[name]').forEach(control => {
                if (control.type === 'submit' || control.type === 'button' || control.type === 'hidden') return;
                if (control.type === 'checkbox' || control.type === 'radio') {
                    control.checked = params.getAll(control.name).includes(control.value);
                } else if (params.has(control.name)) {
                    control.value = params.get(control.name);
                } else if (control.tagName !== 'BUTTON') {
                    control.value = '';
                }
            });
        };

        const load = async (url, historyMode = 'replace') => {
            activeController?.abort();
            const controller = new AbortController();
            activeController = controller;
            target.setAttribute('aria-busy', 'true');
            target.classList.add('live-filter-loading');
            target.style.transition = 'opacity 150ms ease';
            target.style.opacity = '0.48';
            target.style.pointerEvents = 'none';
            status.textContent = 'جارٍ تحديث النتائج…';

            try {
                const response = await fetch(url, {
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    signal: controller.signal
                });
                if (!response.ok) throw new Error('تعذر تحميل النتائج');

                const html = await response.text();
                const parsed = new DOMParser().parseFromString(html, 'text/html');
                const nextTarget = parsed.querySelector(form.dataset.liveTarget);
                if (!nextTarget) throw new Error('لم يتم العثور على قائمة النتائج');

                target.innerHTML = nextTarget.innerHTML;
                if (historyMode === 'push') window.history.pushState({}, '', url);
                else window.history.replaceState({}, '', url);
                status.textContent = 'تم تحديث النتائج';
            } catch (error) {
                if (error.name !== 'AbortError') status.textContent = 'تعذر تحديث النتائج. أعد المحاولة.';
            } finally {
                if (!controller.signal.aborted && activeController === controller) {
                    target.setAttribute('aria-busy', 'false');
                    target.classList.remove('live-filter-loading');
                    target.style.opacity = '';
                    target.style.pointerEvents = '';
                }
            }
        };

        const queueSearch = () => {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(() => load(currentQuery().toString()), 320);
        };

        form.addEventListener('submit', event => {
            event.preventDefault();
            window.clearTimeout(debounceTimer);
            load(currentQuery().toString());
        });
        form.addEventListener('input', event => {
            if (event.target.matches('input[type="text"], input[type="search"]')) queueSearch();
        });
        form.addEventListener('change', event => {
            if (event.target.matches('select, input[type="date"], input[type="number"]')) queueSearch();
        });

        target.addEventListener('click', event => {
            const link = event.target.closest('.pagination a');
            if (!link || !target.contains(link)) return;
            event.preventDefault();
            syncForm(link.href);
            load(link.href, 'push');
        });

        window.addEventListener('popstate', () => {
            syncForm(window.location.href);
            load(window.location.href, 'none');
        });
    });
})();
