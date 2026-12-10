import {
    Alignment,
    Autoformat,
    BlockQuote,
    Bold,
    ButtonView,
    ClassicEditor,
    Code,
    CodeBlock,
    Essentials,
    FontSize,
    Heading,
    HorizontalLine,
    HtmlDataProcessor,
    Image,
    ImageInsert,
    ImageInsertViaUrl,
    ImageTextAlternative,
    ImageToolbar,
    ImageUploadEditing,
    ImageUploadUI,
    Italic,
    Link,
    List,
    Markdown,
    Paragraph,
    Plugin,
    SourceEditing,
    Strikethrough,
    Table,
    TableToolbar,
} from 'ckeditor5';
import persianTranslations from 'ckeditor5/translations/fa.js';
import 'ckeditor5/ckeditor5.css';

const persianEditorConfig = {
    translations: [persianTranslations],
    licenseKey: 'GPL',
    language: { ui: 'fa', content: 'fa' },
};

const VIDEO_ICON = '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M2.5 4A1.5 1.5 0 0 0 1 5.5v9A1.5 1.5 0 0 0 2.5 16h10a1.5 1.5 0 0 0 1.5-1.5v-2.7l3.7 2.45A.8.8 0 0 0 19 13.58V6.42a.8.8 0 0 0-1.3-.67L14 8.2V5.5A1.5 1.5 0 0 0 12.5 4h-10Zm0 1.5h10v9h-10v-9Zm15 2.08v4.84l-3.5-2.32v-.2l3.5-2.32Z"/></svg>';

function uploadMediaFile(file, uploadUrl, csrfToken, useArvan, onProgress) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', uploadUrl, true);
        xhr.setRequestHeader('Accept', 'application/json');
        if (csrfToken) {
            xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        }

        xhr.upload.onprogress = (event) => {
            if (event.lengthComputable && typeof onProgress === 'function') {
                const percent = Math.round((event.loaded / event.total) * 100);
                onProgress(percent);
            }
        };

        xhr.onload = () => {
            let payload = null;
            try {
                payload = JSON.parse(xhr.responseText);
            } catch {
                payload = null;
            }

            if (xhr.status >= 200 && xhr.status < 300 && payload && payload.url) {
                resolve(payload);
                return;
            }

            const firstError = (payload && payload.errors) ?
                Object.values(payload.errors).flat()[0] :
                null;
            reject(new Error(firstError || (payload && payload.message) || 'آپلود فایل انجام نشد.'));
        };

        xhr.onerror = () => reject(new Error('خطای شبکه هنگام آپلود به سرور.'));
        xhr.onabort = () => reject(new Error('آپلود لغو شد.'));

        const formData = new FormData();
        formData.append('file', file);
        formData.append('storage', useArvan ? 'arvan' : 'local');
        xhr.send(formData);
    });
}

class CancelSourceEditing extends Plugin {
    static get pluginName() {
        return 'CancelSourceEditing';
    }

    init() {
        const editor = this.editor;
        const sourceEditing = editor.plugins.get('SourceEditing');
        let originalMarkdown = '';

        sourceEditing.on('change:isSourceEditingMode', (event, name, active) => {
            if (active) {
                originalMarkdown = editor.getData();
            }
        }, { priority: 'high' });

        editor.ui.componentFactory.add('cancelSourceEditing', () => {
            const button = new ButtonView(editor.locale);

            button.set({
                label: 'لغو',
                tooltip: 'لغو تغییرات Source',
                withText: true,
            });

            button.bind('isVisible').to(sourceEditing, 'isSourceEditingMode');
            button.on('execute', () => {
                sourceEditing.isSourceEditingMode = false;
                editor.setData(originalMarkdown);
                editor.editing.view.focus();
            });

            return button;
        });
    }
}

class MarkdownFormatBridge extends Plugin {
    static get pluginName() {
        return 'MarkdownFormatBridge';
    }

    afterInit() {
        const editor = this.editor;
        const markdownProcessor = editor.data.processor;
        const htmlProcessor = new HtmlDataProcessor(editor.data.viewDocument);

        if (!markdownProcessor || typeof markdownProcessor.toData !== 'function' || typeof markdownProcessor.toView !== 'function') {
            return;
        }

        const origToData = markdownProcessor.toData.bind(markdownProcessor);
        const origToView = markdownProcessor.toView.bind(markdownProcessor);

        markdownProcessor.toData = (viewFragment) => {
            const rawHtml = htmlProcessor.toData(viewFragment);
            if (!rawHtml.includes('text-align') && !rawHtml.includes('font-size')) {
                return origToData(viewFragment);
            }

            const box = document.createElement('div');
            box.innerHTML = rawHtml;

            const spans = Array.from(box.querySelectorAll('span[style]')).reverse();
            for (const span of spans) {
                const sizeMatch = (span.style.fontSize || '').trim().match(/^(\d{1,2})px$/i);
                if (!sizeMatch) {
                    continue;
                }

                const parent = span.parentNode;
                if (!parent) {
                    continue;
                }

                const px = sizeMatch[1];
                const onlyChild = span.childNodes.length === 1 ? span.firstElementChild : null;

                // اگر span فقط یک تگ فرمت‌دهی (مثل strong) را در بر گرفته، نشانگر سایز را داخل آن می‌گذاریم
                // تا علامت بولد در Markdown همیشه سالم بماند.
                if (onlyChild && ['STRONG', 'EM', 'S', 'DEL'].includes(onlyChild.tagName)) {
                    onlyChild.insertBefore(document.createTextNode(`ckfs${px}Start`), onlyChild.firstChild);
                    onlyChild.appendChild(document.createTextNode('ckfsEnd'));
                    parent.insertBefore(onlyChild, span);
                    parent.removeChild(span);
                    continue;
                }

                parent.insertBefore(document.createTextNode(`ckfs${px}Start`), span);
                while (span.firstChild) {
                    parent.insertBefore(span.firstChild, span);
                }
                parent.insertBefore(document.createTextNode('ckfsEnd'), span);
                parent.removeChild(span);
            }

            const blocks = box.querySelectorAll('p, h1, h2, h3, h4, h5, h6, li, blockquote');
            for (const block of blocks) {
                const align = (block.style.textAlign || '').trim().toLowerCase();
                if (align === 'left' || align === 'right' || align === 'center' || align === 'justify') {
                    block.style.textAlign = '';
                    block.insertBefore(document.createTextNode(`ckal${align}End `), block.firstChild);
                }
            }

            return origToData(htmlProcessor.toView(box.innerHTML));
        };

        markdownProcessor.toView = (data) => {
            const viewFragment = origToView(data);
            if (typeof data !== 'string') {
                return viewFragment;
            }

            const hasMarkers = data.includes('ckal') || data.includes('ckfs') || data.includes('⟦align:') || data.includes('⟦fs:');
            if (!hasMarkers) {
                return viewFragment;
            }

            let html = htmlProcessor.toData(viewFragment);
            html = html.replace(/ckfs(\d{1,2})Start([\s\S]*?)ckfsEnd/g, '<span style="font-size:$1px;">$2</span>');
            html = html.replace(/⟦fs:(\d{1,2})px⟧([\s\S]*?)⟦\/fs⟧/g, '<span style="font-size:$1px;">$2</span>');

            const box = document.createElement('div');
            box.innerHTML = html;

            const blocks = box.querySelectorAll('p, h1, h2, h3, h4, h5, h6, li, blockquote');
            for (const block of blocks) {
                const match = block.innerHTML.match(/^\s*(?:ckal(left|right|center|justify)End ?|⟦align:(left|right|center|justify)⟧)/);
                if (match) {
                    block.innerHTML = block.innerHTML.replace(/^\s*(?:ckal(?:left|right|center|justify)End ?|⟦align:(?:left|right|center|justify)⟧)/, '');
                    block.style.textAlign = match[1] || match[2];
                }
            }

            return htmlProcessor.toView(box.innerHTML);
        };
    }
}

class ArvanMediaPlugin extends Plugin {
    static get pluginName() {
        return 'ArvanMediaPlugin';
    }

    init() {
        const editor = this.editor;
        const uploadUrl = editor.config.get('arvanUploadUrl');
        const csrfToken = editor.config.get('arvanCsrfToken');
        const setBusy = editor.config.get('arvanSetBusy');
        const setStatus = editor.config.get('arvanSetStatus');
        const localMediaOnly = editor.config.get('localMediaOnly') === true;
        let useArvanStorage = !localMediaOnly;

        editor.ui.componentFactory.add('toggleArvanStorage', () => {
            const button = new ButtonView(editor.locale);

            const syncButton = () => {
                button.set({
                    isOn: useArvanStorage,
                    label: useArvanStorage ? '☑ ذخیره در آروان' : '☐ ذخیره در هاست',
                    tooltip: localMediaOnly ? 'رسانه‌های این کارت فقط روی هاست ذخیره می‌شوند' : useArvanStorage ?
                        'آیا در ابرآروان ذخیره شود؟ بله (برای ذخیره در هاست کلیک کنید)' :
                        'آیا در ابرآروان ذخیره شود؟ خیر — ذخیره در public/images و public/videos (برای آروان کلیک کنید)',
                });
            };

            button.set({
                withText: true,
                isToggleable: true,
                isEnabled: !localMediaOnly,
            });
            syncButton();

            button.on('execute', () => {
                if (localMediaOnly) return;
                useArvanStorage = !useArvanStorage;
                syncButton();
            });

            return button;
        });

        if (uploadUrl && editor.plugins.has('FileRepository')) {
            editor.plugins.get('FileRepository').createUploadAdapter = (loader) => ({
                upload: () => loader.file.then((file) => {
                    const targetArvan = useArvanStorage;
                    const destLabel = targetArvan ? 'آروان' : 'هاست';
                    if (setBusy) setBusy(true);
                    if (setStatus) setStatus(`در حال آپلود تصویر «${file.name}» در ${destLabel}...`);

                    return uploadMediaFile(file, uploadUrl, csrfToken, targetArvan, (percent) => {
                            if (setStatus) setStatus(`در حال آپلود تصویر «${file.name}» در ${destLabel}: ${percent}%`);
                        })
                        .then((data) => {
                            if (setStatus) setStatus(`تصویر «${file.name}» در ${destLabel} ذخیره شد.`);
                            return { default: data.url };
                        })
                        .catch((err) => {
                            if (setStatus) setStatus(err.message, true);
                            throw err;
                        })
                        .finally(() => {
                            if (setBusy) setBusy(false);
                        });
                }),
                abort: () => {},
            });
        }

        editor.ui.componentFactory.add('uploadVideo', () => {
            const button = new ButtonView(editor.locale);
            let uploading = false;

            button.set({
                label: 'آپلود ویدیو',
                tooltip: 'آپلود ویدیو (MP4 / WebM)',
                icon: VIDEO_ICON,
                withText: false,
            });

            button.on('execute', () => {
                if (uploading || !uploadUrl) {
                    return;
                }

                const input = document.createElement('input');
                input.type = 'file';
                input.accept = 'video/mp4,video/webm,video/ogg,.mp4,.webm,.ogg,.m4v';

                input.addEventListener('change', async() => {
                    const file = input.files && input.files[0];
                    if (!file) {
                        return;
                    }

                    const targetArvan = useArvanStorage;
                    const destLabel = targetArvan ? 'آروان' : 'هاست';

                    uploading = true;
                    button.isEnabled = false;
                    if (setBusy) setBusy(true);
                    if (setStatus) setStatus(`در حال آپلود ویدیو «${file.name}» در ${destLabel}: 0%`);

                    try {
                        const data = await uploadMediaFile(file, uploadUrl, csrfToken, targetArvan, (percent) => {
                            if (setStatus) setStatus(`در حال آپلود ویدیو «${file.name}» در ${destLabel}: ${percent}%`);
                        });

                        editor.model.change((writer) => {
                            const paragraph = writer.createElement('paragraph');
                            const linkText = writer.createText(`🎬 ویدیو: ${data.name || file.name}`, {
                                linkHref: data.url,
                            });
                            writer.append(linkText, paragraph);
                            editor.model.insertContent(paragraph, editor.model.document.selection);
                        });

                        if (setStatus) setStatus(`ویدیو «${file.name}» در ${destLabel} ذخیره و به متن اضافه شد.`);
                        editor.editing.view.focus();
                    } catch (err) {
                        if (setStatus) setStatus((err && err.message) || 'خطا در آپلود ویدیو.', true);
                    } finally {
                        uploading = false;
                        button.isEnabled = true;
                        if (setBusy) setBusy(false);
                    }
                });

                input.click();
            });

            return button;
        });
    }
}

const sourceElement = document.querySelector('textarea#content');

if (sourceElement) {
    const form = sourceElement.closest('form');
    const submitButton = form ? form.querySelector('button[type="submit"]') : null;
    const requiredError = form ? form.querySelector('.editor-required-error') : null;
    const uploadStatus = form ? form.querySelector('.editor-upload-status') : null;
    const uploadUrl = sourceElement.dataset.mediaUploadUrl || '';
    const tokenInput = form ? form.querySelector('input[name="_token"]') : null;
    const csrfToken = tokenInput ? tokenInput.value : '';
    let editor = null;
    let sourceEditing = null;
    let ready = false;
    let submitted = false;
    let mediaUploading = false;

    const setSubmitDisabled = (disabled) => {
        if (submitButton) {
            submitButton.disabled = disabled;
        }
    };

    const setBusy = (busy) => {
        mediaUploading = busy;
        setSubmitDisabled(!ready || submitted || mediaUploading);
    };

    const setStatus = (message, isError = false) => {
        if (!uploadStatus) {
            return;
        }

        if (!message) {
            uploadStatus.hidden = true;
            uploadStatus.textContent = '';
            return;
        }

        uploadStatus.hidden = false;
        uploadStatus.style.color = isError ? '#dc2626' : '#16a34a';
        uploadStatus.textContent = message;
    };

    setSubmitDisabled(true);

    if (form) {
        form.dataset.editorReady = 'loading';
        form.addEventListener('submit', (event) => {
            if (!ready || submitted || mediaUploading) {
                event.preventDefault();
                return;
            }

            if (sourceEditing && sourceEditing.isSourceEditingMode) {
                sourceEditing.isSourceEditingMode = false;
            }

            const hasContent = editor ?
                editor.getData().trim() !== '' :
                sourceElement.value.trim() !== '';

            if (!hasContent) {
                event.preventDefault();

                if (requiredError) {
                    requiredError.hidden = false;
                }

                if (editor) {
                    editor.editing.view.focus();
                } else {
                    sourceElement.focus();
                }

                return;
            }

            if (requiredError) {
                requiredError.hidden = true;
            }

            if (editor) {
                editor.updateSourceElement();
            }

            submitted = true;
            setSubmitDisabled(true);
        }, true);
    }

    window.addEventListener('pageshow', () => {
        submitted = false;
        setSubmitDisabled(!ready || mediaUploading);
    });

    ClassicEditor.create(sourceElement, {
            ...persianEditorConfig,
            plugins: [
                Alignment,
                Autoformat,
                BlockQuote,
                Bold,
                Code,
                CodeBlock,
                Essentials,
                FontSize,
                Heading,
                HorizontalLine,
                Image,
                ImageInsert,
                ImageInsertViaUrl,
                ImageTextAlternative,
                ImageToolbar,
                ImageUploadEditing,
                ImageUploadUI,
                Italic,
                Link,
                List,
                Markdown,
                MarkdownFormatBridge,
                Paragraph,
                SourceEditing,
                CancelSourceEditing,
                ArvanMediaPlugin,
                Strikethrough,
                Table,
                TableToolbar,
            ],
            arvanUploadUrl: uploadUrl,
            localMediaOnly: sourceElement.dataset.mediaLocalOnly === 'true',
            arvanCsrfToken: csrfToken,
            arvanSetBusy: setBusy,
            arvanSetStatus: setStatus,
            toolbar: {
                items: [
                    'sourceEditing', 'cancelSourceEditing', '|',
                    'heading', 'fontSize', '|',
                    'bold', 'italic', 'strikethrough', '|',
                    'alignment', '|',
                    'numberedList', 'bulletedList', '|',
                    'link', 'blockQuote', 'code', 'codeBlock', '|',
                    'insertTable', 'insertImage', 'uploadVideo', 'toggleArvanStorage', '|',
                    'undo', 'redo',
                ],
                shouldNotGroupWhenFull: true,
            },
            heading: {
                options: [
                    { model: 'paragraph', title: 'پاراگراف', class: 'ck-heading_paragraph' },
                    { model: 'heading1', view: 'h1', title: 'عنوان ۱', class: 'ck-heading_heading1' },
                    { model: 'heading2', view: 'h2', title: 'عنوان ۲', class: 'ck-heading_heading2' },
                    { model: 'heading3', view: 'h3', title: 'عنوان ۳', class: 'ck-heading_heading3' },
                    { model: 'heading4', view: 'h4', title: 'عنوان ۴', class: 'ck-heading_heading4' },
                    { model: 'heading5', view: 'h5', title: 'عنوان ۵', class: 'ck-heading_heading5' },
                ],
            },
            fontSize: {
                options: [12, 14, 16, 'default', 18, 20, 24, 28, 32],
                supportAllValues: true,
            },
            alignment: {
                options: ['right', 'center', 'left', 'justify'],
            },
            image: {
                toolbar: ['imageTextAlternative'],
            },
            link: {
                addTargetToExternalLinks: false,
            },
            table: {
                contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'],
            },
            updateSourceElementOnDestroy: true,
        })
        .then((instance) => {
            editor = instance;
            sourceEditing = instance.plugins.get('SourceEditing');

            const markdownProcessor = instance.data.processor;
            const htmlProcessor = new HtmlDataProcessor(instance.data.viewDocument);

            sourceEditing.on('change:isSourceEditingMode', (event, name, active) => {
                if (active) {
                    instance.data.processor = htmlProcessor;
                }
            }, { priority: 'high' });

            sourceEditing.on('change:isSourceEditingMode', (event, name, active) => {
                if (!active) {
                    instance.data.processor = markdownProcessor;
                }
            }, { priority: 'low' });

            sourceElement.required = false;
            ready = true;
            sourceElement.dataset.editorReady = 'true';

            if (form) {
                form.dataset.editorReady = 'true';
            }

            setSubmitDisabled(false);
        })
        .catch((error) => {
            sourceElement.required = true;
            ready = true;
            sourceElement.dataset.editorReady = 'fallback';

            if (form) {
                form.dataset.editorReady = 'fallback';
            }

            setSubmitDisabled(false);
            console.error('CKEditor initialization failed; Markdown textarea remains available.', error);
        });
}

function initLandingContentForm(form) {
    const faqList = form.querySelector('[data-landing-faq-list]');
    const faqTemplate = form.querySelector('[data-landing-faq-template]');
    const addButton = form.querySelector('[data-landing-faq-add]');
    const submitButton = form.querySelector('button[type="submit"]');
    const faqLimit = Number(faqList.dataset.maxItems);
    const editors = new WeakMap();
    let nextIndex = faqList.childElementCount;
    let busy = false;
    let submitted = false;

    const updateActions = () => {
        const disabled = busy || submitted;
        form.dataset.editorReady = busy ? 'loading' : 'true';
        submitButton.disabled = disabled;
        addButton.disabled = disabled || faqList.childElementCount >= faqLimit;
        faqList.querySelectorAll('[data-landing-faq-remove]').forEach((button) => {
            button.hidden = false;
            button.disabled = disabled;
        });
    };

    const mountEditors = async (container) => {
        busy = true;
        updateActions();
        await Promise.all(Array.from(container.querySelectorAll('[data-landing-editor]'), async (source) => {
            const required = source.required;
            source.required = false;

            try {
                const editor = await ClassicEditor.create(source, {
                    ...persianEditorConfig,
                    label: source.labels[0].textContent.trim(),
                    plugins: [Autoformat, Bold, Essentials, Italic, Link, List, Markdown, Paragraph],
                    toolbar: ['bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', '|', 'undo', 'redo'],
                });
                editors.set(source, editor);
            } catch (error) {
                source.required = required;
                console.error('CKEditor initialization failed; Markdown textarea remains available.', error);
            }
        }));
        busy = false;
        updateActions();
    };

    addButton.hidden = false;
    addButton.addEventListener('click', () => {
        const row = faqTemplate.content.firstElementChild.cloneNode(true);
        row.querySelectorAll('input, textarea').forEach((field) => {
            const label = row.querySelector(`label[for="${field.id}"]`);
            field.id = field.id.replace('__index__', nextIndex);
            field.name = field.name.replace('__index__', nextIndex);
            label.htmlFor = field.id;
        });
        nextIndex += 1;
        faqList.append(row);
        mountEditors(row);
        row.querySelector('input').focus();
    });

    faqList.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-landing-faq-remove]');
        if (!button) return;

        const row = button.closest('[data-landing-faq-row]');
        const nextRow = row.nextElementSibling || row.previousElementSibling;
        busy = true;
        updateActions();

        try {
            await editors.get(row.querySelector('[data-landing-editor]'))?.destroy();
        } finally {
            row.remove();
            busy = false;
            updateActions();
            (nextRow?.querySelector('input') || addButton).focus();
        }
    });

    form.addEventListener('submit', (event) => {
        if (busy || submitted) {
            event.preventDefault();
            return;
        }

        submitted = true;
        updateActions();
    });

    window.addEventListener('pageshow', () => {
        submitted = false;
        updateActions();
    });

    mountEditors(form);
}

const landingContentForm = document.getElementById('landing-content-form');
if (landingContentForm) {
    initLandingContentForm(landingContentForm);
}
