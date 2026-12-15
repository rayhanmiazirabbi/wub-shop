<?php
/**
 * Options tools: export, import, reset and system status.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Core;

/**
 * Pure helpers behind the Tools tab. Imported data always goes through
 * `Options::sanitize()`, so a hand-edited file can never store unknown keys or
 * out-of-range values.
 */
final class Tools {

	/**
	 * Marker identifying an options export file.
	 */
	public const FORMAT = 'wub-shop-options';

	/**
	 * Wrap options for download.
	 *
	 * @param array<string, array<string, bool|int|string>> $options Resolved options.
	 * @param string                                        $version Theme version.
	 * @return array{format: string, version: string, options: array<string, array<string, bool|int|string>>}
	 */
	public static function export( array $options, string $version ): array {
		return array(
			'format'  => self::FORMAT,
			'version' => $version,
			'options' => $options,
		);
	}

	/**
	 * Validate an uploaded export and return clean options.
	 *
	 * @param mixed $payload Decoded JSON.
	 * @return array<string, array<string, bool|int|string>>|null Null when the file is not an options export.
	 */
	public static function parse_import( mixed $payload ): ?array {
		if ( ! is_array( $payload ) || self::FORMAT !== ( $payload['format'] ?? null ) || ! is_array( $payload['options'] ?? null ) ) {
			return null;
		}
		return Options::sanitize( $payload['options'] );
	}

	/**
	 * Keep non-empty system facts as key/value rows. Labels are translated in the admin app.
	 *
	 * @param array<string, string> $facts Machine key => value.
	 * @return list<array{key: string, value: string}>
	 */
	public static function status_rows( array $facts ): array {
		$rows = array();
		foreach ( $facts as $key => $value ) {
			if ( '' !== $value ) {
				$rows[] = array(
					'key'   => $key,
					'value' => $value,
				);
			}
		}
		return $rows;
	}
}
