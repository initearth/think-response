(function () {
    'use strict';

    var index = [];
    var fuse = null;
    var layer = null;
    var searchLayer = null;
    var panel = document.getElementById('docs-search-panel');

    var options = {
        shouldSort: true,
        threshold: 0.6,
        location: 0,
        distance: 100,
        maxPatternLength: 32,
        minMatchCharLength: 1,
        keys: ['fqsen', 'name', 'summary', 'url']
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char];
        });
    }

    function debounce(fn, wait) {
        var timer;
        return function () {
            var context = this;
            var args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () {
                fn.apply(context, args);
            }, wait);
        };
    }

    function currentTheme() {
        var root = document.documentElement;
        if (root.classList.contains('dark')) {
            return 'dark';
        }
        var bodyBg = getComputedStyle(root).getPropertyValue('--scheme-body-bg').trim().toLowerCase();
        return bodyBg && bodyBg !== '#f7f7f7' && bodyBg !== 'transparent' ? 'dark' : 'light';
    }

    function highlightSignatureCode() {
        document.querySelectorAll('.docs-body code.phpdocumentor-code').forEach(function (code) {
            if (code.__docsSignatureHighlighted) {
                return;
            }
            code.__docsSignatureHighlighted = true;
            code.classList.add('layui-code');
            var text = code.textContent.replace(/\s+/g, ' ').trim();
            if (window.Prism && Prism.languages.php) {
                code.innerHTML = Prism.highlight(text, Prism.languages.php, 'php');
            } else {
                code.textContent = text;
            }
        });
    }

    function renderCode(pre, code, line) {
        if (!layui.code || !pre) {
            return;
        }

        pre.classList.add('layui-code');
        var config = {
            elem: pre,
            code: code,
            lang: 'php',
            highlighter: 'prism',
            theme: currentTheme(),
            ln: true,
            copy: true,
            langMarker: true,
            wordWrap: false,
            header: false,
            encode: true,
            codeRender: function (source, opts) {
                if (window.Prism && Prism.languages[opts.lang]) {
                    return Prism.highlight(source, Prism.languages[opts.lang], opts.lang);
                }
                return source;
            }
        };

        if (line) {
            config.highlightLine = {hl: {range: String(line)}};
        }

        if (pre.__docsCodeInst) {
            pre.__docsCodeInst.reload(config);
        } else {
            pre.__docsCodeInst = layui.code(config);
        }

        var target = pre.querySelector('.layui-code-hl, .layui-code .hl');
        if (target && target.scrollIntoView) {
            target.scrollIntoView({block: 'nearest'});
        }
    }

    function reloadCodeTheme() {
        var theme = currentTheme();
        document.querySelectorAll('.docs-source-code').forEach(function (pre) {
            if (pre.__docsCodeInst) {
                pre.__docsCodeInst.reload({theme: theme});
            }
        });
    }

    function initSourceModals() {
        document.querySelectorAll('[data-modal]').forEach(function (trigger) {
            if (trigger.__docsModalBound) {
                return;
            }
            trigger.__docsModalBound = true;

            trigger.addEventListener('click', function (event) {
                event.preventDefault();
                var modal = document.getElementById(trigger.dataset.modal);
                if (!modal) {
                    return;
                }
                modal.classList.add('phpdocumentor-modal__open');

                var pre = modal.querySelector('.docs-source-code');
                var src = trigger.dataset.src || (pre && pre.getAttribute('data-src'));
                if (!pre || !src) {
                    return;
                }

                var xhr = new XMLHttpRequest();
                xhr.open('GET', src.replace(/\\/g, '/'), true);
                xhr.onreadystatechange = function () {
                    if (xhr.readyState !== 4) {
                        return;
                    }
                    if (xhr.status < 400 && xhr.responseText) {
                        renderCode(pre, xhr.responseText, trigger.dataset.line);
                        return;
                    }
                    pre.textContent = xhr.status === 404
                        ? '✖ Error: File could not be found'
                        : '✖ Error ' + xhr.status + ' while fetching file: ' + xhr.statusText;
                };
                xhr.send(null);

                modal.querySelectorAll('[data-exit-button]').forEach(function (exit) {
                    exit.addEventListener('click', function (e) {
                        e.preventDefault();
                        modal.classList.remove('phpdocumentor-modal__open');
                    });
                });
            });
        });
    }

    function renderResults(query, list, empty) {
        if (!fuse) {
            list.innerHTML = '';
            empty.hidden = false;
            return;
        }
        var results = fuse.search(query, {limit: 25});
        list.innerHTML = '';
        empty.hidden = results.length > 0;
        results.forEach(function (result) {
            var li = document.createElement('li');
            var a = document.createElement('a');
            a.href = document.baseURI + result.url;
            var name = document.createElement('span');
            name.className = 'docs-search-name';
            name.textContent = result.name;
            var small = document.createElement('small');
            small.textContent = result.fqsen;
            a.appendChild(name);
            a.appendChild(small);
            li.appendChild(a);
            list.appendChild(li);
        });
    }

    function openSearch() {
        if (!layer || !panel) {
            return;
        }
        searchLayer = layer.open({
            type: 1,
            skin: 'docs-search-layer',
            title: '搜索 API',
            area: ['640px', '70%'],
            shade: 0.35,
            anim: 1,
            content: panel.innerHTML,
            success: function (layero) {
                var input = layero.find('[data-search-input]')[0];
                var list = layero.find('[data-search-results]')[0];
                var empty = layero.find('[data-search-empty]')[0];
                if (!input || !list || !empty) {
                    return;
                }
                input.addEventListener('input', debounce(function () {
                    renderResults(input.value, list, empty);
                }, 180));
                list.addEventListener('click', function () {
                    layer.close(searchLayer);
                });
                input.focus();
            },
            end: function () {
                searchLayer = null;
            }
        });
    }

    window.Search = {
        appendIndex: function (added) {
            index = index.concat(added || []);
        },
        init: function () {
            fuse = new Fuse(index, options);
        }
    };

    window.addEventListener('load', function () {
        Search.init();
        highlightSignatureCode();
        initSourceModals();

        var observer = new MutationObserver(debounce(reloadCodeTheme, 120));
        observer.observe(document.documentElement, {attributes: true, attributeFilter: ['style', 'class']});
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === '/' && !/INPUT|TEXTAREA/.test(document.activeElement.tagName)) {
            event.preventDefault();
            openSearch();
        }
        if (event.key === 'Escape' && searchLayer) {
            layer.close(searchLayer);
        }
    });

    layui.use(['layer', 'code'], function () {
        layer = layui.layer;
    });
})();
