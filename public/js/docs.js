/* مستندات اپ ساز وردپرس | تعاملات سمت کاربر */

(function() {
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
        '۰': '0',
        '۱': '1',
        '۲': '2',
        '۳': '3',
        '۴': '4',
        '۵': '5',
        '۶': '6',
        '۷': '7',
        '۸': '8',
        '۹': '9',
        '٠': '0',
        '١': '1',
        '٢': '2',
        '٣': '3',
        '٤': '4',
        '٥': '5',
        '٦': '6',
        '٧': '7',
        '٨': '8',
        '٩': '9',
        'ي': 'ی',
        'ك': 'ک'
    };

    // کلید مقایسهٔ متن؛ همان قاعدهای که در سرور (DocsController::matchKey و
    // Persian::searchKey) استفاده میشود. یکی را تغییر دادید، دیگری را هم بهروز کنید.
    function normalizeSearchText(text) {
        return (text || '')
            .replace(/[۰-۹٠-٩يك]/g, function(character) {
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

        window.requestAnimationFrame(function() {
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
        headerSearchButton.addEventListener('click', function() {
            openSearchModal(this);
        });
    }

    if (mobileSearchButton) {
        mobileSearchButton.addEventListener('click', function() {
            openSearchModal(this);
        });
    }

    if (searchModalClose) {
        searchModalClose.addEventListener('click', function() {
            closeSearchModal(true);
        });
    }

    if (searchModal) {
        searchModal.addEventListener('click', function(event) {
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

        window.requestAnimationFrame(function() {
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
    if (drawerClose) drawerClose.addEventListener('click', function() { closeDrawer(true); });
    if (overlay) overlay.addEventListener('click', function() { closeDrawer(true); });

    if (mobileQuery.addEventListener) {
        mobileQuery.addEventListener('change', function(event) {
            if (!event.matches) closeDrawer(false);
        });
    }

    document.querySelectorAll('.nav-link-sidebar').forEach(function(link) {
        link.addEventListener('click', function() {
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

    document.addEventListener('keydown', function(event) {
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

        links.forEach(function(link, i) {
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

        var docsItems = items.filter(function(item) { return item.type !== 'blog'; });
        var blogItems = items.filter(function(item) { return item.type === 'blog'; });

        function buildItem(item, isBlog) {
            var li = document.createElement('li');
            var link = document.createElement('a');
            link.className = 'search-result-item' + (isBlog ? ' search-result-blog' : '');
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

            return li;
        }

        if (docsItems.length) {
            var docsList = document.createElement('ul');
            docsList.className = 'search-results-list';
            docsItems.forEach(function(item) {
                docsList.appendChild(buildItem(item, false));
            });
            searchResults.appendChild(docsList);
        }

        if (blogItems.length) {
            var blogSection = document.createElement('div');
            blogSection.className = 'search-blog-section';

            var blogLabel = document.createElement('div');
            blogLabel.className = 'search-section-label';
            blogLabel.textContent = 'مقالات وبلاگ';

            var blogList = document.createElement('ul');
            blogList.className = 'search-results-list';
            blogItems.forEach(function(item) {
                blogList.appendChild(buildItem(item, true));
            });

            blogSection.appendChild(blogLabel);
            blogSection.appendChild(blogList);
            searchResults.appendChild(blogSection);
        }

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
            .then(function(response) {
                if (!response.ok) throw new Error('Search failed');
                return response.json();
            })
            .then(function(data) {
                if (sequence !== requestSequence) return;
                renderResults(Array.isArray(data.results) ? data.results : [], query);
            })
            .catch(function(error) {
                if (error.name === 'AbortError' || sequence !== requestSequence) return;
                showMessage('جستجو انجام نشد. اتصال را بررسی کنید.');
            });
    }

    if (searchInput && searchBox && searchResults) {
        searchInput.addEventListener('input', function() {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(runSearch, 250);
        });

        searchInput.addEventListener('focus', function() {
            if (searchInput.value.trim().length >= 2 && searchResults.hidden) {
                runSearch();
            }
        });

        searchInput.addEventListener('keydown', function(event) {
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
                    links[activeIndex].click();
                } else if (query.length >= 2) {
                    event.preventDefault();
                    window.location.href = fullSearchUrl(query);
                }
            }
        });
    }

    document.addEventListener('keydown', function(event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            openSearchModal(headerSearchButton || mobileSearchButton || searchInput);
        }
    });

    document.addEventListener('click', function(event) {
        if (searchBox && !searchBox.contains(event.target)) hideResults();
    });

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function(resolve, reject) {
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

    var codeLangLabels = {
        plaintext: 'Plaintext (متن ساده)',
        text: 'Plaintext (متن ساده)',
        txt: 'Plaintext (متن ساده)',
        code: 'Plaintext (متن ساده)',
        c: 'C (زبان سی)',
        cs: 'C# (سی‌شارپ)',
        csharp: 'C# (سی‌شارپ)',
        cpp: 'C++ (سی‌پلاس‌پلاس)',
        css: 'CSS (سی‌اس‌اس)',
        scss: 'SCSS (اس‌سی‌اس‌اس)',
        less: 'Less (لس)',
        html: 'HTML (اچ‌تی‌ام‌ال)',
        xml: 'XML (ایکس‌ام‌ال)',
        diff: 'Diff (تغییرات)',
        go: 'Go (گو)',
        golang: 'Go (گو)',
        java: 'Java (جاوا)',
        javascript: 'JavaScript (جاوااسکریپت)',
        js: 'JavaScript (جاوااسکریپت)',
        jsx: 'JSX (جی‌اس‌ایکس)',
        typescript: 'TypeScript (تایپ‌اسکریپت)',
        ts: 'TypeScript (تایپ‌اسکریپت)',
        tsx: 'TSX (تی‌اس‌ایکس)',
        php: 'PHP (پی‌اچ‌پی)',
        python: 'Python (پایتون)',
        py: 'Python (پایتون)',
        ruby: 'Ruby (روبی)',
        rb: 'Ruby (روبی)',
        kotlin: 'Kotlin (کاتلین)',
        kt: 'Kotlin (کاتلین)',
        swift: 'Swift (سوئیفت)',
        dart: 'Dart (دارت)',
        rust: 'Rust (راست)',
        rs: 'Rust (راست)',
        bash: 'Bash (دستور ترمینال)',
        sh: 'Bash (دستور ترمینال)',
        shell: 'Bash (دستور ترمینال)',
        zsh: 'Bash (دستور ترمینال)',
        powershell: 'PowerShell (پاورشل)',
        ps1: 'PowerShell (پاورشل)',
        json: 'JSON (جیسون)',
        yaml: 'YAML (یامل)',
        yml: 'YAML (یامل)',
        sql: 'SQL (اس‌کیو‌ال)',
        groovy: 'Groovy (گرووی)',
        gradle: 'Gradle (گریدل)',
        markdown: 'Markdown (مارک‌داون)',
        md: 'Markdown (مارک‌داون)',
        ini: 'INI (تنظیمات)',
        toml: 'TOML (تام‌ال)',
        properties: 'Properties (ویژگی‌ها)',
        nginx: 'Nginx (انجین‌اکس)',
        apache: 'Apache (آپاچی)'
    };

    // بدون این لیست، highlightAuto ممکن است کد Kotlin را به‌عنوان زبان دیگری
    // تشخیص دهد و کامنت‌های // را هایلایت نکند.
    var autoHighlightLangs = [
        'kotlin', 'java', 'xml', 'bash', 'shell', 'javascript', 'typescript',
        'css', 'php', 'json', 'sql', 'yaml', 'python', 'groovy', 'gradle',
        'c', 'cpp', 'csharp', 'go', 'ruby', 'swift', 'diff',
        'powershell', 'markdown', 'ini', 'properties'
    ];

    function guessCodeLanguage(text) {
        var source = text.trim();
        if (/^<\?(?:php\b|=)/i.test(source)) return 'php';

        var markup = source.replace(/^(?:<!--[\s\S]*?-->\s*)+/, '');
        if (/^<(?:!doctype\s+html\b|(?:html|head|body|div|section|article|span|p|a|button)(?=[\s/>]))/i.test(markup)) return 'html';
        if (/^<!--/.test(source) || /^<(?:\?xml\b|[a-z][\w:.-]*(?=[\s/>]))/i.test(markup)) return 'xml';

        var code = source.replace(/\/\*[\s\S]*?\*\//g, '')
            .replace(/^[ \t]*(?:\/\/|#[ \t]|--[ \t]).*$/gm, '')
            .replace(/\bhttps?:\/\/[^\s"'<>`]+/gi, '');
        if (/\bfun\s+\w+\s*\(|\bobject\s+\w+\s*\{|\bval\s+\w+\s*[=:]|\barrayOf\s*\(|::class\b/.test(code)) return 'kotlin';

        if (/^<#|^#![^\r\n]*\b(?:pwsh|powershell)\b/i.test(source) || /\$env:|\[Environment\]::/i.test(code) ||
            /^[ \t]*(?:setx[ \t]+\S|\$[\w:]+[ \t]*=|(?:Get|Set|New|Expand|Write|Read|Remove|Test|Start|Stop|Invoke|Import|Export|Select|Where|ForEach|Out|ConvertTo|ConvertFrom)-[a-z][\w-]*\b)/im.test(code)) return 'powershell';
        if (/\bimport[ \t]+['"](?:dart:|package:)|\bextends[ \t]+(?:StatelessWidget|StatefulWidget)\b|\b(?:Widget[ \t]+build|runApp|setState)[ \t]*\(|\bFuture[ \t]*<[\w?]|^[ \t]*void[ \t]+main[ \t]*\([ \t]*(?:\)|List<String>)/m.test(code)) return 'dart';
        if (/^[ \t]*repositories[ \t]*\{/m.test(code) && /\b(?:maven(?:Central|Local)?|google)[ \t]*[({]/.test(code)) return 'gradle';
        if (/^#![^\r\n]*\bpython[\d.]*\b/.test(source) ||
            /^[ \t]*(?:(?:async[ \t]+)?def[ \t]+\w+[ \t]*\(|class[ \t]+\w+(?:\([^\r\n]*\))?[ \t]*:|from[ \t]+[\w.]+[ \t]+import\b|import[ \t]+[\w.]+(?:[ \t]+as[ \t]+\w+)?[ \t]*(?:#.*)?$|print[ \t]*\([^\r\n]*\)[ \t]*(?:#.*)?$)/m.test(code)) return 'python';
        if (/^[ \t]*(?:select[ \t]+\S|insert[ \t]+into\b|update[ \t]+[\w.]+[ \t]+set\b|delete[ \t]+from\b|(?:create|alter|drop)[ \t]+(?:table|view|index)\b)/im.test(code)) return 'sql';
        if (/^[ \t]*[.#:\w][^{}\r\n;=]*\{\s*(?:--)?[a-z][\w-]*[ \t]*:/im.test(code)) return 'css';

        var lines = source.split(/\r?\n/).map(function(line) { return line.trim(); }).filter(Boolean);
        var statements = lines.filter(function(line) { return !/^[#;!]/.test(line); });
        var shellCommand = /^(?:(?:adb|flutter|dart|pod|keytool|gradlew|pip3?|docker|cd|grep|curl|echo|mkdir|npm|git)[ \t]+\S|\.\/gradlew(?=[ \t]|$)|export[ \t]+(?:[a-zA-Z_]\w*(?:=|$)|-\w+\b))/;
        if (/^#![^\r\n]*\b(?:bash|sh|zsh)\b/.test(source) || statements.some(function(line) {
                return shellCommand.test(line.replace(/^\$[ \t]+/, ''));
            })) return 'bash';

        var configAssignment = /^[\w.-]+[ \t]*=/;
        var configSection = /^\[[\w.-]+(?:[ \t]+[\w.-]+)*\](?:[ \t]*[#;].*)?$/;
        if (statements.some(function(line) { return configAssignment.test(line); }) &&
            statements.every(function(line) { return configAssignment.test(line) || configSection.test(line); }) &&
            lines.some(function(line) { return /^[#;!]/.test(line) || configSection.test(line) || /^[\w.-]+[ \t]*=[ \t]*https?\\:\/\//i.test(line); })) {
            return lines.some(function(line) { return /^;/.test(line) || configSection.test(line); }) ? 'ini' : 'properties';
        }

        var referenceLines = statements.map(function(line) { return line.replace(/[ \t]+#.*$/, '').trim(); });
        var referenceUrl = /^(?:[-*][ \t]+)?https?:\/\/\S+$/i;
        if ((referenceLines.length && referenceLines.every(function(line) { return referenceUrl.test(line); })) ||
            referenceLines.some(function(line) { return /^(?:[│├└]|[|`+]-{2})/.test(line); })) return 'plaintext';

        if (statements.some(function(line) { return /^(?:-[ \t]+)?[\w.-]+:(?:[ \t]|$)/.test(line); })) return 'yaml';
        if (!statements.length && lines.some(function(line) {
                return /^#[ \t]+/.test(line) && shellCommand.test(line.replace(/^#[ \t]+/, ''));
            })) return 'bash';
        if (/(?:^|[ \t])#/m.test(source) && referenceLines.every(function(line) {
                return referenceUrl.test(line) || !/[()[\]{}=;<>$`"']|^\/\//.test(line);
            })) return 'plaintext';

        return null;
    }

    function highlightPlaintextComments(text) {
        return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/(^[ \t]*|[ \t]+)(#[^\r\n]*)/gm, '$1<span class="hljs-comment">$2</span>');
    }

    function initCodeBlocks(root) {
        var scope = root || document;

        scope.querySelectorAll('.doc-body pre > code').forEach(function(code) {
            var pre = code.parentElement;
            if (pre.parentElement.classList.contains('code-block')) return;

            var block = document.createElement('div');
            block.className = 'code-block';

            var head = document.createElement('div');
            head.className = 'code-block-head';

            var language = document.createElement('span');
            language.className = 'code-lang';

            var copy = document.createElement('button');
            copy.type = 'button';
            copy.className = 'code-copy';
            copy.innerHTML = copyIcon + '<span>کپی</span>';
            copy.setAttribute('aria-label', 'کپی کردن کد');

            copy.addEventListener('click', function() {
                var label = copy.querySelector('span');

                copyText(code.textContent).then(function() {
                    copy.classList.add('copied');
                    label.textContent = 'کپی شد';
                }).catch(function() {
                    label.textContent = 'کپی نشد';
                }).finally(function() {
                    window.setTimeout(function() {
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
        highlightCodeBlocks(scope);
    }

    var highlightLoad;

    function highlightCodeBlocks(root) {
        var scope = root || document;
        var blocks = scope.querySelectorAll('.doc-body pre > code, .code-block pre > code');
        if (blocks.length && !window.hljs && !highlightLoad && document.body.dataset.highlightSrc) {
            highlightLoad = import(document.body.dataset.highlightSrc).catch(function() {
                highlightLoad = null;
            });
        }
        blocks.forEach(function(code) {
            var match = code.className.match(/(?:^|\s)language-([\w-]+)/i);
            var lang = match ? match[1].toLowerCase() : 'text';

            if (window.hljs && code.dataset.highlighted !== 'yes') {
                if (lang === 'plaintext' || lang === 'text' || lang === 'txt' || lang === 'code') {
                    var text = code.textContent;
                    var guess = guessCodeLanguage(text);
                    var result;
                    if (guess === 'plaintext') {
                        result = { language: guess, value: highlightPlaintextComments(text) };
                    } else if (guess) {
                        result = window.hljs.highlight(text, { language: guess, ignoreIllegals: true });
                    } else {
                        result = window.hljs.highlightAuto(text, autoHighlightLangs);
                    }
                    code.innerHTML = result.value;
                    code.classList.add('hljs');
                    code.result = { language: result.language };
                } else {
                    window.hljs.highlightElement(code);
                }

                code.dataset.highlighted = 'yes';
            }

            var detectedLang = (code.result && code.result.language) || lang;
            var codeBlock = code.closest('.code-block');
            var label = codeBlock ? codeBlock.querySelector('.code-lang') : null;
            if (label) {
                label.textContent = Object.hasOwn(codeLangLabels, detectedLang) ?
                    codeLangLabels[detectedLang] :
                    detectedLang + ' (زبان دیگر)';
            }
        });
    }
    window.highlightCodeBlocks = highlightCodeBlocks;

    var tocLinks = [];
    var tocRafPending = false;
    var tocClickedLink = null;
    var tocFlashTimer = null;
    var tocFlashTarget = null;

    function applyTocActive(active) {
        tocLinks.forEach(function(link) {
            var selected = link === active;
            link.classList.toggle('active', selected);
            if (selected) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function updateTocActive() {
        tocRafPending = false;

        if (!tocLinks.length) return;

        if (tocClickedLink) {
            var clickedTarget = document.getElementById(tocClickedLink.getAttribute('data-target'));
            if (clickedTarget && clickedTarget.getBoundingClientRect().top > 96) {
                applyTocActive(tocClickedLink);
                return;
            }
            tocClickedLink = null;
        }

        var active = tocLinks[0];

        for (var index = 0; index < tocLinks.length; index++) {
            var target = document.getElementById(tocLinks[index].getAttribute('data-target'));
            if (target && target.getBoundingClientRect().top <= 96) {
                active = tocLinks[index];
            }
        }

        applyTocActive(active);
    }

    function initToc() {
        if (tocFlashTimer) {
            window.clearTimeout(tocFlashTimer);
            tocFlashTimer = null;
        }
        if (tocFlashTarget) {
            tocFlashTarget.classList.remove('toc-flash');
            tocFlashTarget = null;
        }

        tocClickedLink = null;
        tocLinks = Array.prototype.slice.call(document.querySelectorAll('.toc-link'));

        if (!tocLinks.length) return;

        tocLinks.forEach(function(link) {
            link.addEventListener('click', function() {
                tocClickedLink = link;
                applyTocActive(tocClickedLink);

                if (tocFlashTimer) {
                    window.clearTimeout(tocFlashTimer);
                    tocFlashTimer = null;
                }
                if (tocFlashTarget) {
                    tocFlashTarget.classList.remove('toc-flash');
                }

                var target = document.getElementById(link.getAttribute('data-target'));
                if (target) {
                    tocFlashTarget = target;
                    void target.offsetWidth;
                    target.classList.add('toc-flash');
                    tocFlashTimer = window.setTimeout(function() {
                        if (tocFlashTarget) tocFlashTarget.classList.remove('toc-flash');
                        tocFlashTarget = null;
                        tocFlashTimer = null;
                    }, 2600);
                }
            });
        });

        updateTocActive();
    }

    (function initTocScrollSpy() {
        var scrollContainer = document.querySelector('.content-scroll');

        function onScroll() {
            if (tocRafPending || !tocLinks.length) return;

            tocRafPending = true;
            window.requestAnimationFrame(updateTocActive);
        }

        if (scrollContainer) {
            scrollContainer.addEventListener('scroll', onScroll, { passive: true });
        } else {
            window.addEventListener('scroll', onScroll, { passive: true });
        }
    })();

    function initTocTop() {
        document.querySelectorAll('.toc-top').forEach(function(link) {
            link.addEventListener('click', function(event) {
                event.preventDefault();

                var contentScroller = document.querySelector('.content-scroll');
                if (contentScroller) {
                    contentScroller.scrollTo({ top: 0, behavior: 'smooth' });
                }

                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    }

    // ---------- پرش و چشمک به محل نتیجهٔ جستجو ----------
    var searchHighlightTimer = null;

    function initSearchHighlight() {
        if (searchHighlightTimer) {
            window.clearTimeout(searchHighlightTimer);
            searchHighlightTimer = null;
        }

        document.querySelectorAll('.search-hit').forEach(function(oldTarget) {
            oldTarget.classList.remove('search-hit');
        });

        var query = new URLSearchParams(window.location.search).get('hl');

        if (!query) return;

        var targetVersion = new URLSearchParams(window.location.search).get('version');
        var container = null;

        if (targetVersion) {
            document.querySelectorAll('.changelog-entry[data-changelog-version]').forEach(function(entry) {
                if (!container && entry.getAttribute('data-changelog-version') === targetVersion) {
                    container = entry;
                }
            });
        }

        if (!container) {
            container = document.querySelector('.doc-body') ||
                document.querySelector('.doc-article') ||
                document.querySelector('.changelog-feed');
        }

        if (!container) return;

        var needle = normalizeSearchText(query);
        if (needle.length < 2) return;

        var blocks = container.querySelectorAll(
            'p, li, blockquote, pre, figcaption, h1, h2, h3, h4, td, th, dd, dt, .table-wrap'
        );
        var target = null;

        for (var index = 0; index < blocks.length; index++) {
            var block = blocks[index];

            if (normalizeSearchText(block.textContent).indexOf(needle) === -1) continue;

            if (target && !target.contains(block)) break;

            target = block;
        }

        if (!target) return;

        var instant = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        window.requestAnimationFrame(function() {
            target.classList.add('search-hit');
            target.scrollIntoView({ block: 'center', behavior: instant ? 'auto' : 'smooth' });
        });

        searchHighlightTimer = window.setTimeout(function() {
            target.classList.remove('search-hit');
            searchHighlightTimer = null;
        }, 2600);
    }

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

        trigger.addEventListener('click', function(event) {
            event.stopPropagation();

            var willOpen = menu.hidden;

            menu.hidden = !willOpen;
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function(event) {
            if (!menu.hidden && !menu.contains(event.target) && !trigger.contains(event.target)) {
                close();
            }
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                close();
            }
        });
    })();

// ---------- لایت‌باکس تصویرهای محتوا ----------
    (function initImageLightbox() {
        var container = document.getElementById('main-content');
        if (!container) return;

        if (document.querySelector('.image-lightbox')) return;

        var lightbox = document.createElement('div');
        lightbox.className = 'image-lightbox';
        lightbox.setAttribute('role', 'dialog');
        lightbox.setAttribute('aria-modal', 'true');
        lightbox.setAttribute('aria-label', 'نمایش تصویر در اندازهٔ کامل');
        lightbox.hidden = true;

        var closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'image-lightbox-close';
        closeButton.setAttribute('aria-label', 'بستن پیش‌نمایش تصویر');
        closeButton.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

        var image = document.createElement('img');
        image.alt = '';

        var video = document.createElement('video');
        video.autoplay = true;
        video.loop = true;
        video.muted = true;
        video.playsInline = true;
        video.setAttribute('muted', '');
        video.setAttribute('loop', '');
        video.setAttribute('playsinline', '');
        video.hidden = true;

        var hint = document.createElement('div');
        hint.className = 'image-lightbox-hint';
        hint.textContent = 'روی تصویر یا بیرون از آن کلیک کنید تا بسته شود · خروج با Esc';

        lightbox.appendChild(closeButton);
        lightbox.appendChild(image);
        lightbox.appendChild(video);
        lightbox.appendChild(hint);
        document.body.appendChild(lightbox);

        var lastFocused = null;

        function isGifSource(src) {
            return /\.gif(?:[?#]|$)/i.test(src || '');
        }

        function applyLightboxScale(el, naturalW, naturalH) {
            el.style.width = '';
            if (!lightbox.classList.contains('is-gif') || el.hidden) return;
            if (naturalW > 0 && naturalH > 0 && (naturalW / naturalH) >= 1.25) {
                var maxW = Math.min(window.innerWidth * 0.92, 1600, window.innerHeight * 0.86 * (naturalW / naturalH));
                var targetW = Math.min(Math.round(naturalW * 1.5), Math.floor(maxW));
                if (targetW > naturalW) {
                    el.style.width = targetW + 'px';
                }
            }
        }

        image.addEventListener('load', function() {
            applyLightboxScale(image, image.naturalWidth, image.naturalHeight);
        });

        video.addEventListener('loadedmetadata', function() {
            applyLightboxScale(video, video.videoWidth, video.videoHeight);
        });

        function openImage(src, alt) {
            lastFocused = document.activeElement;
            video.pause();
            video.hidden = true;
            video.style.width = '';
            video.removeAttribute('src');
            video.load();

            image.hidden = false;
            image.style.width = '';
            image.src = src;
            image.alt = alt || '';
            lightbox.classList.toggle('is-gif', isGifSource(src));
            if (image.complete) applyLightboxScale(image, image.naturalWidth, image.naturalHeight);
            lightbox.hidden = false;
            document.body.style.overflow = 'hidden';

            window.requestAnimationFrame(function() {
                closeButton.focus();
            });
        }

        function openVideo(src, label, startTime) {
            lastFocused = document.activeElement;
            image.hidden = true;
            image.style.width = '';
            image.removeAttribute('src');

            video.hidden = false;
            video.style.width = '';
            video.setAttribute('aria-label', label || '');
            video.src = src;

            if (startTime > 0) {
                video.addEventListener('loadedmetadata', function() {
                    try { video.currentTime = startTime; } catch (e) {}
                }, { once: true });
            }

            lightbox.classList.add('is-gif');
            lightbox.hidden = false;
            document.body.style.overflow = 'hidden';
            video.play().catch(function() {});

            window.requestAnimationFrame(function() {
                closeButton.focus();
            });
        }

        function close() {
            if (lightbox.hidden) return;

            lightbox.hidden = true;
            lightbox.classList.remove('is-gif');
            image.style.width = '';
            image.hidden = false;
            image.removeAttribute('src');

            video.pause();
            video.hidden = true;
            video.style.width = '';
            video.removeAttribute('src');
            video.load();

            document.body.style.overflow = '';

            if (isVisible(lastFocused)) lastFocused.focus();
        }

        container.addEventListener('click', function(event) {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            var link = event.target.closest('.doc-body a.doc-image, .changelog-body a.doc-image, a[data-image-lightbox]');
            if (link) {
                var linkedImg = link.querySelector('img');
                if (!linkedImg) return;
                event.preventDefault();
                openImage(linkedImg.currentSrc || linkedImg.getAttribute('src'), linkedImg.alt);
                return;
            }

            var frame = event.target.closest('.site-media-auto.site-media-frame');
            if (!frame || frame.closest('a[href]')) return;

            var candidateImg = frame.querySelector('img');
            if (candidateImg && isGifSource(candidateImg.currentSrc || candidateImg.getAttribute('src'))) {
                event.preventDefault();
                openImage(candidateImg.currentSrc || candidateImg.getAttribute('src'), candidateImg.alt);
                return;
            }

            var candidateVideo = frame.querySelector('video');
            if (candidateVideo && (frame.closest('.landing-desktop-stage') || (candidateVideo.hasAttribute('loop') && candidateVideo.hasAttribute('muted') && !candidateVideo.hasAttribute('controls')))) {
                var videoSrc = candidateVideo.currentSrc || candidateVideo.getAttribute('src');
                if (!videoSrc) return;
                event.preventDefault();
                openVideo(videoSrc, candidateVideo.getAttribute('aria-label'), candidateVideo.currentTime || 0);
            }
        });

        closeButton.addEventListener('click', close);
        image.addEventListener('click', close);
        video.addEventListener('click', close);

        lightbox.addEventListener('click', function(event) {
            if (event.target === lightbox || event.target === hint) close();
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && !lightbox.hidden) close();
        });
    })();

    // ---------- هایلایت دکمهٔ دانلود متناسب با سیستم کاربر ----------
    (function initPlatformHighlight() {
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

        document.querySelectorAll('[data-platform="' + platform + '"]').forEach(function(element) {
            element.classList.add('current-platform');
        });
    })();

    // ---------- گزارش مشکل در افزونه ----------
    (function initIssueReport() {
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
            openers.forEach(function(button) {
                button.setAttribute('aria-expanded', state ? 'true' : 'false');
            });
        }

        var submitButton = form.querySelector('.report-submit');
        var emailField = form.querySelector('input[name="email"]');

        function openModal() {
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

        openers.forEach(function(button) {
            button.addEventListener('click', openModal);
        });

        if (closeButton) {
            closeButton.addEventListener('click', closeModal);
        }

        modal.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });

        form.addEventListener('submit', function(event) {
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
            }).then(function(response) {
                return response.json().then(function(data) {
                    return { ok: response.ok, data: data };
                });
            }).then(function(result) {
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
            }).catch(function() {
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
            groups.forEach(function(group) {
                if (group === except) return;
                var menu = group.querySelector('.download-menu');
                var trigger = group.querySelector('.download-group-trigger');
                if (!menu || !trigger) return;
                menu.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            });
        }

        groups.forEach(function(group) {
            var trigger = group.querySelector('.download-group-trigger');
            var menu = group.querySelector('.download-menu');
            if (!trigger || !menu) return;

            trigger.addEventListener('click', function(event) {
                event.stopPropagation();
                var willOpen = menu.hidden;
                closeAll(willOpen ? group : null);
                menu.hidden = !willOpen;
                trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        });

        document.addEventListener('click', function(event) {
            var inside = groups.some(function(group) {
                return group.contains(event.target);
            });
            if (!inside) closeAll(null);
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') closeAll(null);
        });
    })();

    // ---------- منوی دانلود کنار آخرین نسخه در صفحهٔ تغییرات نسخه ----------
    function initChangelogDownloadMenus() {
        var sourceMenu = document.getElementById('downloadMenu');
        var groups = Array.prototype.slice.call(document.querySelectorAll('[data-changelog-download]'));

        if (!groups.length) return;

        if (!sourceMenu || !sourceMenu.children.length) {
            groups.forEach(function(group) {
                group.hidden = true;
            });
            return;
        }

        groups.forEach(function(group) {
            var trigger = group.querySelector('.changelog-download-trigger');
            var menu = group.querySelector('.changelog-download-menu');
            if (!trigger || !menu) return;

            menu.innerHTML = sourceMenu.innerHTML;
            group.hidden = false;

            if (group.dataset.bound === '1') return;
            group.dataset.bound = '1';

            trigger.addEventListener('click', function(event) {
                event.stopPropagation();
                var willOpen = menu.hidden;

                document.querySelectorAll('[data-changelog-download] .changelog-download-menu').forEach(function(other) {
                    other.hidden = true;
                });
                document.querySelectorAll('[data-changelog-download] .changelog-download-trigger').forEach(function(btn) {
                    btn.setAttribute('aria-expanded', 'false');
                });

                menu.hidden = !willOpen;
                trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        });
    }

    document.addEventListener('click', function(event) {
        document.querySelectorAll('[data-changelog-download]').forEach(function(group) {
            if (!group.contains(event.target)) {
                var menu = group.querySelector('.changelog-download-menu');
                var trigger = group.querySelector('.changelog-download-trigger');
                if (menu) menu.hidden = true;
                if (trigger) trigger.setAttribute('aria-expanded', 'false');
            }
        });
    });

    document.addEventListener('keydown', function(event) {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('[data-changelog-download]').forEach(function(group) {
            var menu = group.querySelector('.changelog-download-menu');
            var trigger = group.querySelector('.changelog-download-trigger');
            if (menu) menu.hidden = true;
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
    });

    // ---------- اسکرول بی‌نهایت صفحهٔ تغییرات نسخه ----------
    var changelogObserver = null;

    function initChangelogInfiniteScroll() {
        if (changelogObserver) {
            changelogObserver.disconnect();
            changelogObserver = null;
        }

        var feed = document.getElementById('changelogFeed');
        var sentinel = document.getElementById('changelogSentinel');
        var status = document.getElementById('changelogStatus');

        if (!feed || !sentinel || !status || !window.fetch || !window.IntersectionObserver) return;

        var baseUrl = feed.getAttribute('data-changelog-url');
        var nextPage = parseInt(feed.getAttribute('data-next-page') || '0', 10);
        var hasMore = feed.getAttribute('data-has-more') === '1';
        var isLoading = false;

        if (!hasMore || !nextPage) return;

        var scrollRoot = document.querySelector('.content-scroll');
        var root = scrollRoot || null;

        function setStatus(text, className) {
            status.innerHTML = '';
            if (!text) return;
            var span = document.createElement('span');
            span.className = className;
            span.textContent = text;
            status.appendChild(span);
        }

        function waitMs(ms) {
            return new Promise(function(resolve) {
                window.setTimeout(resolve, ms);
            });
        }

        function loadMore() {
            if (isLoading || !hasMore || !nextPage) return;

            isLoading = true;
            setStatus('در حال بارگذاری نسخه‌های قدیمی‌تر', 'changelog-loading');

            var url = baseUrl + (baseUrl.indexOf('?') === -1 ? '?' : '&') + 'page=' + nextPage;

            var fetchPromise = fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(function(response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            });

            Promise.all([fetchPromise, waitMs(850)]).then(function(results) {
                var data = results[0];

                if (!document.body.contains(feed)) return;

                if (data && typeof data.html === 'string' && data.html.trim() !== '') {
                    feed.insertAdjacentHTML('beforeend', data.html);
                }

                hasMore = !!(data && data.has_more);
                nextPage = data && data.next_page ? parseInt(data.next_page, 10) : 0;

                if (!hasMore) {
                    setStatus('همه نسخه‌ها نمایش داده شد', 'changelog-end');

                    if (changelogObserver) {
                        changelogObserver.disconnect();
                        changelogObserver = null;
                    }
                } else {
                    setStatus('', '');
                }
            }).catch(function() {
                if (!document.body.contains(status)) return;
                setStatus('بارگذاری نسخه‌های قدیمی‌تر ناموفق بود. دوباره تلاش کنید.', 'changelog-error');
            }).finally(function() {
                isLoading = false;
            });
        }

        window.requestAnimationFrame(function() {
            if (!document.body.contains(sentinel) || !hasMore) return;

            changelogObserver = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) loadMore();
                });
            }, { root: root, rootMargin: '0px 0px 80px 0px' });

            changelogObserver.observe(sentinel);
        });
    }

    // ---------- دراپ‌داون دسته‌بندی وبلاگ ----------
    function initBlogCategoryDropdown() {
        var wrap = document.getElementById('blogCategoryDropdown');
        var trigger = document.getElementById('blogCategoryTrigger');
        var menu = document.getElementById('blogCategoryMenu');

        if (!wrap || !trigger || !menu) return;
        if (wrap.dataset.bound === '1') return;
        wrap.dataset.bound = '1';

        function close() {
            if (menu.hidden) return;
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }

        trigger.addEventListener('click', function(event) {
            event.stopPropagation();
            var willOpen = menu.hidden;
            menu.hidden = !willOpen;
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });

        menu.addEventListener('click', function(event) {
            if (event.target.closest('a[href]')) {
                close();
            }
        });

        document.addEventListener('click', function(event) {
            if (!wrap.contains(event.target)) close();
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') close();
        });
    }

    var pageMeasurements = new Set();
    var pageMeasureFrame = 0;

    function schedulePageMeasurement(measure) {
        pageMeasurements.add(measure);
        if (pageMeasureFrame) return;

        pageMeasureFrame = window.requestAnimationFrame(function() {
            pageMeasureFrame = window.requestAnimationFrame(function() {
                pageMeasureFrame = 0;
                var measurements = Array.from(pageMeasurements);
                pageMeasurements.clear();
                var updates = measurements.map(function(read) { return read(); });
                updates.forEach(function(write) { write?.(); });
            });
        });
    }

    // ---------- گالری لندینگ (افقی بالا + کاروسل عمودی پایین) ----------
    var stopLandingLayout = null;

    function initMobileArrowReach(grid, getCaption, listenerOptions) {
        var mobile = window.matchMedia('(width < 768px)');
        var lastReach = null;
        var context;

        function measure() {
            var reach = null;
            var caption = mobile.matches ? getCaption() : null;
            if (caption && !caption.hidden) {
                var labels = Array.from(caption.children, function(child) {
                    return child.hidden ? '' : child.textContent.trim().replace(/[ \t\r\n\f]+/g, ' ');
                }).filter(Boolean);
                if (labels.length) {
                    context ||= document.createElement('canvas').getContext('2d');
                    if (context) {
                        var style = getComputedStyle(caption);
                        context.font = style.font;
                        context.direction = style.direction;
                        var widths = labels.map(function(text) { return context.measureText(text).width; });
                        var textWidth = style.flexDirection === 'column'
                            ? Math.max(...widths)
                            : widths.reduce(function(total, width) { return total + width; }, 0) + (widths.length - 1) * (parseFloat(style.columnGap) || 0);
                        var measuredReach = Math.min(Math.ceil(textWidth / 2 + 16 + 36), Math.floor(grid.clientWidth / 2 - 10));
                        if (measuredReach > 82) reach = measuredReach;
                    }
                }
            }

            if (reach === lastReach) return;
            return function() {
                if (reach === null) grid.style.removeProperty('--mobile-arrow-reach');
                else grid.style.setProperty('--mobile-arrow-reach', reach + 'px');
                lastReach = reach;
            };
        }

        function schedule() {
            if (mobile.matches || lastReach !== null) schedulePageMeasurement(measure);
        }

        window.addEventListener('resize', schedule, listenerOptions);
        document.fonts?.addEventListener('loadingdone', schedule, listenerOptions);
        listenerOptions.signal.addEventListener('abort', function() {
            pageMeasurements.delete(measure);
        }, { once: true });

        return schedule;
    }

    function initLandingGallery(container) {
        var showcases = container.querySelector('[data-landing-showcases]');
        if (showcases?.dataset.ready) return;

        stopLandingLayout?.();
        stopLandingLayout = null;
        if (!showcases) return;
        showcases.dataset.ready = 'true';

        var gallery = showcases.querySelector('[data-landing-gallery]');
        var stage = gallery.querySelector('.landing-media-stage');
        var portraits = showcases.querySelector('[data-portrait-gallery]');
        var track = portraits.querySelector('[data-portrait-track]');
        var portraitPosterSlot = '[data-portrait-track] > .landing-slide:nth-child(-n+3)';
        var divider = showcases.querySelector('[data-landing-divider]');
        var slides = Array.from(showcases.querySelectorAll('[data-gallery-order]')).sort(function(first, second) {
            return Number(first.dataset.galleryOrder) - Number(second.dataset.galleryOrder);
        });
        var stagePosters = new WeakMap();
        var slideOrder = new Map(slides.map(function(slide, index) { return [slide, index]; }));
        var landscapeArrows = gallery.querySelectorAll('[data-gallery-step]');
        var caption = gallery.querySelector('[data-gallery-caption]');
        var captionLink = gallery.querySelector('[data-gallery-link]');
        var current = stage.querySelector('[data-gallery-position="current"]');
        var userSelected = false;
        var direction = gallery.closest('[dir]')?.dir === 'rtl' ? -1 : 1;
        var swipeStart = null;
        var suppressClick = false;
        var controller = new AbortController();
        var listenerOptions = { signal: controller.signal };
        var updateArrowReach = initMobileArrowReach(gallery.querySelector('.landing-media-grid'), function() {
            return current ? caption.parentElement : null;
        }, listenerOptions);
        var portraitControls = initPortraitCarousel(portraits, track, direction, listenerOptions, loadImage, loadVideoPoster);
        var desktopDemo = showcases.querySelector('.landing-desktop-stage video[data-video-src]');
        if (desktopDemo) {
            var demoObserver = new IntersectionObserver(function(entries) {
                if (!entries.some(function(entry) { return entry.intersectionRatio >= 0.25; })) return;
                demoObserver.disconnect();
                desktopDemo.src = desktopDemo.dataset.videoSrc;
                desktopDemo.play().catch(function() {});
            }, { root: showcases.closest('.content-scroll'), threshold: 0.25 });
            function observeDemo() {
                demoObserver.observe(desktopDemo);
            }
            if (document.readyState === 'complete') observeDemo();
            else window.addEventListener('load', observeDemo, { once: true, signal: controller.signal });
            controller.signal.addEventListener('abort', function() { demoObserver.disconnect(); }, { once: true });
        }

        function loadImage(image) {
            if (!image || image.hasAttribute('src')) return;
            image.loading = 'eager';
            image.src = image.dataset.imageSrc;
        }

        function loadVideoPoster(video) {
            if (video.dataset.videoPoster && !video.hasAttribute('poster') && video.closest(portraitPosterSlot)) {
                video.poster = video.dataset.videoPoster;
            }
        }

        function intrinsicRatio(media) {
            var width = media.videoWidth || media.naturalWidth;
            var height = media.videoHeight || media.naturalHeight;
            return width && height ? width / height : 0;
        }

        function place(slide, frame, media, ratio, initializing) {
            var portraitVideo = slide.hasAttribute('data-portrait-video');
            if (!portraitVideo && ratio > 0) frame.style.setProperty('--landing-media-ratio', ratio);
            var target = portraitVideo || slide.hasAttribute('data-portrait-image') || ratio < 1 ? track : stage;
            var landscape = target === track && media.tagName === 'IMG' && ratio >= 1;
            var resized = slide.classList.contains('is-landscape') !== landscape;
            if (resized) slide.classList.toggle('is-landscape', landscape);
            var poster = stagePosters.get(slide);
            if (poster && target === stage) {
                slide.style.setProperty('--landing-poster-frame-ratio', ratio);
                media.toggleAttribute('data-stage-poster', true);
            } else if (poster) {
                poster.remove();
                slide.style.removeProperty('--landing-poster-frame-ratio');
                media.removeAttribute('data-stage-poster');
            }
            var moved = slide.parentElement !== target;
            if (moved) {
                var following = Array.from(target.children).find(function(other) { return slideOrder.get(other) > slideOrder.get(slide); });
                target.insertBefore(slide, following || null);
            } else if (!initializing) return resized;
            if (target === track) {
                delete slide.dataset.galleryPosition;
                slide.inert = true;
            } else if (slide !== current) {
                slide.dataset.galleryPosition = 'offstage';
                slide.inert = true;
                if (media.tagName === 'VIDEO') media.preload = 'none';
            }
            return moved;
        }

        function show(active, focusSlide) {
            if (current && current !== active) {
                if (stage.contains(current)) {
                    current.dataset.galleryPosition = 'offstage';
                    current.inert = true;
                }
                var previousVideo = current.querySelector('video');
                if (previousVideo) {
                    previousVideo.pause();
                    previousVideo.preload = 'none';
                }
            }
            current = active;
            updateArrowReach();
            if (!active) {
                captionLink?.remove();
                return;
            }

            if (active.dataset.galleryPosition !== 'current') active.dataset.galleryPosition = 'current';
            if (active.inert) active.inert = false;
            var video = active.querySelector('video');
            if (video) {
                var poster = stagePosters.get(active);
                if (poster && poster.parentElement !== active) active.append(poster);
                loadVideoPoster(video);
                if (video.preload === 'none' && !poster) video.preload = 'metadata';
            }
            loadImage(active.querySelector('img[data-image-src]'));
            if (caption.textContent !== active.dataset.caption) caption.textContent = active.dataset.caption;
            var destination = active.dataset.link;
            if (destination) {
                if (!captionLink) {
                    captionLink = document.createElement('a');
                    captionLink.setAttribute('data-gallery-link', '');
                    captionLink.target = '_blank';
                    captionLink.rel = 'noopener noreferrer';
                    captionLink.textContent = caption.parentElement.dataset.galleryLinkLabel;
                }
                if (captionLink.getAttribute('href') !== destination) captionLink.href = destination;
                if (!captionLink.isConnected) caption.after(captionLink);
            } else {
                captionLink?.remove();
            }
            if (focusSlide) active.focus({ preventScroll: true });
        }

        function refreshSections() {
            showcases.querySelectorAll('video[data-video-poster][poster]').forEach(function(video) {
                if (!video.closest(portraitPosterSlot)) video.removeAttribute('poster');
            });
            var firstLandscape = stage.firstElementChild;
            var active = userSelected && stage.contains(current) ? current : firstLandscape;
            gallery.hidden = !firstLandscape;
            portraits.hidden = !track.children.length;
            divider.hidden = !active || portraits.hidden;

            landscapeArrows.forEach(function(control) { control.hidden = !active || stage.children.length < 2; });
            show(active);
            portraitControls();
        }

        slides.forEach(function(slide) {
            var frame = slide.querySelector('.landing-frame');
            var media = frame.querySelector('img, video');
            var isVideo = media.tagName === 'VIDEO';
            var posterTemplate = slide.querySelector('[data-gallery-poster]');
            var poster = slide.querySelector(':scope > .landing-stage-poster-wrap') || posterTemplate?.content.firstElementChild;
            if (poster) {
                stagePosters.set(slide, poster);
                posterTemplate?.remove();
            }
            var ratio = (isVideo && intrinsicRatio(media)) || Number(slide.dataset.galleryRatio);
            place(slide, frame, media, ratio, true);

            if (!isVideo) return;
            media.addEventListener('loadedmetadata', function() {
                var actualRatio = intrinsicRatio(media);
                if (actualRatio && place(slide, frame, media, actualRatio)) refreshSections();
            }, listenerOptions);

            var play = frame.querySelector('[data-gallery-play]');

            function syncPlay(event) {
                var playing = !media.paused && !media.ended;
                if (event?.type === 'playing') media.controls = true;
                else if (event?.type === 'emptied') media.controls = false;
                poster?.classList.toggle('is-hidden', media.controls);
                if (playing && document.activeElement === play) media.focus({ preventScroll: true });
                play.classList.toggle('is-hidden', playing);
                play.inert = playing;
                play.setAttribute('aria-label', media.ended ? 'پخش دوبارهٔ ویدیو' : 'پخش ویدیو');
            }

            function startPlayback() {
                media.play().catch(function() {});
            }

            play.addEventListener('click', startPlayback, listenerOptions);
            poster?.addEventListener('click', startPlayback, listenerOptions);
            ['playing', 'pause', 'ended', 'emptied'].forEach(function(event) { media.addEventListener(event, syncPlay, listenerOptions); });
            syncPlay();
            play.hidden = false;
        });

        function stepBy(step, focusSlide) {
            if (stage.children.length < 2) return;
            userSelected = true;
            var destination = step > 0 ? current?.nextElementSibling || stage.firstElementChild : current?.previousElementSibling || stage.lastElementChild;
            show(destination, focusSlide);
        }

        gallery.addEventListener('click', function(event) {
            var arrow = event.target.closest('[data-gallery-step]');
            if (arrow) stepBy(Number(arrow.dataset.galleryStep));
        });

        gallery.addEventListener('keydown', function(event) {
            if (stage.children.length < 2 || event.altKey || event.ctrlKey || event.metaKey || event.target.closest('video, [data-gallery-play]')) return;
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
            event.preventDefault();
            stepBy(event.key === 'ArrowRight' ? direction : -direction, Boolean(event.target.closest('.landing-slide, [data-gallery-link]')));
        });

        stage.addEventListener('pointerdown', function(event) {
            if (stage.children.length < 2 || !event.isPrimary || event.button !== 0) return;
            suppressClick = false;
            swipeStart = event.target.closest('video, [data-gallery-play]') ? null : event;
        });

        stage.addEventListener('pointerup', function(event) {
            if (!swipeStart || event.pointerId !== swipeStart.pointerId) return;
            var horizontal = event.clientX - swipeStart.clientX;
            var vertical = event.clientY - swipeStart.clientY;
            swipeStart = null;
            if (Math.abs(horizontal) <= 55 || Math.abs(horizontal) <= Math.abs(vertical) * 1.3) return;
            suppressClick = true;
            stepBy(horizontal < 0 ? direction : -direction, current?.contains(document.activeElement));
        });

        stage.addEventListener('pointercancel', function() { swipeStart = null; });
        stage.addEventListener('click', function(event) {
            if (!suppressClick || event.detail === 0) return;
            suppressClick = false;
            event.preventDefault();
            event.stopPropagation();
        }, true);

        refreshSections();
        stopLandingLayout = function() {
            controller.abort();
            showcases.querySelectorAll('video').forEach(function(video) {
                if (video.preload === 'none' && video.paused) return;
                video.pause();
                video.removeAttribute('src');
                video.load();
            });
        };
    }

    function initPortraitCarousel(gallery, track, direction, listenerOptions, loadImage, loadVideoPoster) {
        var previous = gallery.querySelector('[data-portrait-step="-1"]');
        var next = gallery.querySelector('[data-portrait-step="1"]');
        var pages = [];
        var activeCards = [];
        var activeIndex = -1;
        var queuedPage = null;
        var navigation = new MessageChannel();
        var scrollFrame = 0;
        var measuredWidth = 0;
        var transitions = [];
        var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        var updateArrowReach = initMobileArrowReach(gallery, function() {
            return activeCards[0]?.slide.querySelector('.landing-slide-caption');
        }, listenerOptions);

        var videoPreviews = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                var video = entry.target;
                if (!track.contains(video)) return;
                var visible = entry.isIntersecting && !video.closest('.landing-slide').inert;
                if (visible) loadVideoPoster(video);
                var preload = visible ? 'metadata' : 'none';
                if (video.preload !== preload) video.preload = preload;
            });
        }, { root: gallery.closest('.content-scroll') });

        function applyVisible(cards) {
            activeCards.forEach(function(card) {
                if (cards.some(function(nextCard) { return nextCard.slide === card.slide; })) return;
                if (card.video) videoPreviews.unobserve(card.video);
                if (card.slide.parentElement !== track) return;
                card.slide.inert = true;
                if (card.video) {
                    if (!card.video.paused) card.video.pause();
                    card.video.preload = 'none';
                }
            });
            cards.forEach(function(card) {
                card.slide.inert = false;
                loadImage(card.image);
                if (card.video) {
                    if (card.video.dataset.videoPoster && !card.video.hasAttribute('poster')) videoPreviews.unobserve(card.video);
                    videoPreviews.observe(card.video);
                }
            });
            activeCards = cards;
            updateArrowReach();
        }

        function buildPages(width) {
            var layout = getComputedStyle(track);
            var columns = Number(layout.getPropertyValue('--portrait-columns')) || 1;
            var gap = parseFloat(layout.columnGap) || 0;
            var stride = (width + gap) / columns;
            var cards = Array.from(track.children, function(slide) {
                return {
                    slide: slide,
                    image: slide.querySelector('img[data-image-src]'),
                    video: slide.querySelector('video'),
                    wide: slide.classList.contains('is-landscape')
                };
            });
            var stops = [];
            var pageStarts = new Set();
            var spaces = new Map();
            var offset = 0;

            function addPage(first, end, start) {
                pageStarts.add(cards[first].slide);
                stops.push({ offset: start, cards: cards.slice(first, end) });
            }

            for (var runStart = 0; runStart < cards.length;) {
                if (cards[runStart].wide) {
                    addPage(runStart, runStart + 1, offset);
                    offset += width + gap;
                    runStart += 1;
                    continue;
                }

                var runEnd = runStart + 1;
                while (runEnd < cards.length && !cards[runEnd].wide) runEnd += 1;
                var count = runEnd - runStart;
                if (count < columns && count < cards.length) spaces.set(cards[runEnd - 1].slide, columns - count);

                for (var cursor = runStart; cursor < runEnd; cursor += columns) {
                    var first = Math.max(runStart, Math.min(cursor, runEnd - columns));
                    addPage(first, Math.min(first + columns, runEnd), offset + (first - runStart) * stride);
                }
                offset += Math.max(columns, count) * stride;
                runStart = runEnd;
            }

            return { cards: cards, stops: stops, pageStarts: pageStarts, spaces: spaces };
        }

        function applyTrackLayout(layout) {
            layout.cards.forEach(function(card) {
                card.slide.toggleAttribute('data-portrait-page-start', layout.pageStarts.has(card.slide));
                if (layout.spaces.has(card.slide)) card.slide.style.setProperty('--portrait-empty-columns', layout.spaces.get(card.slide));
                else card.slide.style.removeProperty('--portrait-empty-columns');
            });
            track.toggleAttribute('data-portrait-paged', true);
        }

        function scrollOffset() {
            return Math.max(0, direction * track.scrollLeft);
        }

        function closestPageIndex(offset) {
            var closest = -1;
            var distance = Infinity;
            pages.forEach(function(page, index) {
                var difference = Math.abs(page.offset - offset);
                if (difference >= distance) return;
                closest = index;
                distance = difference;
            });
            return closest;
        }

        function cancelTransitions() {
            transitions.forEach(function(animation) { animation.cancel(); });
            transitions = [];
        }

        function showPage(index, reposition, fade) {
            var page = pages[index];
            if (reposition) track.scrollTo({ left: direction * page.offset, behavior: 'instant' });
            activeIndex = index;
            cancelTransitions();
            if (fade && !reducedMotion.matches) {
                transitions = page.cards.map(function(card) {
                    return card.slide.animate([{ opacity: 0.82 }, { opacity: 1 }], { duration: 240, easing: 'ease-out' });
                });
            }
            applyVisible(page.cards);
        }

        function measure(width) {
            var oldPage = pages[queuedPage?.index ?? activeIndex];
            var anchor = oldPage?.cards.find(function(card) { return card.slide.parentElement === track; })?.slide;
            var offset = width && pages.length ? scrollOffset() : 0;
            var layout = width ? buildPages(width) : null;

            return function() {
                measuredWidth = width;
                pages = layout?.stops || [];
                queuedPage = null;
                if (layout) applyTrackLayout(layout);

                previous.hidden = next.hidden = pages.length === 0;
                previous.disabled = next.disabled = pages.length < 2;
                if (!pages.length) {
                    activeIndex = -1;
                    cancelTransitions();
                    applyVisible([]);
                    return;
                }

                var index = pages.findIndex(function(page) { return page.cards[0].slide === anchor; });
                if (index < 0 && anchor) {
                    index = pages.findIndex(function(page) {
                        return page.cards.some(function(card) { return card.slide === anchor; });
                    });
                }
                if (index < 0) index = closestPageIndex(offset);
                showPage(index, Math.abs(pages[index].offset - offset) > 1, false);
            };
        }

        function measureContent() {
            return measure(gallery.hidden ? 0 : measuredWidth);
        }

        function commitStep() {
            var request = queuedPage;
            queuedPage = null;
            if (request && request.index !== activeIndex) showPage(request.index, true, request.fade);
        }

        function step(delta) {
            if (pages.length < 2) return;
            var pending = queuedPage !== null;
            var target = (queuedPage?.index ?? activeIndex) + delta;
            queuedPage = {
                index: (target + pages.length) % pages.length,
                fade: target >= 0 && target < pages.length
            };
            if (!pending) navigation.port2.postMessage(null);
        }

        function syncScroll(snapOnly) {
            if (queuedPage || track.clientWidth !== Math.round(measuredWidth)) return;
            var offset = scrollOffset();
            var index = closestPageIndex(offset);
            if (index < 0 || index === activeIndex || (snapOnly && Math.abs(pages[index].offset - offset) > 2)) return;
            showPage(index, false, false);
        }

        navigation.port1.onmessage = commitStep;
        previous.addEventListener('click', function() { step(-1); }, listenerOptions);
        next.addEventListener('click', function() { step(1); }, listenerOptions);
        if ('onscrollend' in track) {
            track.addEventListener('scrollend', function() { syncScroll(false); }, listenerOptions);
        } else {
            track.addEventListener('scroll', function() {
                if (scrollFrame) return;
                scrollFrame = window.requestAnimationFrame(function() {
                    scrollFrame = 0;
                    syncScroll(true);
                });
            }, Object.assign({ passive: true }, listenerOptions));
        }

        var resizeObserver = new ResizeObserver(function(entries) {
            var width = entries[0].contentRect.width;
            if (width === measuredWidth) return;
            pageMeasurements.delete(measureContent);
            measure(width)();
        });
        resizeObserver.observe(track);
        listenerOptions.signal.addEventListener('abort', function() {
            resizeObserver.disconnect();
            videoPreviews.disconnect();
            pageMeasurements.delete(measureContent);
            queuedPage = null;
            navigation.port1.close();
            navigation.port2.close();
            window.cancelAnimationFrame(scrollFrame);
            cancelTransitions();
        }, { once: true });

        return function() {
            if (measuredWidth) schedulePageMeasurement(measureContent);
        };
    }

    function initPageWidgets() {
        var mainContent = document.getElementById('main-content');
        if (!mainContent) return;

        activateInjectedScripts(mainContent);

        initCodeBlocks(mainContent);
        initToc();
        initTocTop();
        initSearchHighlight();
        initChangelogDownloadMenus();
        initChangelogInfiniteScroll();
        initBlogCategoryDropdown();
        initLandingGallery(mainContent);
    }

    function activateInjectedScripts(container) {
        if (!container) return;

        container.querySelectorAll('script').forEach(function(oldScript) {
            var script = document.createElement('script');

            Array.prototype.slice.call(oldScript.attributes).forEach(function(attribute) {
                script.setAttribute(attribute.name, attribute.value);
            });

            script.textContent = oldScript.textContent;
            oldScript.parentNode.replaceChild(script, oldScript);
        });
    }

    initPageWidgets();

    // ---------- ناوبری بدون رفرش بین صفحه‌های مستندات ----------
    (function initDocsNavigation() {
        var mainContent = document.getElementById('main-content');
        var sidebarNav = document.getElementById('sidebarNav');
        var contentScroller = document.querySelector('.content-scroll');
        var siteHeader = document.querySelector('.site-header');
        var headerLinks = document.querySelectorAll('[data-header-tab]');

        if (!mainContent || !window.fetch || !window.history || !window.history.pushState) return;

        if ('scrollRestoration' in window.history) {
            window.history.scrollRestoration = 'manual';
        }

        var renderedKey = window.location.pathname + window.location.search;
        var scrollPositions = {};
        var navigationToken = 0;
        var activeController = null;
        var activeHeaderTab = headerTabForPath(window.location.pathname);
        var headerIndicator = null;
        var indicatorTransform = '';
        var resizeRaf = 0;

        function ensureHeaderIndicator() {
            if (!siteHeader) return null;

            if (!headerIndicator) {
                headerIndicator = siteHeader.querySelector('.header-nav-indicator');
                if (!headerIndicator) {
                    headerIndicator = document.createElement('span');
                    headerIndicator.className = 'header-nav-indicator';
                    headerIndicator.setAttribute('aria-hidden', 'true');
                    siteHeader.appendChild(headerIndicator);
                }
            }

            return headerIndicator;
        }

        function headerTabForPath(pathname) {
            if (pathname === '/') return 'home';
            if (/^\/changelog(\/|$)/.test(pathname)) return 'changelog';
            if (/^\/blog(\/|$)/.test(pathname)) return 'blog';
            return 'nav';
        }

        function syncActiveNavState(tab) {
            headerLinks.forEach(function(link) {
                var active = link.dataset.headerTab === tab;
                link.classList.toggle('active', active);
                if (active) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }
            });

            document.querySelectorAll('.sidebar-mobile-link').forEach(function(link) {
                var linkPath = new URL(link.href, window.location.href).pathname;
                var linkIsChangelog = /^\/changelog(\/|$)/.test(linkPath);
                var active = tab === (linkIsChangelog ? 'changelog' : 'nav');

                link.classList.toggle('active', active);
                if (active) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        function measureHeaderIndicator(animate) {
            if (!siteHeader) return;

            var target = activeHeaderTab !== 'blog' && siteHeader.querySelector('[data-header-tab][aria-current="page"]');
            if (!isVisible(target)) {
                return function() { siteHeader.classList.remove('has-sliding-indicator', 'indicator-animated'); };
            }

            var measureEl = target.querySelector('.nav-link-indicator') || target;
            var hostRect = siteHeader.getBoundingClientRect();
            var targetRect = measureEl.getBoundingClientRect();
            if (!hostRect.width || !targetRect.width) return;

            var left = targetRect.left - hostRect.left - siteHeader.clientLeft;
            var transform = 'translateX(' + left + 'px) scaleX(' + targetRect.width + ')';
            return function() {
                var wasVisible = siteHeader.classList.contains('has-sliding-indicator');
                if (wasVisible && transform === indicatorTransform) return;

                var indicator = ensureHeaderIndicator();
                siteHeader.classList.toggle('indicator-animated', animate && wasVisible);
                indicator.style.transform = transform;
                indicatorTransform = transform;
                siteHeader.classList.add('has-sliding-indicator');
            };
        }

        function positionHeaderIndicator(animate) {
            measureHeaderIndicator(animate)?.();
        }

        function measureInitialHeaderIndicator() {
            return measureHeaderIndicator(false);
        }

        function setHeaderTab(tab, animate) {
            if (!tab) return;
            activeHeaderTab = tab;
            syncActiveNavState(tab);
            positionHeaderIndicator(animate);
        }

        function saveScrollPosition() {
            var position = {
                key: renderedKey,
                scrollTop: contentScroller ? contentScroller.scrollTop : 0,
                windowScrollY: window.scrollY || 0
            };

            scrollPositions[renderedKey] = position;

            return position;
        }

        function supportsPartialNavigation(pathname) {
            return pathname === '/' || /^(\/docs(\/[^/]+\/[^/]+)?|\/changelog|\/blog(\/[^/]+)?)\/?$/.test(pathname);
        }

        function isInternalDocsLink(anchor, event) {
            if (!anchor || !anchor.href) return false;
            if (event.defaultPrevented) return false;
            if (event.button !== 0) return false;
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false;
            if (anchor.hasAttribute('download')) return false;

            var anchorTarget = anchor.getAttribute('target');
            if (anchorTarget && anchorTarget !== '_self') return false;

            var url;

            try {
                url = new URL(anchor.href, window.location.href);
            } catch (error) {
                return false;
            }

            if (url.origin !== window.location.origin) return false;

            if (!supportsPartialNavigation(url.pathname)) return false;

            if (url.pathname + url.search === renderedKey && url.hash) return false;

            return true;
        }

        function updateActiveSidebarLink(href) {
            if (!sidebarNav) return;

            var target;

            try {
                target = new URL(href, window.location.href);
            } catch (error) {
                return;
            }

            sidebarNav.querySelectorAll('a.nav-link-sidebar').forEach(function(link) {
                var url = new URL(link.href, window.location.href);
                var isCurrent = url.pathname === target.pathname;

                link.classList.toggle('active', isCurrent);

                if (isCurrent) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }

        function updateReportHiddenInputs(pageTitle, pageUrl) {
            var titleInput = document.querySelector('#reportForm input[name="page_title"]');
            var urlInput = document.querySelector('#reportForm input[name="page_url"]');

            if (titleInput && pageTitle) titleInput.value = pageTitle;
            if (urlInput && pageUrl) urlInput.value = pageUrl;
        }

        function syncDocumentMeta(data) {
            var description = document.querySelector('meta[name="description"]');
            if (description && data.description) description.setAttribute('content', data.description);

            var canonical = document.querySelector('link[rel="canonical"]');
            if (canonical && data.canonical) canonical.setAttribute('href', data.canonical);

            var ogUrl = document.querySelector('meta[property="og:url"]');
            if (ogUrl && data.canonical) ogUrl.setAttribute('content', data.canonical);

            var socialMeta = {
                'meta[property="og:title"], meta[name="twitter:title"]': data.title,
                'meta[property="og:description"], meta[name="twitter:description"]': data.description,
                'meta[property="og:image"], meta[name="twitter:image"]': data.og_image,
                'meta[name="twitter:card"]': data.twitter_card
            };
            Object.keys(socialMeta).forEach(function(selector) {
                if (!socialMeta[selector]) return;
                document.querySelectorAll(selector).forEach(function(meta) {
                    meta.setAttribute('content', socialMeta[selector]);
                });
            });

            var ogType = document.querySelector('meta[property="og:type"]');
            if (ogType) ogType.setAttribute('content', data.og_type || 'article');

            var robots = document.querySelector('meta[name="robots"]');
            if (robots && data.robots) robots.setAttribute('content', data.robots);

            syncPageJsonLd(data.jsonld);
        }

        function syncPageJsonLd(snippets) {
            document.querySelectorAll('script[data-docs-page-jsonld]').forEach(function(node) {
                node.parentNode.removeChild(node);
            });

            if (!Array.isArray(snippets) || !snippets.length) return;

            snippets.forEach(function(json) {
                var node = document.createElement('script');
                node.type = 'application/ld+json';
                node.setAttribute('data-docs-page-jsonld', '1');
                node.textContent = json;
                document.head.appendChild(node);
            });
        }

        function scrollToHash(hash) {
            var id;

            try {
                id = decodeURIComponent(hash.replace(/^#/, ''));
            } catch (error) {
                id = hash.replace(/^#/, '');
            }

            var target = document.getElementById(id);
            if (target) target.scrollIntoView({ block: 'start' });
        }

        function goTo(href, addToHistory, entryState) {
            var url;

            try {
                url = new URL(href, window.location.href);
            } catch (error) {
                window.location.href = href;
                return;
            }

            var leavingHeaderTab = activeHeaderTab;
            var token = ++navigationToken;
            var hasHighlight = !!url.searchParams.get('hl');
            var leavingPosition = saveScrollPosition();

            if (activeController) activeController.abort();
            activeController = 'AbortController' in window ? new AbortController() : null;

            mainContent.classList.add('is-navigating');

            fetch(url.href, {
                method: 'GET',
                credentials: 'same-origin',
                signal: activeController ? activeController.signal : undefined,
                headers: {
                    'X-Docs-Partial': '1',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(function(response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);

                return response.json().then(function(data) {
                    return {
                        data: data,
                        finalUrl: new URL(response.url || url.href, window.location.href)
                    };
                });
            }).then(function(result) {
                var data = result.data;
                var finalUrl = result.finalUrl;

                if (token !== navigationToken) return;

                if (!data || typeof data.html !== 'string') {
                    throw new Error('Invalid partial payload');
                }

                var isLanding = finalUrl.pathname === '/';
                var isChangelog = !!(data.is_changelog || /^\/changelog(\/|$)/.test(finalUrl.pathname));
                var isBlog = !!(data.is_blog || /^\/blog(\/|$)/.test(finalUrl.pathname));

                stopLandingLayout?.();
                stopLandingLayout = null;

                document.body.classList.toggle('changelog-route', isChangelog);
                document.body.classList.toggle('blog-route', isBlog);
                document.body.classList.toggle('landing-route', isLanding);

                mainContent.innerHTML = data.html;
                mainContent.classList.remove('is-navigating');
                mainContent.focus({ preventScroll: true });

                if (data.title) document.title = data.title;
                syncDocumentMeta(data);

                renderedKey = finalUrl.pathname + finalUrl.search;

                var currentTab = headerTabForPath(finalUrl.pathname);

                if (addToHistory) {
                    if (window.history.replaceState) {
                        window.history.replaceState({
                            docsNav: true,
                            scrollTop: leavingPosition.scrollTop,
                            windowScrollY: leavingPosition.windowScrollY,
                            headerTab: leavingHeaderTab
                        }, '', window.location.href);
                    }

                    if (finalUrl.pathname + finalUrl.search === leavingPosition.key) {
                        window.history.replaceState({ docsNav: true, scrollTop: 0, windowScrollY: 0, headerTab: currentTab }, '', finalUrl.href);
                    } else {
                        window.history.pushState({ docsNav: true, scrollTop: 0, windowScrollY: 0, headerTab: currentTab }, '', finalUrl.href);
                    }
                }

                updateActiveSidebarLink(finalUrl.href);
                updateReportHiddenInputs(data.page_title, data.page_url);

                if (isDrawerOpen()) closeDrawer(false);
                if (isSearchModalOpen()) closeSearchModal(false);

                initPageWidgets();
                setHeaderTab(currentTab, currentTab !== activeHeaderTab);

                if (hasHighlight) {
                    return;
                }

                if (addToHistory) {
                    if (contentScroller) contentScroller.scrollTop = 0;
                    window.scrollTo({ top: 0, behavior: 'instant' });

                    if (url.hash) scrollToHash(url.hash);

                    return;
                }

                var saved = scrollPositions[renderedKey];

                if (!saved && entryState && typeof entryState.scrollTop === 'number') {
                    saved = {
                        scrollTop: entryState.scrollTop,
                        windowScrollY: entryState.windowScrollY || 0
                    };
                }

                if (contentScroller) contentScroller.scrollTop = saved ? saved.scrollTop : 0;
                window.scrollTo(0, saved ? (saved.windowScrollY || 0) : 0);

                if (url.hash) scrollToHash(url.hash);
            }).catch(function(error) {
                if (error && error.name === 'AbortError') return;
                if (token !== navigationToken) return;

                mainContent.classList.remove('is-navigating');
                window.location.href = url.href;
            }).finally(function() {
                if (token === navigationToken) activeController = null;
            });
        }

        document.addEventListener('click', function(event) {
            var target = event.target;

            if (!target || typeof target.closest !== 'function') return;

            var anchor = target.closest('a[href]');

            if (!isInternalDocsLink(anchor, event)) return;

            event.preventDefault();

            goTo(anchor.href, true, null);
        });

        window.addEventListener('popstate', function(event) {
            var url = new URL(window.location.href);
            var targetTab = (event.state && event.state.headerTab) ? event.state.headerTab : headerTabForPath(url.pathname);

            if (url.pathname + url.search === renderedKey) {
                setHeaderTab(targetTab, true);
                return;
            }

            if (!supportsPartialNavigation(url.pathname)) {
                window.location.href = url.href;
                return;
            }

            goTo(url.href, false, event.state);
        });

        var initialState = window.history.state;
        var initialLanding = document.body.classList.contains('landing-route');

        var initialScrollTop = initialState && typeof initialState.scrollTop === 'number' ?
            initialState.scrollTop :
            (initialLanding ? 0 : contentScroller?.scrollTop || 0);
        var initialWindowScroll = initialState && typeof initialState.windowScrollY === 'number' ?
            initialState.windowScrollY :
            (initialLanding ? 0 : window.scrollY || 0);

        if (window.location.hash || new URLSearchParams(window.location.search).get('hl')) {
            initialScrollTop = 0;
            initialWindowScroll = 0;
        }

        if (initialScrollTop > 0) {
            window.requestAnimationFrame(function() {
                if (contentScroller) contentScroller.scrollTop = initialScrollTop;
                if (initialWindowScroll > 0) window.scrollTo(0, initialWindowScroll);
            });
        }

        window.history.replaceState({
            docsNav: true,
            scrollTop: initialScrollTop,
            windowScrollY: initialWindowScroll,
            headerTab: activeHeaderTab || 'nav'
        }, '', window.location.href);

        syncActiveNavState(activeHeaderTab);
        if (initialLanding) schedulePageMeasurement(measureInitialHeaderIndicator);
        else positionHeaderIndicator(false);

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function() {
                schedulePageMeasurement(measureInitialHeaderIndicator);
            });
        }

        window.addEventListener('resize', function() {
            if (resizeRaf) return;
            resizeRaf = window.requestAnimationFrame(function() {
                resizeRaf = 0;
                positionHeaderIndicator(false);
            });
        });
    })();

})();
