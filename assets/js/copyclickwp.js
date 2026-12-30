/**
 * CopyClickWP — Motor frontend de copia de código
 * Sin dependencias externas, accesible (A11y), delegación de eventos y MutationObserver ligero.
 *
 * @package CopyClickWP
 */
(function () {
	'use strict';

	if (typeof window.ccwpConfig === 'undefined') {
		return;
	}

	var config = window.ccwpConfig;
	var FEEDBACK_DURATION = 2000;
	var liveRegion = null;
	var observerTimer = null;

	/**
	 * Mapa de alias comunes a etiquetas legibles para el badge de lenguaje.
	 */
	var LANGUAGE_MAP = {
		php: 'PHP',
		js: 'JS',
		javascript: 'JavaScript',
		jsx: 'JSX',
		ts: 'TypeScript',
		typescript: 'TypeScript',
		tsx: 'TSX',
		css: 'CSS',
		scss: 'SCSS',
		sass: 'SASS',
		less: 'LESS',
		html: 'HTML',
		markup: 'HTML',
		xml: 'XML',
		svg: 'SVG',
		bash: 'Bash',
		sh: 'Shell',
		shell: 'Shell',
		zsh: 'Zsh',
		powershell: 'PowerShell',
		ps1: 'PowerShell',
		sql: 'SQL',
		mysql: 'MySQL',
		json: 'JSON',
		yaml: 'YAML',
		yml: 'YAML',
		python: 'Python',
		py: 'Python',
		ruby: 'Ruby',
		rb: 'Ruby',
		go: 'Go',
		golang: 'Go',
		rust: 'Rust',
		rs: 'Rust',
		java: 'Java',
		kotlin: 'Kotlin',
		swift: 'Swift',
		c: 'C',
		cpp: 'C++',
		csharp: 'C#',
		cs: 'C#',
		markdown: 'Markdown',
		md: 'Markdown',
		ini: 'INI',
		toml: 'TOML',
		nginx: 'Nginx',
		apache: 'Apache',
		htaccess: '.htaccess',
		docker: 'Docker',
		dockerfile: 'Dockerfile',
		diff: 'Diff',
		graphql: 'GraphQL',
		plaintext: 'Texto',
		text: 'Texto'
	};

	/**
	 * Crea y devuelve la región aria-live="polite" compartida para lectores de pantalla.
	 *
	 * @return {HTMLElement}
	 */
	function getLiveRegion() {
		if (liveRegion && document.body.contains(liveRegion)) {
			return liveRegion;
		}
		liveRegion = document.createElement('div');
		liveRegion.className = 'ccwp-sr-only';
		liveRegion.setAttribute('role', 'status');
		liveRegion.setAttribute('aria-live', 'polite');
		liveRegion.setAttribute('aria-atomic', 'true');
		document.body.appendChild(liveRegion);
		return liveRegion;
	}

	/**
	 * Anuncia un mensaje a lectores de pantalla sin interferir visualmente.
	 *
	 * @param {string} message Mensaje a anunciar.
	 */
	function announce(message) {
		var region = getLiveRegion();
		region.textContent = '';
		window.setTimeout(function () {
			region.textContent = message;
		}, 30);
	}

	/**
	 * Comprueba si un elemento debe excluirse mediante .no-copy o por ya estar procesado.
	 *
	 * @param {Element} el Elemento a evaluar.
	 * @return {boolean}
	 */
	function isExcluded(el) {
		if (!el || el.nodeType !== 1) {
			return true;
		}
		if (el.hasAttribute('data-ccwp-initialized')) {
			return true;
		}
		if (el.closest('.no-copy') || el.closest('[data-no-copy="true"]')) {
			return true;
		}
		return false;
	}

	/**
	 * Detecta el lenguaje de un bloque <pre> o su <code> interno.
	 *
	 * @param {Element} preEl Elemento <pre>.
	 * @return {string} Nombre formateado del lenguaje o cadena vacía.
	 */
	function detectLanguage(preEl) {
		var codeEl = preEl.querySelector('code');
		var classNames = (preEl.className || '') + ' ' + (codeEl ? (codeEl.className || '') : '');
		var dataLang = preEl.getAttribute('data-language') || preEl.getAttribute('data-lang') ||
			(codeEl ? (codeEl.getAttribute('data-language') || codeEl.getAttribute('data-lang')) : '');

		var rawLang = '';

		if (dataLang) {
			rawLang = dataLang.trim().toLowerCase();
		} else {
			var match = classNames.match(/(?:^|\s)(?:language|lang)-([a-z0-9_+#.-]+)/i);
			if (match && match[1]) {
				rawLang = match[1].toLowerCase();
			} else {
				var brushMatch = classNames.match(/brush:\s*([a-z0-9_+#.-]+)/i);
				if (brushMatch && brushMatch[1]) {
					rawLang = brushMatch[1].toLowerCase();
				}
			}
		}

		if (!rawLang || rawLang === 'none' || rawLang === 'nohighlight') {
			return '';
		}

		if (Object.prototype.hasOwnProperty.call(LANGUAGE_MAP, rawLang)) {
			return LANGUAGE_MAP[rawLang];
		}

		return rawLang.toUpperCase();
	}

	/**
	 * Crea un elemento SVG seguro mediante DOM APIs (sin innerHTML).
	 *
	 * @param {string} type 'copy' o 'check'.
	 * @return {SVGSVGElement}
	 */
	function createIconSvg(type) {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS(ns, 'svg');
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('width', '14');
		svg.setAttribute('height', '14');
		svg.setAttribute('fill', 'none');
		svg.setAttribute('stroke', 'currentColor');
		svg.setAttribute('stroke-linecap', 'round');
		svg.setAttribute('stroke-linejoin', 'round');
		svg.setAttribute('aria-hidden', 'true');

		if (type === 'check') {
			svg.setAttribute('stroke-width', '2.5');
			var poly = document.createElementNS(ns, 'polyline');
			poly.setAttribute('points', '20 6 9 17 4 12');
			svg.appendChild(poly);
		} else {
			svg.setAttribute('stroke-width', '2');
			var rect = document.createElementNS(ns, 'rect');
			rect.setAttribute('x', '9');
			rect.setAttribute('y', '9');
			rect.setAttribute('width', '13');
			rect.setAttribute('height', '13');
			rect.setAttribute('rx', '2');
			rect.setAttribute('ry', '2');
			var path = document.createElementNS(ns, 'path');
			path.setAttribute('d', 'M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1');
			svg.appendChild(rect);
			svg.appendChild(path);
		}

		return svg;
	}

	/**
	 * Construye el botón accesible <button type="button"> para bloques <pre>.
	 *
	 * @return {HTMLButtonElement}
	 */
	function createCopyButton() {
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'ccwp-copy-btn';
		btn.setAttribute('aria-label', config.ariaCopy || 'Copiar código al portapapeles');

		var iconCopy = document.createElement('span');
		iconCopy.className = 'ccwp-icon-copy';
		iconCopy.setAttribute('aria-hidden', 'true');
		iconCopy.appendChild(createIconSvg('copy'));

		var iconCheck = document.createElement('span');
		iconCheck.className = 'ccwp-icon-check';
		iconCheck.setAttribute('aria-hidden', 'true');
		iconCheck.appendChild(createIconSvg('check'));

		var label = document.createElement('span');
		label.className = 'ccwp-btn-label';
		label.textContent = config.buttonText || 'Copiar';

		btn.appendChild(iconCopy);
		btn.appendChild(iconCheck);
		btn.appendChild(label);

		return btn;
	}

	/**
	 * Extrae y limpia el texto de un bloque <pre> o <code> antes de copiarlo.
	 *
	 * @param {Element} sourceEl Elemento fuente (<pre> o <code>).
	 * @return {string}
	 */
	function extractCleanText(sourceEl) {
		var isPre = sourceEl.tagName === 'PRE';
		var target = isPre ? (sourceEl.querySelector('code') || sourceEl) : sourceEl;
		var clone = target.cloneNode(true);

		// Elimina elementos propios de UI si existieran dentro del clon.
		var ownUi = clone.querySelectorAll('.ccwp-copy-btn, .ccwp-lang-badge');
		for (var i = 0; i < ownUi.length; i++) {
			ownUi[i].remove();
		}

		var rawText = '';

		if (config.stripLineNumbers) {
			// Soporte especial para tablas de Highlight.js Line Numbers (table.hljs-ln).
			var hljsTable = clone.querySelector('table.hljs-ln');
			if (hljsTable) {
				var codeCells = hljsTable.querySelectorAll('.hljs-ln-code');
				var lines = [];
				for (var c = 0; c < codeCells.length; c++) {
					lines.push(codeCells[c].textContent || '');
				}
				rawText = lines.join('\n');
			} else {
				var lineNumSelectors = [
					'.line-numbers-rows',
					'.hljs-ln-numbers',
					'.hljs-ln-n',
					'.prism-line-number',
					'.linenumber',
					'.line-number',
					'.ln',
					'.crayon-nums',
					'.enlighter-btn-raw'
				].join(',');

				var numNodes = clone.querySelectorAll(lineNumSelectors);
				for (var n = 0; n < numNodes.length; n++) {
					numNodes[n].remove();
				}
				rawText = clone.textContent || '';
			}
		} else {
			rawText = clone.textContent || '';
		}

		rawText = rawText.replace(/\r\n?/g, '\n');

		// Limpieza inteligente de prompts de terminal ($ y >) al inicio de cada línea.
		if (config.stripPrompts && isPre) {
			rawText = rawText
				.split('\n')
				.map(function (line) {
					return line.replace(/^(\s*)(?:\$|>)\s+/, '$1');
				})
				.join('\n');
		}

		// Elimina únicamente un salto de línea final sobrante.
		return rawText.replace(/\n$/, '');
	}

	/**
	 * Copia texto al portapapeles usando Clipboard API con fallback seguro para HTTP.
	 *
	 * @param {string} text Texto a copiar.
	 * @return {Promise<boolean>}
	 */
	function copyToClipboard(text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text).then(
				function () {
					return true;
				},
				function () {
					return fallbackCopy(text);
				}
			);
		}
		return Promise.resolve(fallbackCopy(text));
	}

	/**
	 * Fallback clásico seguro mediante textarea fuera de pantalla.
	 *
	 * @param {string} text Texto a copiar.
	 * @return {boolean}
	 */
	function fallbackCopy(text) {
		var textarea = document.createElement('textarea');
		textarea.value = text;
		textarea.setAttribute('readonly', '');
		textarea.style.position = 'fixed';
		textarea.style.top = '-9999px';
		textarea.style.left = '-9999px';
		textarea.style.opacity = '0';

		document.body.appendChild(textarea);

		var selection = document.getSelection();
		var savedRange = selection && selection.rangeCount > 0 ? selection.getRangeAt(0) : null;

		textarea.select();
		textarea.setSelectionRange(0, textarea.value.length);

		var success = false;
		try {
			success = document.execCommand('copy');
		} catch (e) {
			success = false;
		}

		document.body.removeChild(textarea);

		if (savedRange && selection) {
			selection.removeAllRanges();
			selection.addRange(savedRange);
		}

		return success;
	}

	/**
	 * Aplica feedback visual de 2 segundos en un botón de bloque <pre>.
	 *
	 * @param {HTMLButtonElement} btn Botón de copia.
	 */
	function showButtonFeedback(btn) {
		var label = btn.querySelector('.ccwp-btn-label');
		var wrap = btn.closest('.ccwp-block-wrap');
		if (btn._ccwpTimer) {
			window.clearTimeout(btn._ccwpTimer);
		}

		btn.classList.add('is-copied');
		if (wrap) {
			wrap.classList.add('is-copied');
		}
		if (label) {
			label.textContent = config.copiedText || '¡Copiado!';
		}
		announce(config.ariaCopied || 'Código copiado al portapapeles');

		btn._ccwpTimer = window.setTimeout(function () {
			btn.classList.remove('is-copied');
			if (wrap) {
				wrap.classList.remove('is-copied');
			}
			if (label) {
				label.textContent = config.buttonText || 'Copiar';
			}
			btn._ccwpTimer = null;
		}, FEEDBACK_DURATION);
	}

	/**
	 * Aplica feedback visual de 2 segundos mediante tooltip en un <code> en línea.
	 *
	 * @param {HTMLElement} codeEl Elemento <code> en línea.
	 */
	function showInlineFeedback(codeEl) {
		if (codeEl._ccwpTimer) {
			window.clearTimeout(codeEl._ccwpTimer);
		}

		codeEl.setAttribute('data-ccwp-tooltip', config.copiedText || '¡Copiado!');
		codeEl.classList.add('is-copied');
		announce(config.ariaCopied || 'Código copiado al portapapeles');

		codeEl._ccwpTimer = window.setTimeout(function () {
			codeEl.classList.remove('is-copied');
			codeEl.setAttribute('data-ccwp-tooltip', typeof config.hoverTooltipText === 'string' ? config.hoverTooltipText : '');
			codeEl._ccwpTimer = null;
		}, FEEDBACK_DURATION);
	}

	/**
	 * Mejora un bloque <pre> añadiendo wrapper, botón accesible y badge de lenguaje opcional.
	 *
	 * @param {HTMLElement} preEl Elemento <pre>.
	 */
	function enhancePreElement(preEl) {
		if (isExcluded(preEl) || !preEl.parentNode) {
			return;
		}

		preEl.setAttribute('data-ccwp-initialized', 'true');

		var wrap = document.createElement('div');
		var themeClass = 'ccwp-theme-' + (config.theme || 'dark');
		var modeClass = 'ccwp-mode-' + (config.preMode || 'hover');
		wrap.className = 'ccwp-block-wrap ' + themeClass + ' ' + modeClass;
		if (typeof config.hoverTooltipText === 'string' && config.hoverTooltipText.trim() !== '') {
			wrap.setAttribute('data-ccwp-hover-tooltip', config.hoverTooltipText.trim());
		}

		var langLabel = config.showLanguageBadge ? detectLanguage(preEl) : '';
		if (langLabel) {
			wrap.classList.add('ccwp-has-badge');
			var badge = document.createElement('span');
			badge.className = 'ccwp-lang-badge';
			badge.setAttribute('aria-hidden', 'true');
			badge.textContent = langLabel;
			wrap.appendChild(badge);
		}

		var btn = createCopyButton();
		wrap.appendChild(btn);

		preEl.parentNode.insertBefore(wrap, preEl);
		wrap.appendChild(preEl);
	}

	/**
	 * Mejora una etiqueta <code> en línea (no contenida dentro de <pre>).
	 *
	 * @param {HTMLElement} codeEl Elemento <code>.
	 */
	function enhanceInlineCode(codeEl) {
		if (!config.enableInline) {
			return;
		}
		if (isExcluded(codeEl) || codeEl.closest('pre')) {
			return;
		}
		if (!codeEl.textContent || !codeEl.textContent.trim()) {
			return;
		}

		codeEl.setAttribute('data-ccwp-initialized', 'true');
		codeEl.classList.add('ccwp-inline-code', 'ccwp-theme-' + (config.theme || 'dark'));
		codeEl.setAttribute('data-ccwp-tooltip', typeof config.hoverTooltipText === 'string' ? config.hoverTooltipText.trim() : '');

		if (!codeEl.hasAttribute('tabindex')) {
			codeEl.setAttribute('tabindex', '0');
		}
		if (!codeEl.hasAttribute('role')) {
			codeEl.setAttribute('role', 'button');
		}
		if (!codeEl.hasAttribute('aria-label')) {
			codeEl.setAttribute('aria-label', config.ariaCopyInline || 'Haz clic para copiar este fragmento de código');
		}
	}

	/**
	 * Escanea un contenedor del DOM y mejora todos los bloques objetivo encontrados.
	 *
	 * @param {ParentNode} root Nodo raíz a escanear.
	 */
	function scanAndEnhance(root) {
		if (!root || typeof root.querySelectorAll !== 'function') {
			return;
		}

		var selector = (config.selector && typeof config.selector === 'string') ? config.selector : 'pre, code';
		var elements;

		try {
			elements = root.querySelectorAll(selector);
		} catch (e) {
			elements = root.querySelectorAll('pre, code');
		}

		for (var i = 0; i < elements.length; i++) {
			var el = elements[i];
			if (el.tagName === 'PRE') {
				enhancePreElement(el);
			} else if (el.tagName === 'CODE') {
				enhanceInlineCode(el);
			} else if (!isExcluded(el)) {
				// Permite selectores personalizados (ej. .mi-codigo) tratándolos como bloque.
				if (el.querySelector('pre')) {
					enhancePreElement(el.querySelector('pre'));
				} else {
					enhanceInlineCode(el);
				}
			}
		}
	}

	/**
	 * Ejecuta la copia de un bloque <pre> y muestra feedback.
	 *
	 * @param {Element} wrap Contenedor .ccwp-block-wrap.
	 */
	function triggerPreCopy(wrap) {
		var preEl = wrap.querySelector('pre');
		var btn = wrap.querySelector('.ccwp-copy-btn');
		if (!preEl || !btn) {
			return;
		}

		var text = extractCleanText(preEl);
		copyToClipboard(text).then(function (ok) {
			if (ok) {
				showButtonFeedback(btn);
			} else {
				announce(config.ariaError || 'No se pudo copiar el código');
			}
		});
	}

	/**
	 * Ejecuta la copia de un <code> en línea y muestra su tooltip.
	 *
	 * @param {HTMLElement} codeEl Elemento <code> en línea.
	 */
	function triggerInlineCopy(codeEl) {
		var text = extractCleanText(codeEl);
		copyToClipboard(text).then(function (ok) {
			if (ok) {
				showInlineFeedback(codeEl);
			} else {
				announce(config.ariaError || 'No se pudo copiar el código');
			}
		});
	}

	/**
	 * Delegación de eventos de clic en document (soporte universal y contenido dinámico).
	 */
	function bindDelegatedEvents() {
		document.addEventListener('click', function (event) {
			var target = event.target;
			if (!target || target.nodeType !== 1) {
				return;
			}

			// 1. Clic en el botón flotante de copia.
			var btn = target.closest('.ccwp-copy-btn');
			if (btn) {
				var wrap = btn.closest('.ccwp-block-wrap');
				if (wrap) {
					event.preventDefault();
					triggerPreCopy(wrap);
				}
				return;
			}

			// 2. Clic directo sobre bloque <pre> en modo "click".
			if (config.preMode === 'click') {
				var clickWrap = target.closest('.ccwp-block-wrap.ccwp-mode-click');
				if (clickWrap && target.closest('pre')) {
					var selectedText = window.getSelection ? window.getSelection().toString() : '';
					if (!selectedText) {
						triggerPreCopy(clickWrap);
					}
					return;
				}
			}

			// 3. Clic directo sobre <code> en línea.
			var inlineCode = target.closest('.ccwp-inline-code');
			if (inlineCode) {
				var inlineSelection = window.getSelection ? window.getSelection().toString() : '';
				if (!inlineSelection) {
					triggerInlineCopy(inlineCode);
				}
			}
		});

		// Soporte de teclado (Enter / Espacio) para <code> en línea.
		document.addEventListener('keydown', function (event) {
			if (event.key !== 'Enter' && event.key !== ' ') {
				return;
			}
			var target = event.target;
			if (!target || target.nodeType !== 1) {
				return;
			}
			if (target.classList && target.classList.contains('ccwp-inline-code')) {
				event.preventDefault();
				triggerInlineCopy(target);
			}
		});
	}

	/**
	 * Observa inserciones dinámicas en el DOM (AJAX, pestañas, acordeones, Elementor, WPBakery).
	 */
	function observeDynamicContent() {
		if (typeof MutationObserver === 'undefined' || !document.body) {
			return;
		}

		var observer = new MutationObserver(function (mutations) {
			var shouldScan = false;

			for (var i = 0; i < mutations.length; i++) {
				var added = mutations[i].addedNodes;
				for (var j = 0; j < added.length; j++) {
					var node = added[j];
					if (node.nodeType === 1 && !node.classList.contains('ccwp-block-wrap') && !node.classList.contains('ccwp-sr-only')) {
						shouldScan = true;
						break;
					}
				}
				if (shouldScan) {
					break;
				}
			}

			if (!shouldScan) {
				return;
			}

			if (observerTimer) {
				window.clearTimeout(observerTimer);
			}
			observerTimer = window.setTimeout(function () {
				scanAndEnhance(document);
				observerTimer = null;
			}, 120);
		});

		observer.observe(document.body, {
			childList: true,
			subtree: true
		});
	}

	/**
	 * Inicialización del motor al estar listo el DOM.
	 */
	function init() {
		scanAndEnhance(document);
		bindDelegatedEvents();
		observeDynamicContent();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
