/**
 * The thumbnails of the template lists.
 *
 * The PHP side (List_Table) prints a link and a lazily loaded, sandboxed iframe per row: the template as
 * the site renders it (Preview). This script only fits each iframe's height to its template, so a tall
 * template scrolls inside its thumbnail, and scrolls a focused thumbnail with the keyboard.
 */

import './list-preview.scss';

/**
 * A thumbnail's iframe.
 */
const FRAME_SELECTOR = '.abet-template-preview__frame';

/**
 * The link over a thumbnail, which has the focus.
 */
const LINK_SELECTOR = '.abet-template-preview__link';

/**
 * Make an iframe as tall as its template, so the thumbnail (its scroll container) can scroll through it.
 *
 * @param {HTMLIFrameElement} frame The thumbnail's iframe.
 */
const fit = (frame) => {
	let height = 0;
	try {
		const doc = frame.contentDocument;
		// A lazy iframe that has not loaded yet still shows about:blank.
		if (!doc || 'about:blank' === doc.URL) {
			return;
		}
		height = doc.documentElement.scrollHeight;
	} catch {
		// The site on another origin than the admin: keep the default height.
		return;
	}

	if (height > 0) {
		frame.style.blockSize = `${height}px`;
	}
};

/**
 * How far each key scrolls a focused thumbnail, as a function of its visible height.
 *
 * @type {Object<string, function(HTMLElement): number>}
 */
const SCROLL_KEYS = {
	ArrowDown: () => 40,
	ArrowUp: () => -40,
	PageDown: (element) => element.clientHeight,
	PageUp: (element) => -element.clientHeight,
	Home: (element) => -element.scrollHeight,
	End: (element) => element.scrollHeight,
};

/**
 * Scroll a focused thumbnail with the keyboard.
 *
 * The focus is on the link over the thumbnail, whose parent is the scroll container. Browsers do not
 * scroll a focused link's container with the arrow keys, so do it here, and only when there is something
 * to scroll - otherwise the keys keep scrolling the page.
 *
 * @param {KeyboardEvent} event The keydown event.
 */
const onKeyDown = (event) => {
	const element = event.target.matches?.(LINK_SELECTOR)
		? event.target.parentElement
		: null;
	const distance = SCROLL_KEYS[event.key];
	if (
		!element ||
		!distance ||
		event.altKey ||
		event.ctrlKey ||
		event.metaKey ||
		element.scrollHeight <= element.clientHeight
	) {
		return;
	}

	event.preventDefault();
	element.scrollBy({ top: distance(element) });
};

const list = document.getElementById('the-list');
if (list) {
	// `load` doesn't bubble: catch it on the way down. That also covers a row Quick Edit renders again.
	list.addEventListener(
		'load',
		(event) => event.target.matches?.(FRAME_SELECTOR) && fit(event.target),
		true
	);
	list.addEventListener('keydown', onKeyDown);

	// Thumbnails that loaded before this script ran.
	list.querySelectorAll(FRAME_SELECTOR).forEach(fit);
}
