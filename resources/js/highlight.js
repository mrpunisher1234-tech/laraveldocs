import hljs from 'highlight.js';

window.hljs = hljs;
if (typeof window.highlightCodeBlocks === 'function') {
    window.highlightCodeBlocks(document);
}