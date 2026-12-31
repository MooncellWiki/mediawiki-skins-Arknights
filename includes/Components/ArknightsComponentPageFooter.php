<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\Arknights\Components;

/**
 * Last-modified / credits / copyright block rendered under the article body
 * (core's data-footer.data-info or MW 1.47+ data-portlets.data-footer-info).
 */
class ArknightsComponentPageFooter implements ArknightsComponent {

	public function __construct(
		private readonly array $footerInfoData
	) {
	}

	public function getTemplateData(): array {
		$items = [];
		foreach ( $this->footerInfoData['array-items'] ?? [] as $item ) {
			if ( !is_array( $item ) || ( $item['html'] ?? '' ) === '' ) {
				continue;
			}
			$itemId = $item['id'] ?? null;
			$items[] = [
				// Use `false` when absent: `null` inherits the parent list's `id` in Mustache,
				// while `''` is truthy in LightnCandy.
				'id' => is_string( $itemId ) && $itemId !== '' ? $itemId : false,
				'name' => $item['name'] ?? '',
				'html' => $item['html'],
			];
		}
		return $items ? [
			'id' => $this->footerInfoData['id'] ?? 'footer-info',
			'array-items' => $items,
		] : [];
	}
}
