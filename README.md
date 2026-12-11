# yii-icu-i18n-translator

[eugene-erg/icu-i18n-translator](https://github.com/EugeneErg/icu-i18n-translator) in Yii 3:

- `./yii icu-i18n:sync` translates `messages/` into the languages you name. A file someone already wrote is
  written over itself: what a person changed is kept, and only what is missing is translated.
- `Translator` in the container translates ICU messages and text at run time, remembering every translation in
  a database so nothing is sent to a provider twice.
- `./yii icu-i18n:install` creates the translator's tables.

The files are those of [yiisoft/translator-message-php](https://github.com/yiisoft/translator-message-php)
(`messages/{locale}/{category}.php`) with ICU messages, as `IntlMessageFormatter` reads them, so
`yiisoft/translator` reads the written files as they are.

## Installation

```bash
composer require eugene-erg/yii-icu-i18n-translator
./yii icu-i18n:install
```

[yiisoft/config](https://github.com/yiisoft/config) merges the package's `params` and `di`: the services go in
the container and the commands in `yiisoft/yii-console`. Without a URL the memory is SQLite in
`@runtime/icu-i18n.sqlite` (`pdo_sqlite` needed), enough to start; on a server name your database.

## Configuration

In `config/common/params.php`:

```php
'eugene-erg/yii-icu-i18n-translator' => [
    'url' => 'pdo-mysql://app:secret@localhost/app',   // Doctrine DBAL; null: SQLite in sqlitePath
    'tablePrefix' => 'icu_i18n_',
    'source' => null,                                   // null: $params['yiisoft/translator']['locale']
    'locales' => ['de', 'fr'],                          // the languages icu-i18n:sync writes
    'providers' => [                                    // tried in order: objects or container ids
        \EugeneErg\DeepLIcuI18nTranslator\DeepLTranslator::class,
    ],
],
```

There is no provider by default: a text nobody translated stays as it is. Providers:
[llm](https://github.com/EugeneErg/llm-icu-i18n-translator),
[claude](https://github.com/EugeneErg/claude-icu-i18n-translator),
[deepl](https://github.com/EugeneErg/deepl-icu-i18n-translator),
[google-cloud](https://github.com/EugeneErg/google-cloud-icu-i18n-translator); a container id needs a
definition of yours (its key, for example).

Other files, for example XLIFF for translators, take a formatter and a pattern:

```php
'formatters' => ['xlf' => \EugeneErg\XliffFormatterIcuI18nTranslator\XliffFormatter::class],
'patterns' => [
    ['translations/{locale}/{path}.xlf', 'xlf'],
],
```

yiisoft/config appends lists, so this pattern is added to the default one, `messages/{locale}/{path}.php`.

A pattern is `[template, format, name]` relative to `root` (`@root`); the name is what the translator keeps the
file under, the same for every language. A wrong value is reported with its key when the container is built.

## Translating messages/

```bash
./yii icu-i18n:sync                              # the locales of the params
./yii icu-i18n:sync --locale=de --locale=fr      # only these
./yii icu-i18n:sync --source=en-US               # the language the files are written in
./yii icu-i18n:sync --dry-run                    # which files would be written; translates nothing
./yii icu-i18n:sync --show-machine               # list the keys a provider translated
```

```
created   messages/de/app.php (2 machine)
1 file(s) written; 2 text(s) translated by a provider: review them (--show-machine).
```

What a person changed in a written file becomes theirs and is never asked of a provider again. A text a provider
wrote stays marked as machine until someone approves it with `Translator::approveMachineTranslations()`.

## At run time

```php
use EugeneErg\IcuI18nTranslator\Translator;

public function __construct(private Translator $translator) {}

$this->translator->translateMessage('{count, plural, one {# file} other {# files}}', ['count' => 5], 'ru', 'en');
// "5 файлов": translated once, then read from the database
```

`DbalStorage` (its `connection` and `schema()`) and `CatalogSync` are in the container too.

## Testing

```bash
composer install
composer check      # pint --test, phpstan (level max, strict and deprecation rules), phpunit
```

The tests build a `yiisoft/di` container from the package's own `params.php` and `di.php`.

## Supported versions

| Version | Since | Bug fixes | Security fixes |
|---|---|---|---|
| 1.x — LTS | 2026-12-03 | until 2.0 | until 2028-12-03 |

What the rows promise, and how to report a vulnerability: the [support policy](https://github.com/EugeneErg/.github/blob/main/SUPPORT.md) and the [security policy](https://github.com/EugeneErg/.github/blob/main/SECURITY.md).

## License

MIT
