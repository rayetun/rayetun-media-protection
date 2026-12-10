/**
 * Admin theme: light (default), dark, or "auto" (follow the operating system).
 *
 * The choice is stamped on <html data-mg-theme="…"> so modals, which WordPress
 * renders outside the app, pick up the same tokens. It is remembered per
 * browser in localStorage (instant on the next load) and saved to the user's
 * profile on the server (so a new browser starts with it too).
 */
import { mgFetch } from './api';

const KEY = 'mg-theme';
const VALID = [ 'light', 'dark', 'auto' ];

export function applyTheme( theme ) {
	const value = VALID.includes( theme ) ? theme : 'light';
	document.documentElement.setAttribute( 'data-mg-theme', value );
	try {
		window.localStorage.setItem( KEY, value );
	} catch ( e ) {
		/* localStorage unavailable: the server copy still persists it. */
	}
	return value;
}

export function storedTheme( serverValue ) {
	try {
		const stored = window.localStorage.getItem( KEY );
		if ( VALID.includes( stored ) ) {
			return stored;
		}
	} catch ( e ) {
		/* fall through */
	}
	return VALID.includes( serverValue ) ? serverValue : 'light';
}

export function currentTheme() {
	const value = document.documentElement.getAttribute( 'data-mg-theme' );
	return VALID.includes( value ) ? value : 'light';
}

/** True when the screen is actually showing dark right now. */
export function isDarkNow() {
	const theme = currentTheme();
	if ( theme === 'dark' ) {
		return true;
	}
	return theme === 'auto' && window.matchMedia && window.matchMedia( '( prefers-color-scheme: dark )' ).matches;
}

/** Apply and save to the user's profile. Saving is best-effort. */
export function saveTheme( theme ) {
	const value = applyTheme( theme );
	mgFetch( '/settings', { method: 'POST', data: { group: 'theme', theme: value } } ).catch( () => {} );
	return value;
}
