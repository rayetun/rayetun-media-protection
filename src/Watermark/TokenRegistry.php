<?php
/**
 * Dynamic watermark token registry.
 *
 * Resolves placeholders such as {user_email} or {order_id} against a Context
 * so watermarks can be personalized per download. Built-in tokens are
 * registered on construction; the `markguard/register_tokens` action lets pro
 * and third-party code add more.
 *
 * @package Rayetun\MarkGuard
 */

declare( strict_types=1 );

namespace Rayetun\MarkGuard\Watermark;

defined( 'ABSPATH' ) || exit;

final class TokenRegistry {

	/** @var array<string, callable(Context):string> */
	private array $tokens = [];

	/** @var array<string, true> Tokens that describe a downloader (email, order, …). */
	private array $per_download = [];

	/**
	 * Register a token.
	 *
	 * @param string                   $token        Placeholder including braces, e.g. "{user_email}".
	 * @param callable(Context):string $resolver     Returns the replacement string for a given context.
	 * @param bool                     $per_download True when the value only exists for a download
	 *                                               (buyer email, order number, …).
	 */
	public function add( string $token, callable $resolver, bool $per_download = false ): void {
		$this->tokens[ $token ] = $resolver;
		if ( $per_download ) {
			$this->per_download[ $token ] = true;
		} else {
			unset( $this->per_download[ $token ] );
		}
	}

	/**
	 * Replace every registered token in $text using $context. Unknown
	 * placeholders are left untouched so authors see their typo rather than an
	 * empty string.
	 *
	 * With no downloader at all (an upload, a gallery preview) the per-download
	 * tokens are dropped together with the separator next to them, so one
	 * watermark design serves both: "© {site} · {user_email}" stamps
	 * "© example.com" on uploads and "© example.com · ann@example.com" on a
	 * download.
	 */
	public function resolve( string $text, Context $context ): string {
		if ( '' === $text || ! str_contains( $text, '{' ) ) {
			return $text;
		}
		$anonymous = $context->is_empty();
		$dropped   = false;
		foreach ( $this->tokens as $token => $resolver ) {
			if ( ! str_contains( $text, $token ) ) {
				continue;
			}
			if ( $anonymous && isset( $this->per_download[ $token ] ) ) {
				$text    = str_replace( $token, self::MARK, $text );
				$dropped = true;
				continue;
			}
			$text = str_replace( $token, (string) $resolver( $context ), $text );
		}
		return $dropped ? self::drop_marks( $text ) : $text;
	}

	/** Marker for a dropped token while the text is tidied. */
	private const MARK = "\u{1}";

	/**
	 * Remove dropped-token markers and the separator that joined each one to
	 * the text, then trim any separator left dangling at either end.
	 */
	private static function drop_marks( string $text ): string {
		$sep  = '[\x{00B7}\x{2022}|,\/\x{2013}\x{2014}:-]';
		$text = (string) preg_replace( '/\s*(?:' . $sep . '\s*)?\x{1}/u', '', $text );
		$text = (string) preg_replace( '/^\s*' . $sep . '\s*/u', '', $text );
		$text = (string) preg_replace( '/\s*' . $sep . '\s*$/u', '', $text );
		return trim( str_replace( self::MARK, '', $text ) );
	}

	/** @return string[] Registered token placeholders, for admin UI hints. */
	public function tokens(): array {
		return array_keys( $this->tokens );
	}

	/**
	 * Register the tokens that ship with RayEtun Media Protection core.
	 */
	public function register_defaults(): void {
		$this->add( '{user_email}', static fn( Context $c ): string => $c->user_email ?? 'guest', true );
		$this->add( '{user_id}', static fn( Context $c ): string => (string) ( $c->user_id ?? 0 ), true );
		$this->add( '{user_ip}', static fn( Context $c ): string => $c->request_ip ?? '0.0.0.0', true );
		$this->add( '{order_id}', static fn( Context $c ): string => (string) ( $c->order_id ?? 0 ), true );
		$this->add( '{date}', static fn( Context $c ): string => gmdate( 'Y-m-d' ) );
		$this->add( '{datetime}', static fn( Context $c ): string => gmdate( 'Y-m-d\TH:i:s\Z' ) );
		$this->add(
			'{site}',
			static function ( Context $c ): string {
				$host = function_exists( 'home_url' ) ? wp_parse_url( home_url(), PHP_URL_HOST ) : null;
				return is_string( $host ) ? $host : 'site';
			}
		);
		$this->add( '{download_id}', static fn( Context $c ): string => $c->download_signature ?? '', true );
	}
}
