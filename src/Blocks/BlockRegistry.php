<?php
/**
 * Registry of RayEtun Media Protection's editor blocks. Drives the admin "Blocks" hub screen —
 * one card per entry — and is filterable so the pro plugin adds its blocks to
 * the same hub without any change here.
 *
 * @package Rayetun\MarkGuard
 */

declare( strict_types=1 );

namespace Rayetun\MarkGuard\Blocks;

defined( 'ABSPATH' ) || exit;

final class BlockRegistry {

	/**
	 * @return array<int, array{id:string, name:string, title:string, description:string, icon:string, defaultsKey:string, pro:bool}>
	 */
	public static function all(): array {
		$blocks = [
			[
				'id'          => 'protected-gallery',
				'name'        => 'markguard/protected-gallery',
				'title'       => __( 'Protected Gallery', 'rayetun-media-protection' ),
				'description' => __( 'A photo grid. Clicking a photo opens a watermarked preview, and people you allow can download the original.', 'rayetun-media-protection' ),
				'icon'        => 'format-gallery',
				'defaultsKey' => 'gallery',
				'pro'         => false,
			],
			[
				'id'          => 'protected-download',
				'name'        => 'markguard/protected-download',
				'title'       => __( 'Protected Download', 'rayetun-media-protection' ),
				'description' => __( 'A download button for one file. Only the people you allow can download it.', 'rayetun-media-protection' ),
				'icon'        => 'download',
				'defaultsKey' => 'download',
				'pro'         => false,
			],
			[
				'id'          => 'protected-library',
				'name'        => 'markguard/protected-library',
				'title'       => __( 'Protected File Library', 'rayetun-media-protection' ),
				'description' => __( 'A list of files to download, such as a press kit or course materials, with a search box. Only the people you allow can download them.', 'rayetun-media-protection' ),
				'icon'        => 'portfolio',
				'defaultsKey' => 'library',
				'pro'         => false,
			],
		];

		/**
		 * Filters the registered RayEtun Media Protection blocks shown in the Blocks hub. Pro
		 * appends its blocks here.
		 *
		 * @param array<int, array<string, mixed>> $blocks
		 */
		return (array) apply_filters( 'markguard_blocks', $blocks );
	}
}
