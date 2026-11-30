/* مستندات اپ ساز وردپرس | تعاملات سمت کاربر */

(function () {
    'use strict';

    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('drawerOverlay');
    var menuToggle = document.getElementById('menuToggle');
    var drawerClose = document.getElementById('drawerClose');
    var searchBox = document.getElementById('searchBox');
    var searchInput = document.getElementById('searchInput');
    var searchResults = document.getElementById('searchResults');
    var headerSearchButton = document.getElementById('headerSearchButton');
    var mobileSearchButton = document.getElementById('mobileSearchButton');
    var searchModal = document.getElementById('searchModal');
    var searchModalClose = document.getElementById('searchModalClose');
    var lastSearchTrigger = null;
    var mobileQuery = window.matchMedia('(max-width: 1023px)');
    var lastFocused = null;

    function isVisible(element) {
        return element && element.getClientRects().length > 0;
    }

    function isDrawerOpen() {
        return sidebar && sidebar.classList.contains('open');
    }

    function isSearchModalOpen() {
        return searchModal && !searchModal.hidden;
    }

    var searchDigitMap = {
        '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4',
        '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9',
        '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4',
        '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9',
        'ي': 'ی', 'ك': 'ک'
    };

    // کلید مقایسهٔ متن؛ همان قاعدهای که در سرور (DocsController::matchKey و
    // Persian::searchKey) استفاده میشود. یکی را تغییر دادید، دیگری را هم بهروز کنید.
    function normalizeSearchText(text) {
        return (text || '')
            .replace(/[۰-۹٠-٩يك]/g, function (character) {
                return searchDigitMap[character];
            })
            .replace(/[\u200b-\u200f\u202a-\u202e]/g, '')
            .replace(/\s+/g, ' ')
            .trim()
            .toLowerCase();
    }

    function openSearchModal(trigger) {
        if (!searchModal || !searchInput) return;

        lastSearchTrigger = trigger || document.activeElement;
        if (isDrawerOpen()) closeDrawer(false);
        searchModal.hidden = false;

        window.requestAnimationFrame(function () {
            searchInput.focus();
            searchInput.select();
        });
    }

    function closeSearchModal(restoreFocus) {
        if (!searchModal || searchModal.hidden) return;

        searchModal.hidden = true;
        hideResults();

        if (restoreFocus !== false) {
            if (isVisible(lastSearchTrigger)) {
                lastSearchTrigger.focus();
            } else if (isVisible(headerSearchButton)) {
                headerSearchButton.focus();
            } else if (isVisible(mobileSearchButton)) {
                mobileSearchButton.focus();
            } else if (menuToggle) {
                menuToggle.focus();
            }
        }
    }

    if (headerSearchButton) {
        headerSearchButton.addEventListener('click', function () {
            openSearchModal(this);
        });
    }

    if (mobileSearchButton) {
        mobileSearchButton.addEventListener('click', function () {
            openSearchModal(this);
        });
    }

    if (searchModalClose) {
        searchModalClose.addEventListener('click', function () {
            closeSearchModal(true);
        });
    }

    if (searchModal) {
        searchModal.addEventListener('click', function (event) {
            if (event.target === searchModal) closeSearchModal(true);
        });
    }

    function openDrawer() {
        if (!sidebar || !mobileQuery.matches) return;

        lastFocused = document.activeElement;
        sidebar.classList.add('open');
        overlay.classList.add('open');
        overlay.setAttribute('aria-hidden', 'false');
        menuToggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';

        window.requestAnimationFrame(function () {
            if (drawerClose) drawerClose.focus();
        });
    }

    function closeDrawer(restoreFocus) {
        if (!sidebar) return;

        var wasOpen = isDrawerOpen();
        sidebar.classList.remove('open');
        overlay.classList.remove('open');
        overlay.setAttribute('aria-hidden', 'true');
        menuToggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        hideResults();

        if (wasOpen && restoreFocus !== false && lastFocused) {
            lastFocused.focus();
        }
    }

    if (menuToggle) menuToggle.addEventListener('click', openDrawer);
    if (drawerClose) drawerClose.addEventListener('click', function () { closeDrawer(true); });
    if (overlay) overlay.addEventListener('click', function () { closeDrawer(true); });

    if (mobileQuery.addEventListener) {
        mobileQuery.addEventListener('change', function (event) {
            if (!event.matches) closeDrawer(false);
        });
    }

    document.querySelectorAll('.nav-link-sidebar').forEach(function (link) {
        link.addEventListener('click', function () {
            if (mobileQuery.matches) closeDrawer(false);
        });
    });

    function trapFocus(container, event) {
        var focusable = Array.prototype.slice.call(
            container.querySelectorAll('a[href], button:not([disabled]), input:not([disabled])')
        ).filter(isVisible);

        if (!focusable.length) return;

        var first = focusable[0];
        var last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            if (isSearchModalOpen()) {
                closeSearchModal(true);
            } else if (searchResults && !searchResults.hidden) {
                hideResults();
                if (searchInput) searchInput.focus();
            } else if (isDrawerOpen()) {
                closeDrawer(true);
            }
        }

        if (event.key === 'Tab' && isDrawerOpen() && mobileQuery.matches) {
            trapFocus(sidebar, event);
        }

        if (event.key === 'Tab' && isSearchModalOpen()) {
            trapFocus(searchModal, event);
        }
    });

    var debounceTimer = null;
    var activeIndex = -1;
    var requestSequence = 0;
    var abortController = null;

    var fileIconSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-result-icon" aria-hidden="true"><path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/><path d="M14 2v5a1 1 0 0 0 1 1h5"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>';
    var arrowSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-result-arrow" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>';

    function hideResults() {
        if (!searchResults || !searchInput) return;

        searchResults.hidden = true;
        searchInput.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    }

    function showMessage(message) {
        searchResults.replaceChildren();

        var status = document.createElement('div');
        status.className = 'search-result-empty';
        status.textContent = message;
        searchResults.appendChild(status);
        searchResults.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
        activeIndex = -1;
    }

    function fullSearchUrl(query) {
        var url = new URL(searchBox.dataset.searchPage, window.location.href);
        url.searchParams.set('q', query);
        return url.href;
    }

    function resultLinks() {
        if (!searchResults || searchResults.hidden) return [];
        return Array.prototype.slice.call(searchResults.querySelectorAll('a[href]'));
    }

    function setActive(index) {
        var links = resultLinks();
        if (!links.length) {
            activeIndex = -1;
            return;
        }

        if (index < 0) index = links.length - 1;
        if (index >= links.length) index = 0;

        activeIndex = index;

        links.forEach(function (link, i) {
            link.classList.toggle('active', i === activeIndex);
        });

        links[activeIndex].scrollIntoView({ block: 'nearest' });
    }

    function renderResults(items, query) {
        searchResults.replaceChildren();

        if (!items.length) {
            showMessage('نتیجه‌ای پیدا نشد');
            return;
        }

        var list = document.createElement('ul');
        list.className = 'search-results-list';

        items.forEach(function (item) {
            var li = document.createElement('li');
            var link = document.createElement('a');
            link.className = 'search-result-item';
            link.href = item.url;
            link.insertAdjacentHTML('afterbegin', fileIconSvg);

            var body = document.createElement('div');
            body.className = 'search-result-body';

            var top = document.createElement('div');
            top.className = 'search-result-top';

            var title = document.createElement('span');
            title.className = 'search-result-title';
            title.textContent = item.title;

            var group = document.createElement('span');
            group.className = 'search-result-group';
            group.textContent = item.group;

            top.appendChild(title);
            top.insertAdjacentHTML('beforeend', arrowSvg);
            top.appendChild(group);
            body.appendChild(top);

            if (item.snippet) {
                var snippet = document.createElement('p');
                snippet.className = 'search-result-snippet';
                snippet.textContent = item.snippet;
                body.appendChild(snippet);
            }

            var enter = document.createElement('span');
            enter.className = 'search-result-enter';
            enter.setAttribute('aria-hidden', 'true');
            enter.textContent = '↵';

            link.appendChild(body);
            link.appendChild(enter);
            li.appendChild(link);
            list.appendChild(li);
        });

        searchResults.appendChild(list);

        var all = document.createElement('a');
        all.className = 'search-result-all';
        all.href = fullSearchUrl(query);
        all.textContent = 'دیدن همه نتایج';
        searchResults.appendChild(all);

        searchResults.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
        setActive(0);
    }

    function runSearch() {
        var query = searchInput.value.trim();

        if (query.length < 2) {
            if (abortController) abortController.abort();
            hideResults();
            return;
        }

        if (abortController) abortController.abort();
        abortController = new AbortController();

        var sequence = ++requestSequence;
        var url = new URL(searchBox.dataset.searchApi, window.location.href);
        url.searchParams.set('q', query);
        showMessage('در حال جستجو...');

        fetch(url.href, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            signal: abortController.signal
        })
            .then(function (response) {
                if (!response.ok) throw new Error('Search failed');
                return response.json();
            })
            .then(function (data) {
                if (sequence !== requestSequence) return;
                renderResults(Array.isArray(data.results) ? data.results : [], query);
            })
            .catch(function (error) {
                if (error.name === 'AbortError' || sequence !== requestSequence) return;
                showMessage('جستجو انجام نشد. اتصال را بررسی کنید.');
            });
    }

    if (searchInput && searchBox && searchResults) {
        searchInput.addEventListener('input', function () {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(runSearch, 250);
        });

        searchInput.addEventListener('focus', function () {
            if (searchInput.value.trim().length >= 2 && searchResults.hidden) {
                runSearch();
            }
        });

        searchInput.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActive(activeIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(activeIndex - 1);
            } else if (event.key === 'Enter') {
                var links = resultLinks();
                var query = searchInput.value.trim();

                if (activeIndex >= 0 && links[activeIndex]) {
                    event.preventDefault();
                    window.location.href = links[activeIndex].href;
                } else if (query.length >= 2) {
                    event.preventDefault();
                    window.location.href = fullSearchUrl(query);
                }
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            openSearchModal(headerSearchButton || mobileSearchButton || searchInput);
        }
    });

    document.addEventListener('click', function (event) {
        if (searchBox && !searchBox.contains(event.target)) hideResults();
    });

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            var textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();

            try {
                if (document.execCommand('copy')) {
                    resolve();
                } else {
                    reject(new Error('Copy failed'));
                }
            } catch (error) {
                reject(error);
            } finally {
                textarea.remove();
            }
        });
    }

    var copyIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>';

    document.querySelectorAll('.doc-body pre > code').forEach(function (code) {
        var pre = code.parentElement;
        if (pre.parentElement.classList.contains('code-block')) return;

        var block = document.createElement('div');
        block.className = 'code-block';

        var head = document.createElement('div');
        head.className = 'code-block-head';

        var language = document.createElement('span');
        language.className = 'code-lang';
        var match = (code.className || '').match(/language-([\w-]+)/);
        language.textContent = match ? match[1] : 'text';

        var copy = document.createElement('button');
        copy.type = 'button';
        copy.className = 'code-copy';
        copy.innerHTML = copyIcon + '<span>کپی</span>';
        copy.setAttribute('aria-label', 'کپی کردن کد');

        copy.addEventListener('click', function () {
            var label = copy.querySelector('span');

            copyText(code.textContent).then(function () {
                copy.classList.add('copied');
                label.textContent = 'کپی شد';
            }).catch(function () {
                label.textContent = 'کپی نشد';
            }).finally(function () {
                window.setTimeout(function () {
                    copy.classList.remove('copied');
                    label.textContent = 'کپی';
                }, 1600);
            });
        });

        pre.tabIndex = 0;
        head.appendChild(language);
        head.appendChild(copy);
        pre.parentNode.insertBefore(block, pre);
        block.appendChild(head);
        block.appendChild(pre);
    });

    var tocLinks = Array.prototype.slice.call(document.querySelectorAll('.toc-link'));

    if (tocLinks.length) {
        var rafPending = false;
        var clickedLink = null;
        var flashTimer = null;
        var flashTarget = null;

        function applyActive(active) {
            tocLinks.forEach(function (link) {
                var selected = link === active;
                link.classList.toggle('active', selected);
                if (selected) {
                    link.setAttribute('aria-current', 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        function updateActive() {
            rafPending = false;

            if (clickedLink) {
                var clickedTarget = document.getElementById(clickedLink.getAttribute('data-target'));
                if (clickedTarget && clickedTarget.getBoundingClientRect().top > 96) {
                    applyActive(clickedLink);
                    return;
                }
                clickedLink = null;
            }

            var active = tocLinks[0];

            for (var index = 0; index < tocLinks.length; index++) {
                var target = document.getElementById(tocLinks[index].getAttribute('data-target'));
                if (target && target.getBoundingClientRect().top <= 96) {
                    active = tocLinks[index];
                }
            }

            applyActive(active);
        }

        var scrollContainer = document.querySelector('.content-scroll') || window;

        scrollContainer.addEventListener('scroll', function () {
            if (!rafPending) {
                rafPending = true;
                window.requestAnimationFrame(updateActive);
            }
        }, { passive: true });

        tocLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                clickedLink = link;
                applyActive(clickedLink);

                if (flashTimer) {
                    window.clearTimeout(flashTimer);
                }
                if (flashTarget) {
                    flashTarget.classList.remove('toc-flash');
                }

                var target = document.getElementById(link.getAttribute('data-target'));
                if (target) {
                    flashTarget = target;
                    void target.offsetWidth;
                    flashTarget.classList.add('toc-flash');
                    flashTimer = window.setTimeout(function () {
                        flashTarget.classList.remove('toc-flash');
                        flashTarget = null;
                        flashTimer = null;
                    }, 2000);
                }
            });
        });

        updateActive();
    }

    document.querySelectorAll('.toc-top').forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();

            var contentScroller = document.querySelector('.content-scroll');
            if (contentScroller) {
                contentScroller.scrollTo({ top: 0, behavior: 'smooth' });
            }

            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });

    // ---------- پرش و چشمک به محل نتیجهٔ جستجو ----------
    // نتیجههای جستجو با پارامتر hl میآیند تا اینجا نخستین بلوکی که عبارت را در
    // خود دارد پیدا شود، صفحه تا آن اسکرول شود و همان بلوک یک چشمک بزند.
    // روی فهرست تیترها تکیه نمیکند، پس برای هر نتیجهای کار میکند.
    (function initSearchHighlight() {
        var query = new URLSearchParams(window.location.search).get('hl');

        if (!query) return;

        var container = document.querySelector('.doc-body') || document.querySelector('.doc-article');
        if (!container) return;

        var needle = normalizeSearchText(query);
        if (needle.length < 2) return;

        var blocks = container.querySelectorAll(
            'p, li, blockquote, pre, figcaption, h1, h2, h3, h4, td, th, dd, dt, .table-wrap, .doc-video'
        );
        var target = null;

        for (var index = 0; index < blocks.length; index++) {
            var block = blocks[index];

            if (normalizeSearchText(block.textContent).indexOf(needle) === -1) continue;

            // نخستین بلوکِ منطبق در ترتیب سند میماند؛ اگر بلوک بعدی داخلِ همان بلوک
            // باشد (مثل p درون blockquote) به عمیقترین بلوک میرویم تا فقط همان چشمک بزند
            if (target && !target.contains(block)) break;

            target = block;
        }

        if (!target) return;

        var instant = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function bringIntoView(behavior) {
            target.scrollIntoView({ block: 'center', behavior: behavior });
        }

        window.requestAnimationFrame(function () {
            target.classList.add('search-hit');
            bringIntoView(instant ? 'auto' : 'smooth');
        });

        // بار شدن تصاویر میتواند جای بلوک را جابهجا کند؛ یک بار دیگر جای دقیق را میگیریم
        if (document.readyState !== 'complete') {
            window.addEventListener('load', function () {
                bringIntoView('auto');
            }, { once: true });
        }

        window.setTimeout(function () {
            target.classList.remove('search-hit');
        }, 2600);
    })();

    // ---------- منوی دانلود در عرض‌های کوچک ----------
    (function initDownloadMenu() {
        var trigger = document.getElementById('downloadTrigger');
        var menu = document.getElementById('downloadMenu');

        if (!trigger || !menu) {
            return;
        }

        function close() {
            if (menu.hidden) {
                return;
            }

            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }

        trigger.addEventListener('click', function (event) {
            event.stopPropagation();

            var willOpen = menu.hidden;

            menu.hidden = !willOpen;
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (event) {
            if (!menu.hidden && !menu.contains(event.target) && !trigger.contains(event.target)) {
                close();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                close();
            }
        });
    })();

    // ---------- لایت‌باکس تصویرهای محتوا ----------
    (function initImageLightbox() {
        var body = document.querySelector('.doc-body');
        if (!body) return;

        // لایهٔ نمایش یک بار ساخته میشود و باز و بسته شدن با hidden کنترل میشود
        var lightbox = document.createElement('div');
        lightbox.className = 'image-lightbox';
        lightbox.setAttribute('role', 'dialog');
        lightbox.setAttribute('aria-modal', 'true');
        lightbox.setAttribute('aria-label', 'نمایش تصویر در اندازهٔ کامل');
        lightbox.hidden = true;

        var closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'image-lightbox-close';
        closeButton.setAttribute('aria-label', 'بستن نمایش تصویر');
        closeButton.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

        var image = document.createElement('img');
        image.alt = '';

        lightbox.appendChild(closeButton);
        lightbox.appendChild(image);
        document.body.appendChild(lightbox);

        var lastFocused = null;

        function open(src, alt) {
            lastFocused = document.activeElement;
            image.src = src;
            image.alt = alt || '';
            lightbox.hidden = false;
            document.body.style.overflow = 'hidden';

            window.requestAnimationFrame(function () {
                closeButton.focus();
            });
        }

        function close() {
            if (lightbox.hidden) return;

            lightbox.hidden = true;
            image.src = '';
            document.body.style.overflow = '';

            if (isVisible(lastFocused)) lastFocused.focus();
        }

        // لینکهای تصویر که از رندر مارک‌داون میآیند، به جای باز شدن تب تازه لایت‌باکس میشوند
        body.addEventListener('click', function (event) {
            var link = event.target.closest('a.doc-image');
            if (!link) return;

            var img = link.querySelector('img');
            if (!img) return;

            event.preventDefault();
            open(img.currentSrc || img.getAttribute('src'), img.alt);
        });

        closeButton.addEventListener('click', close);
        image.addEventListener('click', close);

        lightbox.addEventListener('click', function (event) {
            if (event.target === lightbox) close();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !lightbox.hidden) close();
        });
    })();

    // ---------- هایلایت دکمهٔ دانلود متناسب با سیستم کاربر ----------
    (function initPlatformHighlight() {
        // آیپد از UA مک استفاده میکند ولی دانلود دسکتاپ ندارد؛ از هایلایت معاف است
        var isIpad = /Mac/i.test(navigator.userAgent) && navigator.maxTouchPoints > 1;
        if (isIpad) return;

        var platform = null;
        if (/Win/i.test(navigator.userAgent)) {
            platform = 'windows';
        } else if (/Mac/i.test(navigator.userAgent)) {
            platform = 'macos';
        } else if (/Linux|X11/i.test(navigator.userAgent) && !/Android/i.test(navigator.userAgent)) {
            platform = 'linux';
        }

        if (!platform) return;

        document.querySelectorAll('[data-platform="' + platform + '"]').forEach(function (element) {
            element.classList.add('current-platform');
        });
    })();

    // ---------- گزارش مشکل در افزونه ----------
    (function initIssueReport() {
        // دو دکمه: یکی شناور روی دسکتاپ، یکی انتهای منوی همبرگری در موبایل
        var openers = [
            document.getElementById('reportOpen'),
            document.getElementById('reportOpenSidebar')
        ].filter(Boolean);
        var modal = document.getElementById('reportModal');
        var closeButton = document.getElementById('reportClose');
        var form = document.getElementById('reportForm');
        var successBox = document.getElementById('reportSuccess');
        var errorBox = document.getElementById('reportError');

        if (openers.length === 0 || !modal || !form) {
            return;
        }

        function setExpanded(state) {
            openers.forEach(function (button) {
                button.setAttribute('aria-expanded', state ? 'true' : 'false');
            });
        }

        var submitButton = form.querySelector('.report-submit');
        var emailField = form.querySelector('input[name="email"]');

        function openModal() {
            // در موبایل منوی همبرگری باز است؛ بسته شود تا مودال تمیز دیده شود
            if (sidebar && sidebar.classList.contains('open')) {
                closeDrawer(false);
            }

            modal.hidden = false;
            setExpanded(true);

            if (emailField) {
                emailField.focus();
            }
        }

        function closeModal() {
            modal.hidden = true;
            setExpanded(false);
        }

        function showError(message) {
            if (!errorBox) {
                return;
            }

            errorBox.textContent = message;
            errorBox.hidden = false;
        }

        openers.forEach(function (button) {
            button.addEventListener('click', openModal);
        });

        if (closeButton) {
            closeButton.addEventListener('click', closeModal);
        }

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var tokenField = form.querySelector('input[name="_token"]');

            if (errorBox) {
                errorBox.hidden = true;
            }

            if (submitButton) {
                submitButton.disabled = true;
            }

            fetch(form.getAttribute('data-endpoint'), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': tokenField ? tokenField.value : '',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            }).then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                });
            }).then(function (result) {
                if (result.ok) {
                    form.hidden = true;

                    if (successBox) {
                        successBox.hidden = false;
                    }

                    return;
                }

                var message = 'ارسال نشد. دوباره تلاش کنید.';

                if (result.data && result.data.errors) {
                    var keys = Object.keys(result.data.errors);

                    if (keys.length > 0) {
                        message = result.data.errors[keys[0]][0];
                    }
                } else if (result.data && result.data.message) {
                    message = result.data.message;
                }

                showError(message);

                if (submitButton) {
                    submitButton.disabled = false;
                }
            }).catch(function () {
                showError('ارتباط برقرار نشد. دوباره تلاش کنید.');

                if (submitButton) {
                    submitButton.disabled = false;
                }
            });
        });
    })();
    // ---------- منوهای گروهی دکمه‌های دانلود دسکتاپ ----------
    (function initDownloadGroups() {
        var groups = Array.prototype.slice.call(document.querySelectorAll('.download-group'));
        if (!groups.length) return;

        function closeAll(except) {
            groups.forEach(function (group) {
                if (group === except) return;
                var menu = group.querySelector('.download-menu');
                var trigger = group.querySelector('.download-group-trigger');
                if (!menu || !trigger) return;
                menu.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            });
        }

        groups.forEach(function (group) {
            var trigger = group.querySelector('.download-group-trigger');
            var menu = group.querySelector('.download-menu');
            if (!trigger || !menu) return;

            trigger.addEventListener('click', function (event) {
                event.stopPropagation();
                var willOpen = menu.hidden;
                closeAll(willOpen ? group : null);
                menu.hidden = !willOpen;
                trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        });

        document.addEventListener('click', function (event) {
            var inside = groups.some(function (group) {
                return group.contains(event.target);
            });
            if (!inside) closeAll(null);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeAll(null);
        });
    })();

})();
