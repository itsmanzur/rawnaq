/**
 * Project editor: pick the pictures of the gallery from the media library.
 */
(function () {
	'use strict';

	var field = document.getElementById('rawnaq_cs_gallery');
	var text = window.rawnaqProjectGallery || {};
	if (!field || !window.wp || !wp.media) {
		return;
	}

	var strip = document.createElement('div');
	strip.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;margin:8px 0';
	var button = document.createElement('button');
	button.type = 'button';
	button.className = 'button';
	button.textContent = text.button;

	function urls() {
		return field.value.split(/[\r\n,]+/).map(function (url) { return url.trim(); }).filter(Boolean);
	}

	function draw() {
		strip.textContent = '';
		urls().forEach(function (url) {
			var picture = document.createElement('img');
			picture.src = url;
			picture.alt = '';
			picture.style.cssText = 'width:72px;height:54px;object-fit:cover';
			strip.appendChild(picture);
		});
	}

	var frame;
	button.addEventListener('click', function () {
		frame = frame || wp.media({ title: text.title, library: { type: 'image' }, multiple: 'add' });
		frame.off('select').on('select', function () {
			var list = urls();
			frame.state().get('selection').each(function (picture) {
				if (list.indexOf(picture.get('url')) === -1) {
					list.push(picture.get('url'));
				}
			});
			field.value = list.join('\n');
			draw();
		});
		frame.open();
	});

	field.addEventListener('input', draw);
	field.parentNode.insertBefore(button, field);
	field.parentNode.insertBefore(strip, field);
	draw();
})();
