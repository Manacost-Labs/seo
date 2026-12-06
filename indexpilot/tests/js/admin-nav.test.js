const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const admin = require( '../../assets/js/admin.js' );

test( 'пустой запрос показывает все карточки разделов', () => {
	assert.equal( admin.matchesDirectoryCard( '', 'Редиректы Перенаправления' ), true );
	assert.equal( admin.matchesDirectoryCard( '   ', 'Журнал 404' ), true );
} );

test( 'поиск не зависит от регистра и различает ё и е одинаково', () => {
	assert.equal( admin.matchesDirectoryCard( 'РЕДИРЕКТ', 'Редиректы перенаправления со старых адресов' ), true );
	assert.equal( admin.matchesDirectoryCard( '404', 'Журнал 404 адреса с ошибкой' ), true );
	assert.equal( admin.matchesDirectoryCard( 'отчет', 'Отчёт о переходах' ), true );
	assert.equal( admin.matchesDirectoryCard( 'мертвые', 'Мёртвые внешние ссылки' ), true );
} );

test( 'поиск по нескольким словам требует совпадения всех слов', () => {
	const bulk = 'Массовый редактор Быстрая правка SEO-заголовков и описаний';

	assert.equal( admin.matchesDirectoryCard( 'массовый заголовк', bulk ), true );
	assert.equal( admin.matchesDirectoryCard( 'массовый 404', bulk ), false );
} );

test( 'несовпадающий запрос скрывает карточку', () => {
	assert.equal( admin.matchesDirectoryCard( 'картинки', 'Журнал 404 адреса с ошибкой' ), false );
} );
