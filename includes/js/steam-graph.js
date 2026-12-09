/* Inline SVG interactions for steam_graph.php. No transport or dependencies. */
(function (window, document) {
    'use strict';

    // Loading this asset twice must not install a second set of handlers.
    if (window.SteamGraph && window.SteamGraph.inlineSVG === true) {
        window.SteamGraph.init();
        return;
    }

    var ROOT_SELECTOR = '.steam-graph[data-steam-graph]';
    var initialized = new WeakSet();

    function elements(root, selector) {
        return Array.prototype.slice.call(root.querySelectorAll(selector));
    }

    function actionKey(event) {
        return event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar';
    }

    function closest(target, selector) {
        var element = target && (target.nodeType === 1 ? target : target.parentElement);
        return element && element.closest ? element.closest(selector) : null;
    }

    function pointDetails(group, action) {
        var row = group.getAttribute('data-row');
        var series = group.getAttribute('data-series');
        return {
            action: action || 'edit',
            row: row === null ? null : Number(row),
            series: series === null ? null : Number(series),
            value: group.getAttribute('data-value') || '',
            annotation: group.getAttribute('data-annotation') || '',
            link: group.getAttribute('data-link') || ''
        };
    }

    function annotationURL(link, container) {
        if (!link || link === 'undefined' || /[\u0000-\u001f\u007f]/.test(link)) return null;
        try {
            var base = new URL(container.getAttribute('data-base-url') || document.baseURI, document.baseURI);
            var url = new URL(link, base.href);
            if (!/^https?:$/.test(url.protocol) || url.username || url.password) return null;
            // Explicit HTTP(S) links may leave the site. Relative links may not.
            if (!/^https?:\/\//i.test(link) && url.origin !== window.location.origin) return null;
            return url;
        } catch (error) { return null; }
    }

    function bind(container) {
        var svg = container.querySelector('svg');
        if (!svg || svg.closest(ROOT_SELECTOR) !== container || initialized.has(svg)) return false;

        var menu = svg.querySelector('[data-steam-graph-menu], [id="fg-add-menu"], [id$="-fg-add-menu"]');
        var menuDetail = null;
        var activeDetail = null;
        var activePie = null;
        var detailGroups = elements(svg, '[data-detail]');
        var pieGroups = elements(svg, '[data-pie], [data-pie-key]');
        var pieTips = elements(svg, '[data-pie-tip]');
        var pieRasters = elements(svg, '[data-pie-raster]');

        function openAnnotation(group, action) {
            var details = pointDetails(group, action);
            var url = annotationURL(details.link, container);
            if (url) {
                var opened = window.open(url.href, '_blank', 'noopener,noreferrer');
                if (opened) opened.opener = null;
            } else {
                // The original graph supplies the action; the embedding CMS owns editing.
                group.dispatchEvent(new CustomEvent('graph:annotation', {
                    detail: details, bubbles: true, cancelable: true
                }));
            }
        }

        function setDetail(group, active) {
            if (active) {
                if (activeDetail && activeDetail !== group && activeDetail !== menuDetail) {
                    activeDetail.classList.remove('is-active');
                    activeDetail.setAttribute('aria-expanded', 'false');
                }
                activeDetail = group;
                // The SWF promotes the hovered detail above its neighboring points.
                if (group.parentNode && group.parentNode.lastElementChild !== group) {
                    group.parentNode.appendChild(group);
                }
            }
            group.classList.toggle('is-active', active);
            group.setAttribute('aria-expanded', active ? 'true' : 'false');
            if (!active && activeDetail === group) activeDetail = null;
        }

        function closeMenu(returnFocus) {
            if (!menu) return;
            var oldDetail = menuDetail;
            menuDetail = null;
            menu.style.display = 'none';
            menu.setAttribute('visibility', 'hidden');
            menu.classList.remove('is-open');
            if (oldDetail) {
                setDetail(oldDetail, false);
                if (returnFocus) oldDetail.focus();
            }
        }

        function svgPoint(screenX, screenY) {
            var point = svg.createSVGPoint();
            point.x = screenX;
            point.y = screenY;
            var matrix = svg.getScreenCTM();
            return matrix ? point.matrixTransform(matrix.inverse()) : point;
        }

        function originOf(group) {
            var point = svg.createSVGPoint();
            var matrix = group.getScreenCTM();
            if (!matrix) return point;
            var screen = point.matrixTransform(matrix);
            return svgPoint(screen.x, screen.y);
        }

        function showMenu(group, event, keyboard) {
            if (!menu || group.getAttribute('data-menu') !== '1') return;
            if (menuDetail && menuDetail !== group) closeMenu(false);
            menuDetail = group;
            setDetail(group, true);
            var origin = originOf(group);
            var pointer = event && typeof event.clientX === 'number'
                ? svgPoint(event.clientX, event.clientY) : origin;
            var plotWidth = Number(svg.getAttribute('data-plot-width')) || 550;
            var x = origin.x;
            if (pointer.x > 56 + plotWidth - 90) x -= 90;
            menu.setAttribute('transform', 'translate(' + x + ' ' + pointer.y + ')');
            menu.style.display = 'inline';
            menu.setAttribute('visibility', 'visible');
            menu.classList.add('is-open');
            if (menu.parentNode && menu.parentNode.lastElementChild !== menu) menu.parentNode.appendChild(menu);
            if (keyboard) {
                var first = menu.querySelector('.fg-menu-add');
                if (first) first.focus();
            }
        }

        detailGroups.forEach(function (group) {
            if (!group.hasAttribute('tabindex')) group.setAttribute('tabindex', '0');
            if (!group.hasAttribute('role')) group.setAttribute('role', 'button');
            if (!group.hasAttribute('aria-label')) {
                group.setAttribute('aria-label', group.getAttribute('data-value') || 'Graph data point');
            }
            group.setAttribute('aria-expanded', 'false');
            group.addEventListener('pointerenter', function () { setDetail(group, true); });
            group.addEventListener('pointerleave', function () {
                if (menuDetail !== group) setDetail(group, false);
            });
            group.addEventListener('focusin', function () { setDetail(group, true); });
            group.addEventListener('focusout', function (event) {
                if (menuDetail !== group && !group.contains(event.relatedTarget)) setDetail(group, false);
            });
            group.addEventListener('pointerdown', function (event) {
                if (event.button !== 0) return;
                setDetail(group, true);
                if (closest(event.target, '.fg-annotation-edit')) return;
                if (group.getAttribute('data-menu') === '1') {
                    event.preventDefault();
                    showMenu(group, event, false);
                }
            });
            group.addEventListener('click', function (event) {
                if (closest(event.target, '.fg-annotation-edit')) {
                    event.preventDefault();
                    event.stopPropagation();
                    openAnnotation(group, 'edit');
                    closeMenu(false);
                }
            });
            group.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeMenu(false);
                    setDetail(group, false);
                } else if (actionKey(event)) {
                    event.preventDefault();
                    if (group.getAttribute('data-menu') === '1') showMenu(group, null, true);
                    else if (group.hasAttribute('data-annotation') || group.getAttribute('data-link')) {
                        openAnnotation(group, 'edit');
                    }
                }
            });
        });

        function pieIndex(group) {
            return group.hasAttribute('data-pie')
                ? group.getAttribute('data-pie') : group.getAttribute('data-pie-key');
        }

        function setPie(group, active) {
            var index = pieIndex(group);
            if (active) activePie = index;
            else if (activePie === index) activePie = null;
            else return;
            // Keep the original native raster state and its root-level callout together.
            pieRasters.forEach(function (raster) {
                raster.style.display = raster.getAttribute('data-pie-raster') === (activePie === null ? 'rest' : activePie)
                    ? 'inline' : 'none';
            });
            pieGroups.forEach(function (other) {
                var selected = activePie !== null && pieIndex(other) === activePie;
                other.classList.toggle('is-active', selected);
                other.setAttribute('aria-expanded', selected ? 'true' : 'false');
            });
            pieTips.forEach(function (tip) {
                var selected = activePie !== null && tip.getAttribute('data-pie-tip') === activePie;
                tip.classList.toggle('is-active', selected);
                tip.setAttribute('aria-hidden', selected ? 'false' : 'true');
            });
        }

        pieGroups.forEach(function (group) {
            if (!group.hasAttribute('tabindex')) group.setAttribute('tabindex', '0');
            if (!group.hasAttribute('role')) group.setAttribute('role', 'button');
            group.setAttribute('aria-expanded', 'false');
            group.addEventListener('pointerenter', function () { setPie(group, true); });
            group.addEventListener('pointerleave', function () { setPie(group, false); });
            group.addEventListener('focusin', function () { setPie(group, true); });
            group.addEventListener('focusout', function (event) {
                if (!group.contains(event.relatedTarget)) setPie(group, false);
            });
            group.addEventListener('pointerdown', function () { setPie(group, true); });
            group.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    setPie(group, false);
                } else if (actionKey(event)) {
                    event.preventDefault();
                    setPie(group, !group.classList.contains('is-active'));
                }
            });
        });

        if (menu) {
            closeMenu(false);
            elements(menu, '.fg-menu-add, .fg-menu-cancel').forEach(function (button) {
                button.setAttribute('tabindex', '0');
                button.setAttribute('role', 'button');
                function activate(event) {
                    event.preventDefault();
                    event.stopPropagation();
                    if (button.classList.contains('fg-menu-add') && menuDetail) openAnnotation(menuDetail, 'add');
                    closeMenu(event.type === 'keydown');
                }
                button.addEventListener('click', activate);
                button.addEventListener('keydown', function (event) {
                    if (actionKey(event)) activate(event);
                    else if (event.key === 'Escape') {
                        event.preventDefault();
                        closeMenu(true);
                    }
                });
            });
            svg.addEventListener('pointerdown', function (event) {
                if (menuDetail && !menu.contains(event.target) && !menuDetail.contains(event.target)) closeMenu(false);
            });
        }

        initialized.add(svg);
        return true;
    }

    /** Bind direct or descendant graph wrappers; return the number newly initialized. */
    function init(root) {
        root = root || document;
        if (!root.querySelectorAll) return 0;
        var containers = elements(root, ROOT_SELECTOR);
        if (root.matches && root.matches(ROOT_SELECTOR)) containers.unshift(root);
        var count = 0;
        containers.forEach(function (container) { if (bind(container)) count += 1; });
        return count;
    }

    window.SteamGraph = { init: init, inlineSVG: true };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { init(); }, { once: true });
    } else {
        init();
    }
}(window, document));
