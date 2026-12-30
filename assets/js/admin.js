/**
 * CopyClickWP — Lógica de vista previa en vivo y confirmación de reseteo en ajustes
 *
 * @package CopyClickWP
 */
(function () {
	'use strict';

	function initAdminSettings() {
		var preModeInput = document.getElementById('ccwp_pre_mode');
		var inlineToggle = document.getElementById('ccwp_enable_inline');
		var badgeToggle = document.getElementById('ccwp_show_language_badge');
		var btnTextInput = document.getElementById('ccwp_button_text');
		var copiedTextInput = document.getElementById('ccwp_copied_text');
		var hoverTooltipInput = document.getElementById('ccwp_hover_tooltip_text');
		var themeSelect = document.getElementById('ccwp_theme');
		var customColorsBox = document.getElementById('ccwp_custom_colors');
		var bgColorInput = document.getElementById('ccwp_custom_bg');
		var textColorInput = document.getElementById('ccwp_custom_text');
		var accentColorInput = document.getElementById('ccwp_custom_accent');
		var resetForm = document.getElementById('ccwp-reset-form');

		var previewStage = document.getElementById('ccwp-live-preview-stage');
		var previewBlock = document.getElementById('ccwp-preview-block');
		var previewBadge = document.getElementById('ccwp-preview-badge');
		var previewBtn = document.getElementById('ccwp-preview-btn');
		var previewBtnLabel = document.getElementById('ccwp-preview-btn-label');
		var previewInline = document.getElementById('ccwp-preview-inline-code');

		if (!previewStage || !previewBlock) {
			return;
		}

		var previewTimer = null;
		var inlineTimer = null;

		/**
		 * Actualiza la vista previa en vivo cada vez que cambia un control.
		 */
		function updatePreview() {
			var mode = preModeInput ? preModeInput.value : 'hover';
			var theme = themeSelect ? themeSelect.value : 'dark';
			var showBadge = badgeToggle ? badgeToggle.checked : true;
			var enableInline = inlineToggle ? inlineToggle.checked : true;
			var btnText = (btnTextInput && btnTextInput.value.trim()) ? btnTextInput.value.trim() : 'Copiar';
			var copiedText = (copiedTextInput && copiedTextInput.value.trim()) ? copiedTextInput.value.trim() : '¡Copiado!';
			var hoverTooltip = hoverTooltipInput ? hoverTooltipInput.value.trim() : '';

			// Mostrar u ocultar pickers de tema personalizado.
			if (customColorsBox) {
				customColorsBox.classList.toggle('is-hidden', theme !== 'custom');
			}

			// Aplicar tema y modo al bloque de vista previa.
			previewStage.className = 'ccwp-preview-stage ccwp-theme-' + theme;
			previewStage.setAttribute('data-mode', mode);

			previewBlock.className = 'ccwp-block-wrap ccwp-mode-' + mode + ' ccwp-theme-' + theme + (showBadge ? ' ccwp-has-badge' : '');
			previewBlock.setAttribute('data-ccwp-hover-tooltip', hoverTooltip);

			if (previewBadge) {
				previewBadge.classList.toggle('is-hidden', !showBadge);
			}

			if (previewBtn && !previewBtn.classList.contains('is-copied') && previewBtnLabel) {
				previewBtnLabel.textContent = btnText;
			}

			if (previewInline) {
				var wasInlineCopied = previewInline.classList.contains('is-copied');
				previewInline.className = 'ccwp-inline-code ccwp-theme-' + theme + (enableInline ? '' : ' is-disabled') + (wasInlineCopied ? ' is-copied' : '');
				previewInline.setAttribute('data-ccwp-tooltip', wasInlineCopied ? copiedText : hoverTooltip);
			}

			// Inyectar variables CSS personalizadas en vivo.
			if (theme === 'custom') {
				if (bgColorInput) {
					previewStage.style.setProperty('--ccwp-custom-bg', bgColorInput.value);
				}
				if (textColorInput) {
					previewStage.style.setProperty('--ccwp-custom-text', textColorInput.value);
				}
				if (accentColorInput) {
					previewStage.style.setProperty('--ccwp-custom-accent', accentColorInput.value);
				}
			} else {
				previewStage.style.removeProperty('--ccwp-custom-bg');
				previewStage.style.removeProperty('--ccwp-custom-text');
				previewStage.style.removeProperty('--ccwp-custom-accent');
			}

			// Actualizar etiquetas hexadecimales junto a los pickers.
			var hexLabels = document.querySelectorAll('.ccwp-color-hex');
			for (var i = 0; i < hexLabels.length; i++) {
				var targetId = hexLabels[i].getAttribute('data-for');
				var inputEl = targetId ? document.getElementById(targetId) : null;
				if (inputEl) {
					hexLabels[i].textContent = inputEl.value;
				}
			}
		}

		/**
		 * Simula el feedback visual de copia (2 segundos) en la vista previa del bloque.
		 */
		function triggerPreviewButtonFeedback() {
			if (!previewBtn || !previewBtnLabel) {
				return;
			}
			var copiedText = (copiedTextInput && copiedTextInput.value.trim()) ? copiedTextInput.value.trim() : '¡Copiado!';
			var btnText = (btnTextInput && btnTextInput.value.trim()) ? btnTextInput.value.trim() : 'Copiar';

			if (previewTimer) {
				window.clearTimeout(previewTimer);
			}

			previewBtn.classList.add('is-copied');
			previewBlock.classList.add('is-copied');
			previewBtnLabel.textContent = copiedText;

			previewTimer = window.setTimeout(function () {
				previewBtn.classList.remove('is-copied');
				previewBlock.classList.remove('is-copied');
				previewBtnLabel.textContent = btnText;
				previewTimer = null;
			}, 2000);
		}

		/**
		 * Simula el tooltip del <code> en línea en la vista previa.
		 */
		function triggerPreviewInlineFeedback() {
			if (!previewInline || (inlineToggle && !inlineToggle.checked)) {
				return;
			}
			var copiedText = (copiedTextInput && copiedTextInput.value.trim()) ? copiedTextInput.value.trim() : '¡Copiado!';
			var hoverTooltip = hoverTooltipInput ? hoverTooltipInput.value.trim() : '';
			if (inlineTimer) {
				window.clearTimeout(inlineTimer);
			}
			previewInline.setAttribute('data-ccwp-tooltip', copiedText);
			previewInline.classList.add('is-copied');
			inlineTimer = window.setTimeout(function () {
				previewInline.classList.remove('is-copied');
				previewInline.setAttribute('data-ccwp-tooltip', hoverTooltip);
				inlineTimer = null;
			}, 2000);
		}

		// Eventos en controles del formulario.
		var watchedInputs = [
			preModeInput,
			inlineToggle,
			badgeToggle,
			btnTextInput,
			copiedTextInput,
			hoverTooltipInput,
			themeSelect,
			bgColorInput,
			textColorInput,
			accentColorInput
		];

		for (var i = 0; i < watchedInputs.length; i++) {
			if (!watchedInputs[i]) {
				continue;
			}
			watchedInputs[i].addEventListener('input', updatePreview);
			watchedInputs[i].addEventListener('change', updatePreview);
		}

		// Interactividad real en la vista previa.
		if (previewBtn) {
			previewBtn.addEventListener('click', function (event) {
				event.preventDefault();
				triggerPreviewButtonFeedback();
			});
		}

		previewBlock.addEventListener('click', function (event) {
			if (preModeInput && preModeInput.value === 'click' && !event.target.closest('.ccwp-copy-btn')) {
				triggerPreviewButtonFeedback();
			}
		});

		if (previewInline) {
			previewInline.addEventListener('click', triggerPreviewInlineFeedback);
			previewInline.addEventListener('keydown', function (event) {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					triggerPreviewInlineFeedback();
				}
			});
		}

		// Confirmación antes de restaurar valores por defecto.
		if (resetForm) {
			resetForm.addEventListener('submit', function (event) {
				var msg = (window.ccwpAdminL10n && window.ccwpAdminL10n.confirmReset)
					? window.ccwpAdminL10n.confirmReset
					: '¿Seguro que deseas restaurar los valores por defecto?';
				if (!window.confirm(msg)) {
					event.preventDefault();
				}
			});
		}

		// Estado inicial sincronizado.
		updatePreview();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAdminSettings);
	} else {
		initAdminSettings();
	}
})();
