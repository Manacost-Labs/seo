<?php
/**
 * Экран «Обзор».
 *
 * @package IndexPilot
 */

declare( strict_types=1 );

namespace IndexPilot\Admin;

use IndexPilot\Admin\Reports\AiReport;
use IndexPilot\Admin\Reports\AuditReport;
use IndexPilot\Admin\Reports\AuthorsReport;
use IndexPilot\Admin\Reports\ImagesReport;
use IndexPilot\Admin\Reports\LinksReport;
use IndexPilot\Admin\Reports\PromoReport;
use IndexPilot\Admin\Reports\QueriesReport;
use IndexPilot\Admin\Reports\RedirectsReport;
use IndexPilot\Admin\Reports\StaleReport;
use IndexPilot\Admin\Reports\TopicsReport;
use IndexPilot\Overview\Facts;
use IndexPilot\Overview\TaskList;
use IndexPilot\Plugin;

/**
 * Стартовый экран плагина: до пяти самых важных дел «что сделать сегодня»
 * и наглядный справочник всех разделов IndexPilot с быстрым поиском.
 *
 * Экран открывается быстро на сайте любого размера: он не обходит записи, а только считает строки
 * в таблицах аудита и ссылок и читает сохранённые состояния.
 */
final class OverviewPage {

	public const SLUG = 'indexpilot-overview';

	public const CAPABILITY = 'edit_others_posts';

	/**
	 * Уровни приоритета для задач «Что сделать сегодня».
	 */
	private const PRIORITIES = array(
		'run_audit'        => 'setup',
		'scan_links'       => 'setup',
		'broken_links'     => 'high',
		'dead_redirects'   => 'high',
		'frequent_404'     => 'high',
		'dead_outbound'    => 'high',
		'health_problems'  => 'high',
		'duplicate_titles' => 'medium',
		'no_description'   => 'medium',
		'redirect_chains'  => 'medium',
		'orphans'          => 'medium',
		'queries_cannibal' => 'medium',
	);

	/**
	 * Конструктор.
	 *
	 * @param Facts $facts Цифры из готовых данных аудита, ссылок и редиректов.
	 */
	public function __construct( private Facts $facts ) {
	}

	/**
	 * Подключает страницу.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add' ), 11 );
	}

	/**
	 * Добавляет пункт меню.
	 */
	public function add(): void {
		add_submenu_page(
			SettingsPage::SLUG,
			__( 'IndexPilot — обзор', 'indexpilot' ),
			__( 'Обзор', 'indexpilot' ),
			self::CAPABILITY,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Возвращает уровень важности дела для отображения значка приоритета.
	 *
	 * @param string $key Ключ дела из TaskList::KEYS.
	 * @return string setup, high, medium или normal.
	 */
	public static function priority( string $key ): string {
		return self::PRIORITIES[ $key ] ?? 'normal';
	}

	/**
	 * Справочник разделов IndexPilot, отфильтрованный по правам текущего пользователя.
	 *
	 * @param callable( string ): bool $can                Проверка права доступа пользователя.
	 * @param bool                     $shortlinks_enabled Включены ли короткие ссылки в настройках.
	 * @return list<array{
	 *     key: string,
	 *     title: string,
	 *     description: string,
	 *     items: list<array{slug: string, title: string, description: string, keywords: string}>
	 * }>
	 */
	public static function directory( callable $can, bool $shortlinks_enabled = true ): array {
		$groups = array();

		foreach ( self::catalog() as $group ) {
			$items = array();

			foreach ( $group['items'] as $item ) {
				if ( ShortLinksPage::SLUG === $item['slug'] && ! $shortlinks_enabled ) {
					continue;
				}

				if ( ! $can( $item['capability'] ) ) {
					continue;
				}

				$items[] = array(
					'slug'        => $item['slug'],
					'title'       => $item['title'],
					'description' => $item['description'],
					'keywords'    => $item['keywords'],
				);
			}

			if ( array() === $items ) {
				continue;
			}

			$groups[] = array(
				'key'         => $group['key'],
				'title'       => $group['title'],
				'description' => $group['description'],
				'items'       => $items,
			);
		}

		return $groups;
	}

	/**
	 * Полный каталог разделов плагина по группам меню.
	 *
	 * @return list<array{
	 *     key: string,
	 *     title: string,
	 *     description: string,
	 *     items: list<array{slug: string, capability: string, title: string, description: string, keywords: string}>
	 * }>
	 */
	private static function catalog(): array {
		return array(
			array(
				'key'         => 'content',
				'title'       => 'Контент',
				'description' => 'Заголовки, описания, картинки, ссылки и отчёты по материалам.',
				'items'       => array(
					array(
						'slug'        => BulkEditor::SLUG,
						'capability'  => 'edit_others_posts',
						'title'       => 'Массовый редактор',
						'description' => 'Быстрая правка SEO-заголовков и описаний сразу у многих записей и рубрик.',
						'keywords'    => 'заголовки описания таблица массово правка title description',
					),
					array(
						'slug'        => AuditReport::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Аудит',
						'description' => 'Дубли заголовков и описаний, пустые описания, лишние H1, короткие и старые записи.',
						'keywords'    => 'дубли пустые описания h1 короткие старые проверка аудит',
					),
					array(
						'slug'        => LinksReport::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Ссылки',
						'description' => 'Граф внутренних ссылок: битые ссылки и записи, на которые никто не ссылается.',
						'keywords'    => 'внутренние ссылки битые сироты граф перелинковка',
					),
					array(
						'slug'        => ImagesReport::SLUG,
						'capability'  => 'upload_files',
						'title'       => 'Картинки',
						'description' => 'Изображения медиатеки без подписи alt — заполнение пачкой прямо в таблице.',
						'keywords'    => 'картинки изображения фото alt медиатека подписи',
					),
					array(
						'slug'        => AuthorsReport::SLUG,
						'capability'  => 'edit_others_posts',
						'title'       => 'Авторы',
						'description' => 'Авторы статей с незаполненным профилем: фото, рассказ о себе, роль и ссылки.',
						'keywords'    => 'авторы профили редакция биография',
					),
					array(
						'slug'        => PatchReport::SLUG,
						'capability'  => 'edit_others_posts',
						'title'       => 'После патча',
						'description' => 'Гайды и колоды, которые не обновлялись с выхода последнего игрового патча.',
						'keywords'    => 'патч обновление гайды колоды устаревшие',
					),
					array(
						'slug'        => QueriesReport::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Запросы',
						'description' => 'Страницы на 5–15 месте, падение кликов и пересечение запросов по данным поиска.',
						'keywords'    => 'поисковые запросы позиции клики каннибализация google яндекс',
					),
					array(
						'slug'        => TopicsReport::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Карта тем',
						'description' => 'По каким классам и архетипам есть гайды, а каких тем и вопросов ещё не хватает.',
						'keywords'    => 'темы классы архетипы пробелы контент план',
					),
					array(
						'slug'        => StaleReport::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Без жизни',
						'description' => 'Старые страницы без кликов и ссылок: оставить, закрыть от индексации или перенести.',
						'keywords'    => 'мертвые старые страницы трафик без кликов чистка',
					),
				),
			),
			array(
				'key'         => 'promo',
				'title'       => 'Переходы',
				'description' => 'Рекламные блоки перехода, площадки и визиты из ИИ-ассистентов.',
				'items'       => array(
					array(
						'slug'        => PromoReport::SLUG,
						'capability'  => 'edit_others_posts',
						'title'       => 'Отчёт о переходах',
						'description' => 'Сколько кликов на площадки дали статьи — по дням, материалам и вариантам блоков.',
						'keywords'    => 'переходы клики статистика реклама отчёт',
					),
					array(
						'slug'        => PromoPage::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Площадки и блоки',
						'description' => 'Список площадок (Boosty, соцсети, партнёры) и правила показа блоков перехода.',
						'keywords'    => 'площадки блоки баннеры промо boosty соцсети',
					),
					array(
						'slug'        => AiReport::SLUG,
						'capability'  => 'edit_others_posts',
						'title'       => 'Ассистенты',
						'description' => 'Какие страницы читают ChatGPT, Perplexity, Claude и Алиса, и контрольные вопросы.',
						'keywords'    => 'ии ассистенты chatgpt perplexity claude алиса ai роботы',
					),
				),
			),
			array(
				'key'         => 'tech',
				'title'       => 'Техника',
				'description' => 'Редиректы, 404, самопроверка сайта, поисковики и служебные инструменты.',
				'items'       => array(
					array(
						'slug'        => RedirectsPage::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Редиректы',
						'description' => 'Перенаправления со старых адресов на новые: поиск, CSV и перенос из Redirection.',
						'keywords'    => 'редиректы перенаправления 301 302 правила url адреса csv',
					),
					array(
						'slug'        => NotFoundPage::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Журнал 404',
						'description' => 'Адреса с ошибкой «не найдено» с подсказкой цели и созданием редиректа в один клик.',
						'keywords'    => '404 ошибки не найдено битые адреса журнал редирект',
					),
					array(
						'slug'        => RedirectsReport::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Проверка редиректов',
						'description' => 'Цепочки, петли, неработающие цели и опубликованные записи под редиректом.',
						'keywords'    => 'редиректы цепочки петли проверка битые цели',
					),
					array(
						'slug'        => HealthPage::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Самопроверка',
						'description' => 'Проверка страниц из карты сайта, скорости ответа и мёртвых внешних ссылок и картинок.',
						'keywords'    => 'самопроверка здоровье ошибки внешние ссылки картинки видео',
					),
					array(
						'slug'        => HeadInspector::SLUG,
						'capability'  => 'edit_others_posts',
						'title'       => 'Проверить страницу',
						'description' => 'Разбор всех SEO-тегов в head любой страницы сайта: дубли и чужие плагины.',
						'keywords'    => 'проверить страницу head метатеги canonical og schema инспектор',
					),
					array(
						'slug'        => SearchEnginesPage::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Поисковики',
						'description' => 'Карта сайта, robots.txt, подтверждение прав, IndexNow и ручная отправка адресов.',
						'keywords'    => 'поисковики sitemap карта сайта robots indexnow google яндекс bing',
					),
					array(
						'slug'        => SearchDataPage::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Данные поиска',
						'description' => 'Подключение Google Search Console и Яндекс Вебмастера, загрузка статистики и индексации.',
						'keywords'    => 'данные поиска search console gsc вебмастер индексация ключи',
					),
					array(
						'slug'        => AiWriterPage::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'ИИ-помощник',
						'description' => 'Настройка модели, которая в редакторе заполняет описания, ключевые слова, FAQ и alt.',
						'keywords'    => 'ии помощник нейросеть ai api ключ генерация',
					),
					array(
						'slug'        => ShortLinksPage::SLUG,
						'capability'  => 'edit_others_posts',
						'title'       => 'Короткие ссылки',
						'description' => 'Свои короткие адреса /go/… со счётчиком переходов и UTM-метками.',
						'keywords'    => 'короткие ссылки go utm клики сокращатель',
					),
				),
			),
			array(
				'key'         => 'settings',
				'title'       => 'Настройки и перенос',
				'description' => 'Основные параметры плагина и импорт данных из других SEO-плагинов.',
				'items'       => array(
					array(
						'slug'        => SettingsPage::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Настройки',
						'description' => 'Шаблоны заголовков и описаний, индексация, разметка, соцсети и игровые словари.',
						'keywords'    => 'настройки шаблоны индексация разметка соцсети игры общие',
					),
					array(
						'slug'        => ImportPage::SLUG,
						'capability'  => 'manage_options',
						'title'       => 'Импорт',
						'description' => 'Безопасный перенос SEO-полей из AIOSEO, Rank Math и других плагинов.',
						'keywords'    => 'импорт перенос миграция aioseo rank math',
					),
				),
			),
		);
	}

	/**
	 * Дела: ключ => текст с числом, пояснение, отчёт и параметр списка в отчёте.
	 *
	 * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
	 */
	private function tasks(): array {
		return array(
			'run_audit'              => array( __( 'Проверьте сайт аудитом', 'indexpilot' ), __( 'Аудит ещё не запускался или остановлен на середине: без него неизвестно, у каких записей нет описания и повторяются заголовки.', 'indexpilot' ), AuditReport::SLUG, '' ),
			'scan_links'             => array( __( 'Обойдите записи для графа ссылок', 'indexpilot' ), __( 'Обход ещё не запускался или остановлен на середине: без него не видны битые ссылки и записи без входящих ссылок.', 'indexpilot' ), LinksReport::SLUG, '' ),
			/* translators: %d: число ссылок. */
			'broken_links'           => array( __( 'Битых внутренних ссылок: %d', 'indexpilot' ), __( 'Ссылки ведут на снятые с публикации записи или на адреса, которые не открываются.', 'indexpilot' ), LinksReport::SLUG, '' ),
			/* translators: %d: число редиректов. */
			'dead_redirects'         => array( __( 'Редиректов, цель которых не открывается: %d', 'indexpilot' ), __( 'Посетитель и поисковик попадают на страницу с ошибкой.', 'indexpilot' ), RedirectsReport::SLUG, '' ),
			/* translators: %d: число адресов. */
			'frequent_404'           => array( __( 'Частых адресов «не найдено» (404): %d', 'indexpilot' ), __( 'По этим адресам приходят снова и снова: поставьте редирект на похожую страницу.', 'indexpilot' ), NotFoundPage::SLUG, '' ),
			/* translators: %d: число адресов. */
			'dead_outbound'          => array( __( 'Мёртвых ссылок наружу, картинок и роликов: %d', 'indexpilot' ), __( 'Ссылка, картинка или ролик в тексте не открывается три проверки подряд.', 'indexpilot' ), HealthPage::SLUG, '' ),
			/* translators: %d: число страниц. */
			'health_problems'        => array( __( 'Страниц с проблемами по самопроверке: %d', 'indexpilot' ), __( 'Страница из карты сайта отвечает ошибкой, перенаправляет, долго открывается, почти пуста или архив выводит записи целиком.', 'indexpilot' ), HealthPage::SLUG, '' ),
			/* translators: %d: число страниц. */
			'duplicate_titles'       => array( __( 'Страниц с повторяющимся заголовком: %d', 'indexpilot' ), __( 'Поисковик не понимает, какую из одинаково названных страниц показывать.', 'indexpilot' ), AuditReport::SLUG, 'duplicate_title_hash' ),
			/* translators: %d: число страниц. */
			'no_description'         => array( __( 'Страниц без описания: %d', 'indexpilot' ), __( 'Описание пустое, и собрать его не из чего.', 'indexpilot' ), AuditReport::SLUG, 'no_description' ),
			/* translators: %d: число редиректов. */
			'redirect_chains'        => array( __( 'Цепочек и петель редиректов: %d', 'indexpilot' ), __( 'Редирект ведёт на адрес, с которого стоит ещё один редирект.', 'indexpilot' ), RedirectsReport::SLUG, '' ),
			/* translators: %d: число записей. */
			'orphans'                => array( __( 'Записей без входящих ссылок: %d', 'indexpilot' ), __( 'На такую запись не ссылается ни одна другая.', 'indexpilot' ), LinksReport::SLUG, '' ),
			/* translators: %d: число запросов. */
			'queries_cannibal'       => array( __( 'Запросов, по которым показываются две страницы сайта: %d', 'indexpilot' ), __( 'Страницы делят клики и стоят ниже, чем стояла бы одна: оставьте под запрос одну.', 'indexpilot' ), QueriesReport::SLUG, '' ),
			/* translators: %d: число страниц. */
			'queries_near_top'       => array( __( 'Страниц на 5–15 месте в Google: %d', 'indexpilot' ), __( 'Немного не хватает до первой пятёрки: обновите страницу под главный запрос.', 'indexpilot' ), QueriesReport::SLUG, '' ),
			/* translators: %d: число записей. */
			'thin'                   => array( __( 'Записей, где мало текста: %d', 'indexpilot' ), __( 'Текст короче нормы для своего типа записей.', 'indexpilot' ), AuditReport::SLUG, 'thin' ),
			/* translators: %d: число записей. */
			'h1'                     => array( __( 'Записей с лишним заголовком H1: %d', 'indexpilot' ), __( 'H1 — это название записи; в тексте его быть не должно.', 'indexpilot' ), AuditReport::SLUG, 'h1' ),
			/* translators: %d: число страниц. */
			'duplicate_descriptions' => array( __( 'Страниц с повторяющимся описанием: %d', 'indexpilot' ), __( 'У нескольких открытых страниц одно и то же описание.', 'indexpilot' ), AuditReport::SLUG, 'duplicate_description_hash' ),
			/* translators: %d: число записей. */
			'auto_description'       => array( __( 'Записей с описанием, собранным автоматически: %d', 'indexpilot' ), __( 'Описание, написанное вручную, обычно привлекает больше переходов.', 'indexpilot' ), AuditReport::SLUG, 'auto_description' ),
			/* translators: %d: число записей. */
			'stale'                  => array( __( 'Записей, которые давно не обновлялись: %d', 'indexpilot' ), __( 'Запись не менялась больше полутора лет: проверьте, не устарела ли она.', 'indexpilot' ), AuditReport::SLUG, 'stale' ),
		);
	}

	/**
	 * Подписи уровней приоритета для значков на карточках дел.
	 *
	 * @return array<string, string>
	 */
	private function priority_labels(): array {
		return array(
			'setup'  => __( 'Запустить', 'indexpilot' ),
			'high'   => __( 'Срочно', 'indexpilot' ),
			'medium' => __( 'Важно', 'indexpilot' ),
			'normal' => __( 'Улучшить', 'indexpilot' ),
		);
	}

	/**
	 * Печатает страницу.
	 */
	public function render(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$labels             = $this->tasks();
		$priority_labels    = $this->priority_labels();
		$tasks              = TaskList::pick( $this->facts->counts() );
		$linked             = current_user_can( 'manage_options' );
		$shortlinks_enabled = (bool) Plugin::instance()->settings()->general( 'shortlinks_enabled' );
		$groups             = self::directory(
			static fn( string $cap ): bool => current_user_can( $cap ),
			$shortlinks_enabled
		);

		echo '<div class="wrap indexpilot-overview" data-indexpilot-overview>';
		echo '<h1>' . esc_html__( 'IndexPilot — обзор', 'indexpilot' ) . '</h1>';
		echo '<p class="indexpilot-overview-subtitle">' . esc_html__( 'Срочные дела по сайту и быстрый переход ко всем инструментам плагина.', 'indexpilot' ) . '</p>';

		$this->render_tasks( $tasks, $labels, $priority_labels, $linked );
		$this->render_directory( $groups );

		echo '</div>';
	}

	/**
	 * Печатает блок «Что сделать сегодня».
	 *
	 * @param list<array{key: string, count: int}>                                $tasks           Выбранные дела.
	 * @param array<string, array{0: string, 1: string, 2: string, 3: string}>    $labels          Тексты дел.
	 * @param array<string, string>                                               $priority_labels Подписи значков приоритета.
	 * @param bool                                                                $linked          Показывать ли ссылки на отчёты.
	 */
	private function render_tasks( array $tasks, array $labels, array $priority_labels, bool $linked ): void {
		echo '<section class="indexpilot-overview-section" aria-labelledby="indexpilot-tasks-heading">';
		echo '<h2 id="indexpilot-tasks-heading">' . esc_html__( 'Что сделать сегодня', 'indexpilot' ) . '</h2>';

		if ( array() === $tasks ) {
			echo '<div class="indexpilot-all-clear" role="status">';
			echo '<strong>' . esc_html__( 'Всё в порядке.', 'indexpilot' ) . '</strong> ';
			echo esc_html__( 'Срочных дел нет: аудит, ссылки и редиректы проверены.', 'indexpilot' );
			echo '</div></section>';

			return;
		}

		echo '<p class="indexpilot-overview-lead">' . esc_html__( 'Самые важные дела по данным аудита, ссылок и редиректов. Сверху — то, что важнее.', 'indexpilot' ) . '</p>';
		echo '<ol class="indexpilot-task-list">';

		foreach ( $tasks as $task ) {
			list( $title, $hint, $page, $view ) = $labels[ $task['key'] ];

			$title    = sprintf( $title, $task['count'] );
			$url      = admin_url( 'admin.php?page=' . $page );
			$url      = '' === $view ? $url : add_query_arg( 'view', $view, $url );
			$priority = self::priority( $task['key'] );
			$badge    = $priority_labels[ $priority ] ?? $priority_labels['normal'];

			printf(
				'<li class="indexpilot-task-card" data-indexpilot-task="%1$s" data-priority="%2$s">',
				esc_attr( $task['key'] ),
				esc_attr( $priority )
			);
			echo '<div class="indexpilot-task-main">';
			echo '<div class="indexpilot-task-head">';
			printf(
				'<span class="indexpilot-badge indexpilot-badge--%1$s">%2$s</span>',
				esc_attr( $priority ),
				esc_html( $badge )
			);
			echo '<strong class="indexpilot-task-title">';

			if ( $linked ) {
				printf( '<a href="%1$s">%2$s</a>', esc_url( $url ), esc_html( $title ) );
			} else {
				echo esc_html( $title );
			}

			echo '</strong></div>';
			echo '<p class="indexpilot-task-hint description">' . esc_html( $hint ) . '</p>';
			echo '</div>';

			if ( $linked ) {
				printf(
					'<div class="indexpilot-task-action"><a href="%1$s" class="button button-secondary">%2$s</a></div>',
					esc_url( $url ),
					esc_html__( 'Открыть', 'indexpilot' )
				);
			}

			echo '</li>';
		}

		echo '</ol></section>';
	}

	/**
	 * Печатает справочник разделов IndexPilot с быстрым фильтром.
	 *
	 * @param list<array{
	 *     key: string,
	 *     title: string,
	 *     description: string,
	 *     items: list<array{slug: string, title: string, description: string, keywords: string}>
	 * }> $groups Доступные пользователю группы и экраны.
	 */
	private function render_directory( array $groups ): void {
		if ( array() === $groups ) {
			return;
		}

		echo '<section class="indexpilot-overview-section indexpilot-directory" aria-labelledby="indexpilot-directory-heading" data-indexpilot-directory>';
		echo '<div class="indexpilot-directory-head">';
		echo '<h2 id="indexpilot-directory-heading">' . esc_html__( 'Разделы IndexPilot', 'indexpilot' ) . '</h2>';
		echo '<div class="indexpilot-directory-search">';
		echo '<label class="screen-reader-text" for="indexpilot-nav-filter">' . esc_html__( 'Найти раздел или инструмент', 'indexpilot' ) . '</label>';
		printf(
			'<input type="search" id="indexpilot-nav-filter" class="regular-text" placeholder="%s" autocomplete="off" data-indexpilot-nav-filter>',
			esc_attr__( 'Найти раздел: редирект, 404, ссылки, картинки…', 'indexpilot' )
		);
		echo '<button type="button" class="button button-link indexpilot-filter-clear" data-indexpilot-nav-clear hidden>' . esc_html__( 'Сбросить', 'indexpilot' ) . '</button>';
		echo '</div></div>';

		echo '<p class="indexpilot-directory-status" data-indexpilot-nav-status aria-live="polite"></p>';
		echo '<div class="indexpilot-empty indexpilot-directory-empty" data-indexpilot-nav-empty hidden>';
		echo '<p>' . esc_html__( 'По этому запросу подходящих разделов не нашлось.', 'indexpilot' ) . '</p>';
		echo '<p><button type="button" class="button button-secondary" data-indexpilot-nav-reset>' . esc_html__( 'Показать все разделы', 'indexpilot' ) . '</button></p>';
		echo '</div>';

		foreach ( $groups as $group ) {
			printf( '<div class="indexpilot-directory-group" data-indexpilot-group="%s">', esc_attr( $group['key'] ) );
			echo '<div class="indexpilot-directory-group-head">';
			printf(
				'<h3>%1$s <span class="indexpilot-group-count" data-indexpilot-group-count>%2$d</span></h3>',
				esc_html( $group['title'] ),
				count( $group['items'] )
			);
			echo '<p class="indexpilot-directory-group-desc">' . esc_html( $group['description'] ) . '</p>';
			echo '</div>';
			echo '<div class="indexpilot-card-grid">';

			foreach ( $group['items'] as $item ) {
				$url    = admin_url( 'admin.php?page=' . $item['slug'] );
				$search = $item['title'] . ' ' . $item['description'] . ' ' . $item['keywords'] . ' ' . $group['title'];

				printf(
					'<a href="%1$s" class="indexpilot-nav-card" data-indexpilot-card="%2$s" data-search="%3$s">',
					esc_url( $url ),
					esc_attr( $item['slug'] ),
					esc_attr( $search )
				);
				echo '<span class="indexpilot-nav-card-head">';
				echo '<span class="indexpilot-nav-card-title">' . esc_html( $item['title'] ) . '</span>';
				echo '<span class="indexpilot-nav-card-arrow" aria-hidden="true">&rarr;</span>';
				echo '</span>';
				echo '<span class="indexpilot-nav-card-desc">' . esc_html( $item['description'] ) . '</span>';
				echo '</a>';
			}

			echo '</div></div>';
		}

		echo '</section>';
	}
}
