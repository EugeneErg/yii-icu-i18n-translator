<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\IcuI18nTranslator\Glossary;
use EugeneErg\YiiIcuI18nTranslator\Settings;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tests\Support\App;

/**
 * @internal
 */
final class SettingsTest extends TestCase
{
    #[Test]
    public function theParamsOfThePackageAreItsDefaults(): void
    {
        $this->assertEquals(new Settings(), Settings::fromParams(App::params()));
        $this->assertEquals(new Settings(), Settings::fromParams([]));
    }

    #[Test]
    public function everyValueIsRead(): void
    {
        $provider = new stdClass();
        $settings = Settings::fromParams([Settings::PARAMS => [
            'url' => 'pdo-sqlite:///:memory:',
            'sqlitePath' => '/tmp/x.sqlite',
            'tablePrefix' => 'tr_',
            'source' => 'en',
            'locales' => ['de', 'fr'],
            'root' => '/app',
            'patterns' => [['a/{locale}.json', 'json'], ['b/{locale}/{path}.xlf', 'xlf', 'b/{path}.xlf', '{path}.']],
            'providers' => ['deepl', $provider],
            'formatters' => ['json' => 'json.formatter'],
            'contexts' => ['app.*' => 'the shop'],
            'glossary' => ['keep' => ['Acme'], 'terms' => ['cart' => ['de' => 'Korb']]],
        ]]);

        $this->assertEquals(
            new Settings('pdo-sqlite:///:memory:', '/tmp/x.sqlite', 'tr_', 'en', ['de', 'fr'], '/app', [['a/{locale}.json', 'json', null, null], ['b/{locale}/{path}.xlf', 'xlf', 'b/{path}.xlf', '{path}.']], ['deepl', $provider], ['json' => 'json.formatter'], ['app.*' => 'the shop'], new Glossary(['Acme'], ['cart' => ['de' => 'Korb']])),
            $settings,
        );
    }

    #[Test]
    public function theSourceIsTheLocaleOfTheTranslatorOfYii(): void
    {
        $this->assertSame('en-US', Settings::fromParams(['yiisoft/translator' => ['locale' => 'en-US']])->source);
        $this->assertSame('de', Settings::fromParams(['yiisoft/translator' => ['locale' => 'en-US'], Settings::PARAMS => ['source' => 'de']])->source);
        $this->assertNull(Settings::fromParams(['yiisoft/translator' => ['locale' => ''], Settings::PARAMS => ['source' => '']])->source);
    }

    #[Test]
    #[DataProvider('provideAWrongValueIsNamedCases')]
    public function aWrongValueIsNamed(mixed $own, string $message): void
    {
        $this->expectExceptionObject(new InvalidArgumentException($message));

        Settings::fromParams([Settings::PARAMS => $own]);
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function provideAWrongValueIsNamedCases(): iterable
    {
        yield 'params' => ['x', "\$params['eugene-erg/yii-icu-i18n-translator'] must be an array."];

        yield 'url' => [['url' => 5], "\$params['eugene-erg/yii-icu-i18n-translator']['url'] must be a string or null."];

        yield 'prefix' => [['tablePrefix' => ''], "\$params['eugene-erg/yii-icu-i18n-translator']['tablePrefix'] must be a string."];

        yield 'locales' => [['locales' => ['de' => 'de']], "\$params['eugene-erg/yii-icu-i18n-translator']['locales'] must be a list."];

        yield 'a locale' => [['locales' => [5]], "\$params['eugene-erg/yii-icu-i18n-translator']['locales'] must be a list of strings."];

        yield 'a provider' => [['providers' => [5]], "\$params['eugene-erg/yii-icu-i18n-translator']['providers'] must be a list of objects or container ids."];

        yield 'formatters' => [['formatters' => 'x'], "\$params['eugene-erg/yii-icu-i18n-translator']['formatters'] must be an array."];

        yield 'a formatter' => [['formatters' => ['json' => 5]], "\$params['eugene-erg/yii-icu-i18n-translator']['formatters'] must be objects or container ids by format."];

        yield 'a pattern' => [['patterns' => [['x']]], "\$params['eugene-erg/yii-icu-i18n-translator']['patterns'] must be a list of [template, format, name, keys]."];

        yield 'contexts' => [['contexts' => 'x'], "\$params['eugene-erg/yii-icu-i18n-translator']['contexts'] must be an array."];

        yield 'a context' => [['contexts' => ['a' => 5]], "\$params['eugene-erg/yii-icu-i18n-translator']['contexts'] must be strings by key."];

        yield 'glossary' => [['glossary' => 'x'], "\$params['eugene-erg/yii-icu-i18n-translator']['glossary'] must be an array."];

        yield 'names' => [['glossary' => ['keep' => [5]]], "\$params['eugene-erg/yii-icu-i18n-translator']['keep'] must be a list of strings."];

        foreach (['x', ['cart' => 'Korb'], ['cart' => ['de' => 5]]] as $number => $terms) {
            yield 'terms ' . $number => [['glossary' => ['terms' => $terms]], "\$params['eugene-erg/yii-icu-i18n-translator']['terms'] must be translations by term and language."];
        }
    }
}
