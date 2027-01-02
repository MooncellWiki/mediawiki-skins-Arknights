<?php

declare( strict_types=1 );

namespace MediaWiki\Skins\Arknights;

use MediaWiki\Linker\Linker;
use MediaWiki\Output\OutputPage;
use MediaWiki\Permissions\PermissionManager;
use MediaWiki\Skin\SkinComponentUtils;
use MediaWiki\Skins\Arknights\Components\ArknightsComponentFooter;
use MediaWiki\Skins\Arknights\Components\ArknightsComponentMainMenu;
use MediaWiki\Skins\Arknights\Components\ArknightsComponentMenuSidebar;
use MediaWiki\Skins\Arknights\Components\ArknightsComponentPageFooter;
use MediaWiki\Skins\Arknights\Components\ArknightsComponentPageHeading;
use MediaWiki\Skins\Arknights\Components\ArknightsComponentPageTools;
use MediaWiki\Skins\Arknights\Components\ArknightsComponentReadingPreferences;
use MediaWiki\Skins\Arknights\Components\ArknightsComponentTableOfContents;
use MediaWiki\Skins\Arknights\Components\ArknightsComponentUserMenu;
use MediaWiki\Skins\Arknights\Menu\FooterLinksParser;
use MediaWiki\Skins\Arknights\Menu\MenuItemDecorator;
use MediaWiki\Skins\Arknights\Menu\WikitextMenuParser;
use MediaWiki\SpecialPage\SpecialPage;
use MediaWiki\Utils\UrlUtils;
use SkinMustache;
use SkinTemplate;

/**
 * Skin subclass for Arknights (PRTS.wiki)
 *
 * @ingroup Skins
 */
class SkinArknights extends SkinMustache {

	/** Client-pref values understood by the theme switcher */
	public const THEMES = [ 'os', 'day', 'night' ];

	/**
	 * The `userpage` item lifted out of the user menu (it becomes the card's head), or null.
	 * Filled in runOnSkinTemplateNavigationHooks(), read in getTemplateData().
	 */
	private ?array $userPageLink = null;

	/**
	 * Whether core's built-in protection indicator (Article::showProtectionIndicator) was
	 * merged into the edit / viewsource tab icon, so getTemplateData() omits it from the
	 * top indicator row. Filled in runOnSkinTemplateNavigationHooks(), read in getTemplateData().
	 */
	private bool $mergedProtectionIndicator = false;

	private ?ReadingPreferences $readingPreferences = null;

	public function __construct(
		private readonly PermissionManager $permissionManager,
		private readonly UrlUtils $urlUtils,
		array $options = []
	) {
		if ( !isset( $options['name'] ) ) {
			$options['name'] = 'arknights';
		}
		parent::__construct( $options );
	}

	/**
	 * @inheritDoc
	 */
	public function initPage( OutputPage $out ): void {
		parent::initPage( $out );
		$out->addMeta( 'theme-color', (string)$this->getConfig()->get( 'ArknightsThemeColor' ) );
	}

	/**
	 * Add the reading preference classes (theme, sections, text sizes) and feature flags to
	 * <html>. These are the defaults, or for logged-in users what they saved without JS (a
	 * cookie, see ReadingPreferences); the
	 * inline script added in SkinHooks::onBeforePageDisplay swaps in what the visitor picked in
	 * this browser before the first paint.
	 *
	 * @inheritDoc
	 */
	public function getHtmlElementAttributes(): array {
		$attrs = parent::getHtmlElementAttributes();
		$config = $this->getConfig();

		// `<feature>-clientpref-<value>`, shared with Vector 2022 / Minerva for the theme so
		// on-wiki CSS can target one selector
		$prefs = $this->getReadingPreferences();
		$classes = $prefs->getHtmlClasses( $this->getUser(), $this->getRequest() );
		$themeDefault = $prefs->getDefault( 'skin-theme' );
		if ( $themeDefault !== 'os' ) {
			// Read by resources/design-system/client-prefs.js: what "restore defaults" goes back to
			$attrs['data-akds-theme-default'] = $themeDefault;
		}
		if ( $config->get( 'ArknightsSidebarFlyout' ) !== true ) {
			// Read by resources/design-system/sidebar-tree.js
			$attrs['data-akds-flyout'] = 'off';
		}

		$attrs['class'] = trim( ( $attrs['class'] ?? '' ) . ' ' . implode( ' ', $classes ) );
		return $attrs;
	}

	/**
	 * Map any configured value onto one of the supported theme keys.
	 * Also accepts the Citizen/Vector-style aliases auto|light|dark.
	 */
	public static function normalizeTheme( mixed $theme ): string {
		$map = [ 'auto' => 'os', 'light' => 'day', 'dark' => 'night' ];
		if ( is_string( $theme ) ) {
			$theme = $map[$theme] ?? $theme;
			if ( in_array( $theme, self::THEMES, true ) ) {
				return $theme;
			}
		}
		return 'os';
	}

	/**
	 * Decorate the navigation menus (icons) after every SkinTemplateNavigation hook has run.
	 *
	 * @param SkinTemplate $skin
	 * @param array &$content_navigation
	 */
	protected function runOnSkinTemplateNavigationHooks( SkinTemplate $skin, &$content_navigation ): void {
		$hadUserMenuUserPage = isset( $content_navigation['user-menu']['userpage'] );
		parent::runOnSkinTemplateNavigationHooks( $skin, $content_navigation );

		// Promote the watch star from the "more" dropdown to the views tabs (as Vector does)
		foreach ( [ 'watch', 'unwatch' ] as $key ) {
			if ( isset( $content_navigation['actions'][$key] ) ) {
				$content_navigation['views'][$key] = $content_navigation['actions'][$key];
				unset( $content_navigation['actions'][$key] );
			}
		}

		// The user page link is the head of the user card (a.ak-menu__head#pt-userpage), so the
		// name shows up once: lift and remove it from user-menu when core puts it there (MW 1.43),
		// or read it from user-page when core had already omitted it from user-menu before hooks
		// ran because this skin requests the `user-page` menu (MW 1.47+). Checking $hadUserMenuUserPage
		// avoids resurrecting a userpage link that a MW 1.43 hook intentionally removed.
		$this->userPageLink = null;
		if ( isset( $content_navigation['user-menu']['userpage'] )
			&& is_array( $content_navigation['user-menu']['userpage'] )
		) {
			$this->userPageLink = $content_navigation['user-menu']['userpage'];
			unset( $content_navigation['user-menu']['userpage'] );
		} elseif ( !$hadUserMenuUserPage
			&& isset( $content_navigation['user-page']['userpage'] )
			&& is_array( $content_navigation['user-page']['userpage'] )
		) {
			$this->userPageLink = $content_navigation['user-page']['userpage'];
		}

		// Core sets no `icon` on views / associated-pages in MW 1.43; MW 1.47 sets `edit`
		// and `editLock` on edit / viewsource. Merge core's page protection indicator into the
		// edit / viewsource icon when the tabs are visible so protected pages do not open an
		// extra indicator row above the title, and keep `editLock` reserved for protected pages.
		$this->mergedProtectionIndicator = false;
		if ( isset( $content_navigation['views'] ) && is_array( $content_navigation['views'] ) ) {
			$navTitle = $skin->getTitle();
			$protectionTitle = $this->findCoreProtectionIndicatorTitle();
			$tabsVisible = $navTitle !== null && ArknightsComponentPageTools::isTabsVisible(
				$this->getConfig(),
				$this->getUser(),
				$navTitle,
				$this->permissionManager
			);
			if ( $protectionTitle !== null && $tabsVisible ) {
				foreach ( [ 'edit', 've-edit', 'viewsource' ] as $key ) {
					if ( !isset( $content_navigation['views'][$key] )
						|| !is_array( $content_navigation['views'][$key] )
						|| isset( $content_navigation['views'][$key]['html'] )
						|| isset( $content_navigation['views'][$key]['link-html'] )
					) {
						continue;
					}
					$content_navigation['views'][$key]['icon'] = 'editLock';
					if ( $protectionTitle !== '' ) {
						$this->appendProtectionTooltip(
							$content_navigation['views'][$key],
							$key,
							$protectionTitle
						);
					}
					$this->mergedProtectionIndicator = true;
				}
			} elseif ( isset( $content_navigation['views']['viewsource'] )
				&& is_array( $content_navigation['views']['viewsource'] )
				&& ( $content_navigation['views']['viewsource']['icon'] ?? '' ) === 'editLock'
			) {
				// MW 1.47 core assigns `editLock` to viewsource unconditionally (even on
				// unprotected pages when anonymous editing is disabled); fall back to `wikiText`
				// so `editLock` unambiguously reflects edit protection and matches MW 1.43.
				$content_navigation['views']['viewsource']['icon'] = 'wikiText';
			}

			MenuItemDecorator::mapIcons( $content_navigation['views'], [
				'view' => 'eye',
				'edit' => 'edit',
				've-edit' => 'edit',
				'viewsource' => 'wikiText',
				'history' => 'history',
				'watch' => 'star',
				'unwatch' => 'unStar',
				'addsection' => 'speechBubbleAdd',
			] );
		}

		// Core ices most of #p-cactions with an icon but leaves purge bare, which shows now
		// that the actions sit in a card next to the fully-iconed toolbox.
		if ( isset( $content_navigation['actions'] ) && is_array( $content_navigation['actions'] ) ) {
			MenuItemDecorator::mapIcons( $content_navigation['actions'], [
				'purge' => 'reload',
			] );
		}

		if ( isset( $content_navigation['associated-pages'] )
			&& is_array( $content_navigation['associated-pages'] )
		) {
			$associated = &$content_navigation['associated-pages'];
			// Keys here are namespace names, so only the talk side has a fixed one — the
			// subject tab is `main` in article space but `project`, `user`, `file`, … in
			// every other. Whatever it is called, on a talk page it is a *return* to the
			// page you came from rather than a new destination, so it takes arrowPrevious.
			$navTitle = $skin->getTitle();
			$onTalkPage = $navTitle !== null && $navTitle->isTalkPage();
			foreach ( $associated as $key => $item ) {
				if ( !is_array( $item ) || !empty( $item['icon'] ) ) {
					continue;
				}
				$isTalkTab = $key === 'talk' || str_ends_with( (string)$key, '_talk' );
				if ( $isTalkTab ) {
					$associated[$key]['icon'] = 'speechBubbles';
				} else {
					$associated[$key]['icon'] = $onTalkPage ? 'arrowPrevious' : 'articleRedirect';
				}
			}
			unset( $associated );
		}

		$menus = [
			'user-interface-preferences', 'user-menu', 'user-page',
			'views', 'actions', 'associated-pages', 'variants',
		];
		foreach ( $menus as $menu ) {
			if ( isset( $content_navigation[$menu] ) && is_array( $content_navigation[$menu] ) ) {
				MenuItemDecorator::addIconsToMenuItems( $content_navigation[$menu] );
			}
		}
	}

	/**
	 * @inheritDoc
	 */
	public function getTemplateData(): array {
		$parentData = parent::getTemplateData();

		$config = $this->getConfig();
		$localizer = $this->getContext();
		$out = $this->getOutput();
		$title = $this->getTitle();
		$user = $this->getUser();

		$wikitextMenus = new WikitextMenuParser( $this->getContext(), $out, $title );
		$menuSidebar = new ArknightsComponentMenuSidebar( $config, $localizer, $wikitextMenus );
		$menuSidebarData = $menuSidebar->getTemplateData();

		$footerData = self::extractFooterData( $parentData );

		$components = [
			'data-main-menu' => new ArknightsComponentMainMenu(
				$config,
				$parentData['data-portlets-sidebar'] ?? [],
				$parentData['data-portlets']['data-languages'] ?? [],
				$menuSidebarData
			),
			'data-user-menu' => new ArknightsComponentUserMenu(
				$localizer,
				$user,
				$parentData['data-portlets']['data-user-menu'] ?? [],
				$this->userPageLink,
				$parentData['data-portlets']['data-notifications'] ?? [],
				$parentData['data-portlets']['data-user-interface-preferences'] ?? []
			),
			'data-page-heading' => new ArknightsComponentPageHeading(
				$localizer,
				$out,
				$title,
				$parentData['html-title-heading'] ?? '',
				$parentData['is-title-blank'] ?? false,
				$this->getShortUrl()
			),
			'data-page-tools' => new ArknightsComponentPageTools(
				$config,
				$localizer,
				$title,
				$user,
				$this->permissionManager,
				$parentData['data-portlets'] ?? [],
				self::extractToolbox( $parentData['data-portlets-sidebar'] ?? [] )
			),
			'data-toc' => new ArknightsComponentTableOfContents(
				$parentData['data-toc'] ?? [],
				$config
			),
			'data-page-footer' => new ArknightsComponentPageFooter(
				$footerData['data-info']
			),
			'data-footer' => new ArknightsComponentFooter(
				$localizer,
				$footerData,
				FooterLinksParser::parse( $this )
			),
		];

		foreach ( $components as $key => $component ) {
			$parentData[$key] = $component->getTemplateData();
		}

		$parentData['data-menu-sidebar'] = $menuSidebarData;
		$parentData['is-mainpage-view'] = $title->isMainPage() && $this->getActionName() === 'view';
		$parentData['toc-enabled'] = !$parentData['is-mainpage-view']
			&& !empty( $parentData['data-toc']['array-sections'] );
		$parentData['data-reading-prefs'] = $this->getReadingPreferencesData();
		$parentData['html-logo-icon-src'] = $this->getLogoIconSrc( $parentData['data-logos'] ?? [] );
		// Whitespace-only indicators (SMW's entity examiner holds a "\n" placeholder until its script finds
		// something) are trimmed to truly :empty, so chrome/page-header.css can collapse the row they sit in.
		// Core's protection indicator is dropped here once merged into the edit / viewsource button icon.
		$indicators = [];
		foreach ( $parentData['array-indicators'] ?? [] as $indicator ) {
			if ( !is_array( $indicator ) ) {
				continue;
			}
			$html = trim( $indicator['html'] ?? '' );
			if ( $this->mergedProtectionIndicator
				&& self::isCoreProtectionIndicator( (string)( $indicator['id'] ?? '' ), $html, true )
			) {
				continue;
			}
			$indicators[] = [ 'html' => $html ] + $indicator;
		}
		$parentData['array-indicators'] = $indicators;
		$parentData['has-indicators'] = !empty( $indicators );
		// Between announcements MediaWiki:Sitenotice is left as an empty shell (on PRTS an empty .nomobile
		// and an empty .mobileonly div around two transcluded subpages). .ak-sitenotice would still render
		// with its top padding — 12px above every page — so a notice that shows nothing is not output at all.
		// Nothing fills #siteNotice client-side here (no CentralNotice, no gadget touches it).
		if ( self::isBlankHtml( $parentData['html-site-notice'] ?? '' ) ) {
			$parentData['html-site-notice'] = null;
		}
		$parentData['html-header-tagline'] = $this->getOptionalMessageText( 'arknights-header-tagline' );

		if ( $parentData['toc-enabled'] ) {
			// Template data is only computed for the active skin, so it is safe to touch $out here.
			$out->addBodyClasses( 'ak-toc-enabled' );
		}
		if ( $menuSidebarData ) {
			$out->addBodyClasses( 'ak-menusidebar-enabled' );
		}

		return $parentData;
	}

	private function getReadingPreferences(): ReadingPreferences {
		$this->readingPreferences ??= new ReadingPreferences( $this->getConfig() );
		return $this->readingPreferences;
	}

	/**
	 * The header's reading preferences: the glasses icon (a link to the special page, which
	 * is what it stays without JS) and the panel it opens, holding the compact form.
	 */
	private function getReadingPreferencesData(): array {
		$prefs = $this->getReadingPreferences();
		$special = SpecialPage::getTitleFor( 'ReadingPreferences' );
		// Back to this page (with its query) after a no-JS submit, as the login link does
		$href = $special->getLocalURL( SkinComponentUtils::getReturnToParam(
			$this->getTitle(), $this->getRequest(), $this->getAuthority()
		) );
		$form = new ArknightsComponentReadingPreferences(
			$this->getContext(),
			$prefs,
			$prefs->getValues( $this->getUser(), $this->getRequest() ),
			$href
		);
		return [
			'href' => $href,
			'msg-label' => $this->msg( 'arknights-prefs' )->text(),
			'data-form' => $form->getTemplateData(),
		];
	}

	/**
	 * Icons for toolbox entries that arrive without one.
	 *
	 * Keyed by the *array key* the item is registered under, which is not always the `t-`
	 * id you see in the HTML: CiteThisPage registers `citethispage` with `id => t-cite`,
	 * Cargo registers `cargo-pagevalues` with `id => t-cargopagevalueslink`.
	 *
	 * Extensions that pick their own icon are left alone — SemanticMediaWiki asks for
	 * `database` on its browse link, so that is what it gets (the name only has to be in
	 * MenuItemDecorator::ICONS for the markup to be emitted).
	 */
	private const TOOLBOX_ICONS = [
		'recentchangeslinked' => 'recentChanges',
		'print' => 'printer',
		'contributions' => 'userContributions',
		'emailuser' => 'userTalk',
		'upload' => 'upload',
		'specialpages' => 'specialPages',
		'permalink' => 'link',
		'info' => 'infoFilled',
		'cargo-pagevalues' => 'table',
		'citethispage' => 'quotes',
		// Atom / RSS. `feeds` is core's nested wrapper (see makeToolbox); the icon is pushed
		// down onto each feed link by MenuItemDecorator.
		'feeds' => 'feed',
	];

	/**
	 * Decorate the sidebar *after* every SidebarBeforeOutput handler has run.
	 *
	 * This used to be a SidebarBeforeOutput handler of our own, which turned out to be a
	 * race we lose: CiteThisPage and SemanticMediaWiki add their toolbox entries from that
	 * very hook, and hook handlers run in load order, so with `wfLoadSkin( 'Arknights' )`
	 * sitting above those extensions in LocalSettings.php their items simply did not exist
	 * yet when we went looking for them — 引用此页 and 浏览属性 rendered without icons, and
	 * whether they did was a property of the wiki's config file rather than of this skin.
	 *
	 * Core runs the hook inside buildSidebar() and returns straight after, so overriding it
	 * here puts us last unconditionally. Both steps below are idempotent, which matters
	 * because core memoises the pre-decoration array and hands us a fresh copy every call.
	 *
	 * @return array
	 */
	public function buildSidebar(): array {
		$sidebar = parent::buildSidebar();

		if ( isset( $sidebar['TOOLBOX'] ) && is_array( $sidebar['TOOLBOX'] ) ) {
			MenuItemDecorator::mapIcons( $sidebar['TOOLBOX'], self::TOOLBOX_ICONS );
			self::extractSiteTools( $sidebar );
		}

		foreach ( $sidebar as &$menu ) {
			if ( is_array( $menu ) ) {
				MenuItemDecorator::addIconsToMenuItems( $menu );
			}
		}
		unset( $menu );

		return $sidebar;
	}

	/**
	 * Split the two site-level entries out of the toolbox into their own sidebar section.
	 *
	 * The toolbox as a whole travels to the title row's "more" card because everything in
	 * it acts on the page you are looking at — except these two, which act on the wiki.
	 * Citizen draws the same line with moveUploadToSiteTools() + addSiteTools().
	 *
	 * The section name becomes the portlet id: SkinTemplate maps TOOLBOX to `p-tb` by hand
	 * and runs every other section through `p-$name`, so `site-tools` arrives as
	 * `#p-site-tools`. It renders untitled (ArknightsComponentMainMenu drops the label) so
	 * it reads as a continuation of the navigation above it rather than a heading of its own.
	 *
	 * `upload` is only present when the visitor may actually upload; taking it when it is
	 * absent is not an error, the section just comes out one item shorter.
	 *
	 * @param array &$sidebar
	 */
	private static function extractSiteTools( array &$sidebar ): void {
		$siteTools = [];
		foreach ( [ 'specialpages', 'upload' ] as $key ) {
			if ( isset( $sidebar['TOOLBOX'][$key] ) ) {
				$siteTools[$key] = $sidebar['TOOLBOX'][$key];
				unset( $sidebar['TOOLBOX'][$key] );
			}
		}
		if ( $siteTools ) {
			$sidebar['site-tools'] = $siteTools;
		}
	}

	/**
	 * Resolve core's footer sections across MW 1.43 and MW 1.47+.
	 *
	 * MW 1.43 always populates $parentData['data-footer'] (`data-info`, `data-places`,
	 * `data-icons`). Starting in MW 1.47 (T318376), skins that declare any `footer-*`
	 * entry under skin.json's `menus` no longer receive `data-footer` — core instead
	 * emits those sections as portlets under `$parentData['data-portlets']['data-footer-*']`.
	 *
	 * @param array $parentData
	 * @return array{data-info: array, data-places: array, data-icons: array}
	 */
	private static function extractFooterData( array $parentData ): array {
		$footer = $parentData['data-footer'] ?? null;
		if ( is_array( $footer ) && $footer !== [] ) {
			return [
				'data-info' => is_array( $footer['data-info'] ?? null ) ? $footer['data-info'] : [],
				'data-places' => is_array( $footer['data-places'] ?? null ) ? $footer['data-places'] : [],
				'data-icons' => is_array( $footer['data-icons'] ?? null ) ? $footer['data-icons'] : [],
			];
		}

		$portlets = is_array( $parentData['data-portlets'] ?? null ) ? $parentData['data-portlets'] : [];
		$icons = is_array( $portlets['data-footer-icons'] ?? null ) ? $portlets['data-footer-icons'] : [];
		if ( $icons !== [] && empty( $icons['className'] ) ) {
			// Legacy SkinComponentFooter set className => 'noprint' on data-icons;
			// portlet data does not carry it (SkinVector22 adds noprint manually too).
			$icons['className'] = 'noprint';
		}

		return [
			'data-info' => is_array( $portlets['data-footer-info'] ?? null ) ? $portlets['data-footer-info'] : [],
			'data-places' => is_array( $portlets['data-footer-places'] ?? null ) ? $portlets['data-footer-places'] : [],
			'data-icons' => $icons,
		];
	}

	/**
	 * Pull the toolbox portlet out of the sidebar data so it can be rendered in the title
	 * row's "more" card instead — the same move as Citizen's
	 * SkinCitizen::extractPageToolsFromSidebar(). ArknightsComponentMainMenu skips the
	 * same id, so it is rendered once, in the card.
	 *
	 * @param array $sidebarData data-portlets-sidebar
	 * @return array the `p-tb` portlet, or [] when the wiki has no toolbox
	 */
	private static function extractToolbox( array $sidebarData ): array {
		$portlets = $sidebarData['array-portlets-rest'] ?? [];
		$first = $sidebarData['data-portlets-first'] ?? null;
		if ( is_array( $first ) ) {
			array_unshift( $portlets, $first );
		}
		foreach ( $portlets as $portlet ) {
			if ( is_array( $portlet )
				&& ( $portlet['id'] ?? '' ) === ArknightsComponentMainMenu::TOOLBOX_ID
			) {
				return $portlet;
			}
		}
		return [];
	}

	/**
	 * Short URL of the page being viewed, from $wgArknightsShortUrl ('$1' = page ID), or
	 * null when the feature is off or the title has no page behind it (special pages,
	 * pages that do not exist yet).
	 *
	 * A path such as '/id/$1' is expanded against the canonical server: the URL is meant to
	 * be pasted somewhere else, so it must not depend on how this request reached the wiki.
	 */
	private function getShortUrl(): ?string {
		$template = $this->getConfig()->get( 'ArknightsShortUrl' );
		$title = $this->getTitle();
		if ( !is_string( $template ) || $template === '' || $title === null || !$title->exists() ) {
			return null;
		}
		$url = str_replace( '$1', (string)$title->getArticleID(), $template );
		return $this->urlUtils->expand( $url, PROTO_CANONICAL );
	}

	/**
	 * Icon > svg > 1x, mirroring the fallback order of Vector/Citizen.
	 * Returns null (not '') when no logo is configured: MediaWiki's Mustache runtime
	 * treats '' as truthy inside {{#sections}}.
	 */
	private function getLogoIconSrc( array $logos ): ?string {
		foreach ( [ 'icon', 'svg', '1x' ] as $key ) {
			if ( !empty( $logos[$key] ) && is_string( $logos[$key] ) ) {
				return $logos[$key];
			}
		}
		return null;
	}

	/**
	 * Whether rendered HTML shows nothing: no text once tags, comments and entities are gone
	 * (whitespace, NBSP and zero-width spaces count as nothing), and no element that is visible
	 * without text (images, media, embeds, form controls).
	 */
	private static function isBlankHtml( string $html ): bool {
		$visible = 'img|svg|picture|video|audio|iframe|object|embed|canvas|input|button|select|textarea';
		if ( preg_match( "/<(?:$visible)\\b/i", $html ) ) {
			return false;
		}
		$text = html_entity_decode( strip_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return preg_replace( '/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', '', $text ) === '';
	}

	/**
	 * Whether an indicator entry is core's built-in protection indicator
	 * (Article::showProtectionIndicator) rather than a custom <indicator> or extension badge.
	 *
	 * @param string $id Raw indicator name (`protection-*`) or escaped DOM id
	 *   (`mw-indicator-protection-*`) when $isDomId is true.
	 * @param string $html Rendered indicator HTML
	 * @param bool $isDomId True when $id already carries the `mw-indicator-` prefix
	 */
	private static function isCoreProtectionIndicator(
		string $id,
		string $html,
		bool $isDomId = false
	): bool {
		$prefix = $isDomId ? 'mw-indicator-protection-' : 'protection-';
		if ( !str_starts_with( $id, $prefix ) ) {
			return false;
		}
		return preg_match(
			'/<a\b[^>]*\bclass=["\'][^"\']*\bmw-protection-indicator-icon--lock\b/i',
			$html
		) === 1;
	}

	/**
	 * Find core's protection indicator on OutputPage and return its decoded tooltip message
	 * (empty string if present without a title), or null when absent.
	 */
	private function findCoreProtectionIndicatorTitle(): ?string {
		foreach ( $this->getOutput()->getIndicators() as $name => $html ) {
			if ( !is_string( $name ) || !is_string( $html )
				|| !self::isCoreProtectionIndicator( $name, $html )
			) {
				continue;
			}
			if ( preg_match( '/<a\b[^>]*\btitle=(?:"([^"]*)"|\'([^\']*)\')/i', $html, $matches ) ) {
				$rawTitle = $matches[1] !== '' ? $matches[1] : ( $matches[2] ?? '' );
				return trim( html_entity_decode( $rawTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			}
			return '';
		}
		return null;
	}

	/**
	 * Append core's protection message to an edit / viewsource tab tooltip while preserving
	 * its accesskey and leaving the trailing `[key]` marker intact for
	 * `jquery.accessKeyLabel` to rewrite client-side.
	 *
	 * @param array &$item Content navigation entry in `$content_navigation['views']`
	 * @param string $key Menu key (`edit`, `ve-edit`, `viewsource`)
	 * @param string $protectionTitle Decoded protection tooltip text
	 */
	private function appendProtectionTooltip(
		array &$item,
		string $key,
		string $protectionTitle
	): void {
		$localizer = $this->getContext();
		$tooltipId = $item['single-id'] ?? $item['id'] ?? "ca-$key";
		$tooltipParams = $item['tooltip-params'] ?? [];
		$tooltipOption = ( isset( $item['exists'] ) && $item['exists'] === false )
			? 'nonexisting'
			: null;

		if ( isset( $item['title'] ) && is_string( $item['title'] ) && $item['title'] !== '' ) {
			$baseTitle = $item['title'];
		} else {
			$resolved = Linker::titleAttrib( $tooltipId, $tooltipOption, $tooltipParams, $localizer );
			$baseTitle = is_string( $resolved ) ? $resolved : '';
		}

		$combinedTitle = $baseTitle !== ''
			? rtrim( $baseTitle ) . "\n" . $protectionTitle
			: $protectionTitle;

		$allowAccessKey = empty( $item['tooltiponly'] )
			&& !in_array( $this->getActionName(), [ 'edit', 'submit' ], true );
		if ( $allowAccessKey ) {
			$accesskey = $item['accesskey'] ?? Linker::accesskey( $tooltipId, $localizer );
			if ( is_string( $accesskey ) && $accesskey !== '' ) {
				$combinedTitle .= $localizer->msg( 'word-separator' )->text()
					. $localizer->msg( 'brackets', $accesskey )->text();
				$item['accesskey'] = $accesskey;
			}
		}

		$item['title'] = $combinedTitle;
		// Keep `id` on the <li> untouched while stopping SkinComponentListItem /
		// SkinComponentLink from overwriting the merged `title` via `single-id`.
		$item['single-id'] = '';
	}

	/**
	 * Text of an optional interface message: null when missing, disabled ('-') or empty.
	 */
	private function getOptionalMessageText( string $key ): ?string {
		$msg = $this->msg( $key );
		if ( !$msg->exists() || $msg->isDisabled() ) {
			return null;
		}
		$text = trim( $msg->text() );
		return $text !== '' ? $text : null;
	}
}
