<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\Arknights\Components;

use MessageLocalizer;

/**
 * Site footer: the link columns from MediaWiki:Arknights-footer-links, places (about /
 * privacy / disclaimer + hook additions), icons and the optional on-wiki description /
 * tagline messages.
 */
class ArknightsComponentFooter implements ArknightsComponent {

	/**
	 * @param MessageLocalizer $localizer
	 * @param array $footerData core's data-footer (or MW 1.47+ data-portlets footer sections)
	 * @param array[] $linkColumns FooterLinksParser::parse() output
	 */
	public function __construct(
		private readonly MessageLocalizer $localizer,
		private readonly array $footerData,
		private readonly array $linkColumns = []
	) {
	}

	private function parseMessage( string $key ): ?string {
		$msg = $this->localizer->msg( $key )->inContentLanguage();
		if ( !$msg->exists() || $msg->isDisabled() ) {
			return null;
		}
		$html = $msg->parse();
		return trim( $html ) !== '' ? $html : null;
	}

	/**
	 * Normalize a footer list section (`data-places` or `data-icons`) so every item has
	 * explicit `string|false` `id` and non-empty `html`, preventing Mustache from inheriting
	 * the enclosing list's `id` when an extension supplies an HTML-only item without an id.
	 *
	 * @param mixed $section
	 * @param string $defaultId
	 * @return array|null
	 */
	private static function normalizeListSection( mixed $section, string $defaultId ): ?array {
		if ( !is_array( $section ) ) {
			return null;
		}
		$items = [];
		foreach ( $section['array-items'] ?? [] as $item ) {
			if ( !is_array( $item ) || ( $item['html'] ?? '' ) === '' ) {
				continue;
			}
			$itemId = $item['id'] ?? null;
			$items[] = [
				// Use `false` (not `null` or `''`) when absent: `null` falls through to the
				// enclosing list's `id` in Mustache, while `''` is truthy in LightnCandy.
				'id' => is_string( $itemId ) && $itemId !== '' ? $itemId : false,
				'html' => $item['html'],
			];
		}
		if ( !$items ) {
			return null;
		}
		$className = $section['className'] ?? null;
		return [
			'id' => is_string( $section['id'] ?? null ) && $section['id'] !== ''
				? $section['id']
				: $defaultId,
			'className' => is_string( $className ) && $className !== '' ? $className : null,
			'array-items' => $items,
		];
	}

	public function getTemplateData(): array {
		return [
			'array-link-columns' => $this->linkColumns,
			'data-places' => self::normalizeListSection(
				$this->footerData['data-places'] ?? null,
				'footer-places'
			),
			'data-icons' => self::normalizeListSection(
				$this->footerData['data-icons'] ?? null,
				'footer-icons'
			),
			'html-footer-desc' => $this->parseMessage( 'arknights-footer-desc' ),
			'html-footer-tagline' => $this->parseMessage( 'arknights-footer-tagline' ),
		];
	}
}
