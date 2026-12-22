<?php

declare(strict_types=1);

namespace EugeneErg\YiiIcuI18nTranslator;

use EugeneErg\IcuI18nTranslator\Glossary;
use InvalidArgumentException;

use function array_is_list;
use function is_array;
use function is_object;
use function is_string;

/**
 * The params of the package, $params['eugene-erg/yii-icu-i18n-translator'], checked once.
 */
final readonly class Settings
{
    public const PARAMS = 'eugene-erg/yii-icu-i18n-translator';

    /**
     * @param list<string> $locales
     * @param list<array{0: string, 1: string, 2?: string|null, 3?: string|null}> $patterns template, format, name, what stands before the keys
     * @param list<object|string> $providers objects, or ids of the container
     * @param array<string, object|string> $formatters by format: objects, or ids of the container
     * @param array<array-key, string> $contexts what messages are about, by category and key
     * @param Glossary $glossary names that stay as they are, and terms with a translation of their own
     */
    public function __construct(
        public string|null $url = null,
        public string $sqlitePath = '@runtime/icu-i18n.sqlite',
        public string $tablePrefix = 'icu_i18n_',
        public string|null $source = null,
        public array $locales = [],
        public string $root = '@root',
        public array $patterns = [['messages/{locale}/{path}.php', 'php', 'messages/{path}.php', '{path}.']],
        public array $providers = [],
        public array $formatters = [],
        public array $contexts = [],
        public Glossary $glossary = new Glossary(),
    ) {
    }

    /**
     * @param array<mixed> $params the whole params of the application
     *
     * @throws InvalidArgumentException a value of a wrong type, named with its key
     */
    public static function fromParams(array $params): self
    {
        $own = $params[self::PARAMS] ?? [];
        $own = is_array($own) ? $own : throw self::invalid('', 'an array');
        $defaults = new self();
        $translator = $params['yiisoft/translator'] ?? null;
        $locale = is_array($translator) ? $translator['locale'] ?? null : null;

        return new self(
            url: self::nullableString($own, 'url'),
            sqlitePath: self::string($own, 'sqlitePath', $defaults->sqlitePath),
            tablePrefix: self::string($own, 'tablePrefix', $defaults->tablePrefix),
            source: self::nullableString($own, 'source') ?? (is_string($locale) && $locale !== '' ? $locale : null),
            locales: self::strings($own, 'locales'),
            root: self::string($own, 'root', $defaults->root),
            patterns: self::patterns($own) ?? $defaults->patterns,
            providers: self::services($own, 'providers'),
            formatters: self::formatters($own),
            contexts: self::contexts($own),
            glossary: self::glossary($own),
        );
    }

    /**
     * @param array<mixed> $own
     */
    private static function string(array $own, string $key, string $default): string
    {
        $value = $own[$key] ?? $default;

        return is_string($value) && $value !== '' ? $value : throw self::invalid($key, 'a string');
    }

    /**
     * @param array<mixed> $own
     */
    private static function nullableString(array $own, string $key): string|null
    {
        $value = $own[$key] ?? null;

        return $value === null || $value === '' ? null : (is_string($value) ? $value : throw self::invalid($key, 'a string or null'));
    }

    /**
     * @param array<mixed> $own
     *
     * @return list<string>
     */
    private static function strings(array $own, string $key): array
    {
        $result = [];

        foreach (self::list($own, $key) as $value) {
            $result[] = is_string($value) ? $value : throw self::invalid($key, 'a list of strings');
        }

        return $result;
    }

    /**
     * @param array<mixed> $own
     *
     * @return list<object|string>
     */
    private static function services(array $own, string $key): array
    {
        $result = [];

        foreach (self::list($own, $key) as $value) {
            $result[] = is_string($value) || is_object($value) ? $value : throw self::invalid($key, 'a list of objects or container ids');
        }

        return $result;
    }

    /**
     * @param array<mixed> $own
     *
     * @return array<string, object|string>
     */
    private static function formatters(array $own): array
    {
        $value = $own['formatters'] ?? [];
        $result = [];

        foreach (is_array($value) ? $value : throw self::invalid('formatters', 'an array') as $format => $formatter) {
            $result[(string) $format] = is_string($formatter) || is_object($formatter) ? $formatter : throw self::invalid('formatters', 'objects or container ids by format');
        }

        return $result;
    }

    /**
     * @param array<mixed> $own
     *
     * @return array<array-key, string>
     */
    private static function contexts(array $own): array
    {
        $value = $own['contexts'] ?? [];
        $result = [];

        foreach (is_array($value) ? $value : throw self::invalid('contexts', 'an array') as $key => $context) {
            $result[$key] = is_string($context) ? $context : throw self::invalid('contexts', 'strings by key');
        }

        return $result;
    }

    /**
     * @param array<mixed> $own
     */
    private static function glossary(array $own): Glossary
    {
        $value = $own['glossary'] ?? [];
        $value = is_array($value) ? $value : throw self::invalid('glossary', 'an array');
        $given = $value['terms'] ?? [];
        $terms = [];

        foreach (is_array($given) ? $given : throw self::invalid('terms', 'translations by term and language') as $term => $translations) {
            foreach (is_array($translations) ? $translations : throw self::invalid('terms', 'translations by term and language') as $locale => $translation) {
                $terms[$term][(string) $locale] = is_string($translation) ? $translation : throw self::invalid('terms', 'translations by term and language');
            }
        }

        return new Glossary(self::strings($value, 'keep'), $terms);
    }

    /**
     * @param array<mixed> $own
     *
     * @return list<array{0: string, 1: string, 2?: string|null, 3?: string|null}>|null
     */
    private static function patterns(array $own): array|null
    {
        if (!isset($own['patterns'])) {
            return null;
        }

        $result = [];

        foreach (self::list($own, 'patterns') as $pattern) {
            $template = is_array($pattern) ? $pattern[0] ?? null : null;
            $format = is_array($pattern) ? $pattern[1] ?? null : null;
            $name = is_array($pattern) ? $pattern[2] ?? null : null;
            $keys = is_array($pattern) ? $pattern[3] ?? null : null;

            if (!is_string($template) || !is_string($format) || ($name !== null && !is_string($name)) || ($keys !== null && !is_string($keys))) {
                throw self::invalid('patterns', 'a list of [template, format, name, keys]');
            }

            $result[] = [$template, $format, $name, $keys];
        }

        return $result;
    }

    /**
     * @param array<mixed> $own
     *
     * @return list<mixed>
     */
    private static function list(array $own, string $key): array
    {
        $value = $own[$key] ?? [];

        return is_array($value) && array_is_list($value) ? $value : throw self::invalid($key, 'a list');
    }

    private static function invalid(string $key, string $expected): InvalidArgumentException
    {
        return new InvalidArgumentException('$params[\'' . self::PARAMS . '\']' . ($key === '' ? '' : "['{$key}']") . " must be {$expected}.");
    }
}
