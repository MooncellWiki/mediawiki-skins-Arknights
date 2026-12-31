<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\Arknights\Components;

use MediaWiki\Html\Html;
use MediaWiki\Linker\Linker;
use MediaWiki\User\User;
use MessageLocalizer;

/**
 * Header user area: notifications badges (Echo), the user dropdown and the
 * button that opens it.
 */
class ArknightsComponentUserMenu implements ArknightsComponent {

	public function __construct(
		private readonly MessageLocalizer $localizer,
		private readonly User $user,
		private readonly array $userMenuData,
		private readonly ?array $userPageLink,
		private readonly array $notificationsData,
		private readonly array $userInterfacePreferencesData
	) {
	}

	public function getTemplateData(): array {
		$isAnon = !$this->user->isRegistered();
		$isTemp = $this->user->isTemp();

		$userMenu = ( new ArknightsComponentMenu( $this->userMenuData ) )->getTemplateData();
		$notifications = $this->notificationsData
			? ( new ArknightsComponentMenu( $this->notificationsData ) )->getTemplateData()
			: null;
		$uiPrefs = $this->userInterfacePreferencesData
			? ( new ArknightsComponentMenu( $this->userInterfacePreferencesData ) )->getTemplateData()
			: null;
		if ( $uiPrefs ) {
			// MediaWiki core ships no `user-interface-preferences` message, so
			// Skin::getPortletData() falls back to the raw portlet name and the section ends up
			// headed by a literal "user-interface-preferences". Supply our own label.
			// (Not null/'' — LightnCandy resolves a missing key up the context stack, so an
			// empty label would inherit `label` from the user menu, i.e. the user name.)
			$uiPrefs['label'] = $this->localizer->msg( 'arknights-usermenu-preferences' )->text();
		}

		$label = $isAnon
			? $this->localizer->msg( 'arknights-usermenu-anon' )->text()
			: $this->user->getName();

		return [
			'is-anon' => $isAnon,
			'is-temp' => $isTemp,
			'is-registered' => !$isAnon,
			'username' => $isAnon ? '' : $this->user->getName(),
			'label' => $label,
			'msg-toggle' => $this->localizer->msg( 'arknights-usermenu-toggle' )->text(),
			'data-user-menu' => $userMenu,
			// Head of the card: the user page link lifted out of the personal tools (see
			// SkinArknights::runOnSkinTemplateNavigationHooks). Null → the head is plain text.
			'data-user-page' => $this->buildUserPageData(),
			'data-notifications' => $notifications && !$notifications['is-empty'] ? $notifications : null,
			'data-user-interface-preferences' => $uiPrefs && !$uiPrefs['is-empty'] ? $uiPrefs : null,
		];
	}

	private function buildUserPageData(): ?array {
		if ( !isset( $this->userPageLink['href'] ) ) {
			return null;
		}
		$linkClass = $this->userPageLink['link-class'] ?? [];
		$classes = [];
		if ( is_string( $linkClass ) ) {
			$classes = [ $linkClass ];
		} elseif ( is_array( $linkClass ) ) {
			foreach ( $linkClass as $key => $val ) {
				if ( is_int( $key ) && is_string( $val ) ) {
					$classes[] = $val;
				} elseif ( is_string( $key ) && $val ) {
					$classes[] = $key;
				}
			}
		}
		$class = trim( implode( ' ', $classes ) );
		$tooltipOptions = ( $this->userPageLink['exists'] ?? true ) ? [] : [ 'nonexisting' ];

		return [
			'href' => $this->userPageLink['href'],
			'class' => $class !== '' ? $class : null,
			'html-attributes' => Html::expandAttributes(
				Linker::tooltipAndAccesskeyAttribs( 'pt-userpage', [], $tooltipOptions )
			),
		];
	}
}
