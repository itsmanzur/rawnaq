/**
 * Before/After slider: drag, tap or use the arrow keys.
 */
(function () {
	'use strict';

	var KEYS = { ArrowLeft: -2, ArrowDown: -2, ArrowRight: 2, ArrowUp: 2, PageDown: -10, PageUp: 10 };

	function setup(root) {
		if (root._rawnaqBa) {
			return;
		}
		var stage = root.querySelector('.rawnaq-ba-stage');
		var handle = root.querySelector('.rawnaq-ba-handle');
		if (!stage || !handle) {
			return;
		}
		root._rawnaqBa = true;

		var vertical = root.classList.contains('is-vertical');
		var position = parseFloat(handle.getAttribute('aria-valuenow')) || 0;
		var dragging = false;

		function move(next) {
			position = Math.max(0, Math.min(100, next));
			root.style.setProperty('--ba-pos', position.toFixed(1) + '%');
			handle.setAttribute('aria-valuenow', String(Math.round(position)));
			root.classList.toggle('hides-before', position < 12);
			root.classList.toggle('hides-after', position > 88);
		}

		function toPointer(event) {
			var box = stage.getBoundingClientRect();
			move(vertical
				? ((event.clientY - box.top) / box.height) * 100
				: ((event.clientX - box.left) / box.width) * 100);
		}

		/** Lets other code, such as the block editor, keep the position. */
		function tell() {
			root.dispatchEvent(new CustomEvent('rawnaq-ba-change', { detail: Math.round(position) }));
		}

		function stop() {
			if (!dragging) {
				return;
			}
			dragging = false;
			root.classList.remove('is-dragging');
			tell();
		}

		stage.addEventListener('pointerdown', function (event) {
			if (event.pointerType === 'mouse' && event.button !== 0) {
				return;
			}
			dragging = true;
			root.classList.add('is-dragging');
			stage.setPointerCapture(event.pointerId);
			toPointer(event);
		});
		stage.addEventListener('pointermove', function (event) {
			if (dragging || (root.hasAttribute('data-follow') && event.pointerType === 'mouse')) {
				toPointer(event);
			}
		});
		stage.addEventListener('pointerup', stop);
		// The browser took over, to scroll the page.
		stage.addEventListener('pointercancel', stop);

		handle.addEventListener('keydown', function (event) {
			var next = event.key === 'Home' ? 0 : event.key === 'End' ? 100 : null;
			if (next === null && KEYS[event.key]) {
				var step = KEYS[event.key];
				// Down shows more of the picture on top, as the handle moves down.
				next = position + (vertical && /Arrow(Up|Down)/.test(event.key) ? -step : step);
			}
			if (next !== null) {
				event.preventDefault();
				move(next);
				tell();
			}
		});

		move(position);
	}

	function init(scope) {
		(scope || document).querySelectorAll('[data-rawnaq-ba]').forEach(setup);
	}

	window.rawnaqBeforeAfter = { init: init };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { init(); });
	} else {
		init();
	}

	function hookElementor() {
		window.elementorFrontend.hooks.addAction('frontend/element_ready/rawnaq_before_after.default', function ($scope) {
			init($scope[0]);
		});
	}
	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		hookElementor();
	} else {
		window.addEventListener('elementor/frontend/init', hookElementor);
	}
})();
