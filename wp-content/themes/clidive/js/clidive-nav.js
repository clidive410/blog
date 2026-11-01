/*!
 * Clidive header navigation: hamburger toggle for narrow screens.
 * Loaded in <head> so the "nav-js" class is set before the header is painted; the menu is only
 * collapsed (by style.css) when this script has run, so without JavaScript it stays expanded.
 */
(function (doc) {
	'use strict';

	doc.documentElement.className += ' nav-js';

	function init() {
		var button = doc.querySelector('.menu-toggle');
		var nav = button && doc.getElementById(button.getAttribute('aria-controls'));
		if (!nav) {
			return;
		}

		function setOpen(open) {
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
			nav.classList.toggle('is-open', open);
		}

		button.addEventListener('click', function () {
			setOpen(button.getAttribute('aria-expanded') !== 'true');
		});

		// Escape closes the open menu and returns focus to the button.
		doc.addEventListener('keydown', function (event) {
			if ((event.key === 'Escape' || event.key === 'Esc') && button.getAttribute('aria-expanded') === 'true') {
				setOpen(false);
				button.focus();
			}
		});
	}

	if (doc.readyState === 'loading') {
		doc.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}(document));
