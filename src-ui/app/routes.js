/**
 * Screens of the admin app. The rail renders from this list and the router
 * matches on the hash: #/<screen> or #/<screen>/<tab>.
 *
 * Six screens. "Who can download" (download rules) lives as a tab of Protected
 * Files, and store settings live as a tab of Settings, so related things sit
 * together. Old links (#/policies, #/integrations) keep working.
 */
import { __ } from '@wordpress/i18n';
import { home, image, lock, chartBar, cog, blockDefault } from '@wordpress/icons';

import Dashboard from '../dashboard/Dashboard';
import Watermarks from '../watermarks/Watermarks';
import FilesScreen from '../files/FilesScreen';
import Blocks from '../blockhub/Blocks';
import Analytics from '../analytics/Analytics';
import Settings from '../settings/Settings';

export const ROUTES = [
	{ key: 'dashboard', label: __( 'Dashboard', 'rayetun-media-protection' ), icon: home, component: Dashboard },
	{ key: 'watermarks', label: __( 'Watermarks', 'rayetun-media-protection' ), icon: image, component: Watermarks },
	{ key: 'files', label: __( 'Protected Files', 'rayetun-media-protection' ), icon: lock, component: FilesScreen },
	{ key: 'blocks', label: __( 'Blocks', 'rayetun-media-protection' ), icon: blockDefault, component: Blocks },
	{ key: 'analytics', label: __( 'Analytics', 'rayetun-media-protection' ), icon: chartBar, component: Analytics },
	{ key: 'settings', label: __( 'Settings', 'rayetun-media-protection' ), icon: cog, component: Settings },
];

export const DEFAULT_ROUTE = 'dashboard';

// Screens that moved in 1.1.0 → where they live now.
const LEGACY = {
	policies: [ 'files', 'rules' ],
	integrations: [ 'settings', 'store' ],
};

/** @return {{ key: string, sub: string }} */
export function parseHash() {
	const parts = window.location.hash.replace( /^#\/?/, '' ).split( '/' );
	let key = parts[ 0 ] || '';
	let sub = parts[ 1 ] || '';
	if ( LEGACY[ key ] ) {
		[ key, sub ] = LEGACY[ key ];
	}
	if ( ! ROUTES.some( ( r ) => r.key === key ) ) {
		return { key: DEFAULT_ROUTE, sub: '' };
	}
	return { key, sub };
}

export function routeFromHash() {
	return parseHash().key;
}

/** Navigate to a screen (and optionally one of its tabs). */
export function goTo( key, sub = '' ) {
	window.location.hash = sub ? `#/${ key }/${ sub }` : `#/${ key }`;
}
