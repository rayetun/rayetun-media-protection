<?php
/**
 * Read/write the dashboard switches. Each maps to an option group that holds
 * its master "enabled" flag (plus any extra config owned elsewhere).
 *
 * @package Rayetun\MarkGuard
 */

declare( strict_types=1 );

namespace Rayetun\MarkGuard\Support;

use Rayetun\MarkGuard\Integration\WatermarkSettings;

defined( 'ABSPATH' ) || exit;

final class FeatureFlags {

	public const AUTO_WATERMARK = 'autoWatermark';
	public const AUTO_PROTECT   = 'autoProtect';
	public const DETERRENTS     = 'deterrents';
	public const ECOMMERCE      = 'ecommerce';

	/** Stamp the default watermark on each download from a secure link. */
	public const PROTECTED_WATERMARK = 'protectedWatermark';

	private const OPTION_MAP = [
		self::AUTO_WATERMARK => 'markguard_auto_watermark',
		self::AUTO_PROTECT   => 'markguard_auto_protect',
		self::DETERRENTS     => 'markguard_deterrents',
		self::PROTECTED_WATERMARK => 'markguard_protected_watermark',
	];

	/** @return array<string, bool> */
	public function all(): array {
		return [
			self::AUTO_WATERMARK => $this->flag( self::OPTION_MAP[ self::AUTO_WATERMARK ] ),
			self::AUTO_PROTECT   => $this->flag( self::OPTION_MAP[ self::AUTO_PROTECT ] ),
			self::DETERRENTS     => $this->flag( self::OPTION_MAP[ self::DETERRENTS ] ),
			self::ECOMMERCE      => ( new WatermarkSettings() )->is_enabled(),
			self::PROTECTED_WATERMARK => $this->flag( self::OPTION_MAP[ self::PROTECTED_WATERMARK ] ),
		];
	}

	public static function keys(): array {
		return [ self::AUTO_WATERMARK, self::AUTO_PROTECT, self::DETERRENTS, self::ECOMMERCE, self::PROTECTED_WATERMARK ];
	}

	public function set( string $key, bool $enabled ): bool {
		if ( self::ECOMMERCE === $key ) {
			( new WatermarkSettings() )->set_enabled( $enabled );
			return true;
		}
		if ( ! isset( self::OPTION_MAP[ $key ] ) ) {
			return false;
		}
		$option = self::OPTION_MAP[ $key ];
		$data   = get_option( $option, [] );
		if ( ! is_array( $data ) ) {
			$data = [];
		}
		$data['enabled'] = $enabled;
		update_option( $option, $data, false );
		return true;
	}

	public function is_on( string $key ): bool {
		return ! empty( $this->all()[ $key ] );
	}

	private function flag( string $option ): bool {
		$data = get_option( $option, [] );
		return is_array( $data ) && ! empty( $data['enabled'] );
	}
}
