<?php

declare( strict_types=1 );

namespace IndexPilot\Tests\Admin;

use IndexPilot\Admin\OverviewPage;
use IndexPilot\Admin\ShortLinksPage;
use IndexPilot\Overview\TaskList;
use PHPUnit\Framework\TestCase;

final class OverviewPageTest extends TestCase {

	public function test_directory_lists_all_groups_and_screens_for_administrator(): void {
		$groups = OverviewPage::directory( static fn( string $cap ): bool => true );

		self::assertSame(
			array( 'content', 'promo', 'tech', 'settings' ),
			array_column( $groups, 'key' )
		);

		$slugs = array();

		foreach ( $groups as $group ) {
			self::assertNotSame( '', $group['title'] );
			self::assertNotSame( '', $group['description'] );
			self::assertNotEmpty( $group['items'] );

			foreach ( $group['items'] as $item ) {
				self::assertNotSame( '', $item['slug'] );
				self::assertNotSame( '', $item['title'] );
				self::assertNotSame( '', $item['description'] );
				self::assertNotSame( '', $item['keywords'] );
				$slugs[] = $item['slug'];
			}
		}

		// Все экраны из раскладки меню (кроме самого обзора) присутствуют в справочнике.
		self::assertSame( count( $slugs ), count( array_unique( $slugs ) ) );
		self::assertNotContains( OverviewPage::SLUG, $slugs );

		foreach ( array(
			'indexpilot-bulk',
			'indexpilot-audit',
			'indexpilot-links',
			'indexpilot-images',
			'indexpilot-authors',
			'indexpilot-patch',
			'indexpilot-queries',
			'indexpilot-topics',
			'indexpilot-stale',
			'indexpilot-promo-report',
			'indexpilot-promo',
			'indexpilot-ai',
			'indexpilot-redirect-rules',
			'indexpilot-404',
			'indexpilot-redirects',
			'indexpilot-health',
			'indexpilot-inspect',
			'indexpilot-search',
			'indexpilot-search-data',
			'indexpilot-ai-writer',
			'indexpilot-shortlinks',
			'indexpilot',
			'indexpilot-import',
		) as $expected_slug ) {
			self::assertContains( $expected_slug, $slugs );
		}
	}

	public function test_directory_hides_shortlinks_when_feature_is_disabled(): void {
		$groups = OverviewPage::directory( static fn( string $cap ): bool => true, false );
		$slugs  = array();

		foreach ( $groups as $group ) {
			foreach ( $group['items'] as $item ) {
				$slugs[] = $item['slug'];
			}
		}

		self::assertNotContains( ShortLinksPage::SLUG, $slugs );
	}

	public function test_directory_respects_user_capabilities(): void {
		$editor_caps = array( 'edit_others_posts', 'upload_files' );
		$groups      = OverviewPage::directory(
			static fn( string $cap ): bool => in_array( $cap, $editor_caps, true )
		);

		self::assertSame(
			array( 'content', 'promo', 'tech' ),
			array_column( $groups, 'key' ),
			'Группа «Настройки и перенос» скрывается целиком, если нет manage_options.'
		);

		$by_group = array();

		foreach ( $groups as $group ) {
			$by_group[ $group['key'] ] = array_column( $group['items'], 'slug' );
		}

		self::assertSame(
			array( 'indexpilot-bulk', 'indexpilot-images', 'indexpilot-authors', 'indexpilot-patch' ),
			$by_group['content']
		);
		self::assertSame(
			array( 'indexpilot-promo-report', 'indexpilot-ai' ),
			$by_group['promo']
		);
		self::assertSame(
			array( 'indexpilot-inspect', 'indexpilot-shortlinks' ),
			$by_group['tech']
		);
	}

	public function test_directory_is_empty_without_capabilities(): void {
		self::assertSame(
			array(),
			OverviewPage::directory( static fn( string $cap ): bool => false )
		);
	}

	public function test_priority_levels_cover_all_task_keys(): void {
		self::assertSame( 'setup', OverviewPage::priority( 'run_audit' ) );
		self::assertSame( 'setup', OverviewPage::priority( 'scan_links' ) );
		self::assertSame( 'high', OverviewPage::priority( 'broken_links' ) );
		self::assertSame( 'high', OverviewPage::priority( 'frequent_404' ) );
		self::assertSame( 'medium', OverviewPage::priority( 'duplicate_titles' ) );
		self::assertSame( 'normal', OverviewPage::priority( 'stale' ) );

		$valid = array( 'setup', 'high', 'medium', 'normal' );

		foreach ( TaskList::KEYS as $key ) {
			self::assertContains( OverviewPage::priority( $key ), $valid );
		}
	}
}
