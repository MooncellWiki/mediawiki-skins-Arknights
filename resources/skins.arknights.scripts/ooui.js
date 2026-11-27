/**
 * OOUI — keep dropdown menus and popups clear of the sticky header.
 *
 * OOUI fits menus / popups to the viewport (ClippableElement#clip, FloatableElement,
 * PopupWidget) and only knows about fixed chrome through OO.ui.getViewportSpacing(), which
 * is all zeros unless a skin overrides it. .ak-header is sticky at top: 0 with z-index
 * --ak-z-header, far above OOUI's menus, so a menu that flips upward (not enough room
 * below) is clipped to 7px under the viewport top and its first rows sit behind the
 * header — on Special:MovePage the namespace dropdown hid "(Main)" and you couldn't
 * scroll to it. Reporting the header's bottom edge as top spacing makes OOUI clip the
 * menu below the header instead (shorter, scrolls inside).
 *
 * OOUI arrives on its own schedule: as a page module (HTMLForm / special pages), or later
 * on demand (DiscussionTools, Echo, gadgets). Menus and popups open on a user action, so
 * install the override on the first pointerdown / keydown / focusin once OO.ui exists —
 * capture phase on document, ahead of OOUI's own handlers — and stop listening after.
 * Nothing here loads OOUI.
 */

const EVENTS = [ 'pointerdown', 'keydown', 'focusin' ];

/**
 * Bottom edge of the header in the viewport — the band it covers. The header is sticky,
 * so this is its height wherever the page is scrolled; never negative.
 *
 * @return {number}
 */
function headerInset() {
	const header = document.querySelector( '.ak-header' );
	return header ? Math.max( 0, Math.ceil( header.getBoundingClientRect().bottom ) ) : 0;
}

/**
 * @return {boolean} Whether OOUI was there to patch
 */
function patch() {
	const ui = window.OO && window.OO.ui;
	if ( !ui || typeof ui.getViewportSpacing !== 'function' ) {
		return false;
	}
	// Chain rather than replace: core's debug toolbar (mediawiki.debug) adds bottom spacing
	const base = ui.getViewportSpacing;
	ui.getViewportSpacing = function () {
		const spacing = base.apply( this, arguments );
		return Object.assign( {}, spacing, { top: Math.max( spacing.top, headerInset() ) } );
	};
	return true;
}

function init() {
	// Not registered on this wiki at all
	if ( !mw.loader.getState( 'oojs-ui-core' ) || patch() ) {
		return;
	}
	const onIntent = () => {
		if ( patch() ) {
			EVENTS.forEach( ( type ) => document.removeEventListener( type, onIntent, true ) );
		}
	};
	EVENTS.forEach( ( type ) => document.addEventListener( type, onIntent, true ) );
}

module.exports = { init };
