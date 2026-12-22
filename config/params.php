<?php

declare(strict_types=1);

use EugeneErg\YiiIcuI18nTranslator\Command\InstallCommand;
use EugeneErg\YiiIcuI18nTranslator\Command\SyncCommand;

return [
    'eugene-erg/yii-icu-i18n-translator' => [
        // a Doctrine DBAL URL ("pdo-mysql://user:secret@localhost/app"); null: SQLite in sqlitePath
        'url' => null,
        'sqlitePath' => '@runtime/icu-i18n.sqlite',
        'tablePrefix' => 'icu_i18n_',
        // the language messages/ is written in; null: $params['yiisoft/translator']['locale']
        'source' => null,
        // the languages icu-i18n:sync writes
        'locales' => [],
        // the folder the patterns are relative to
        'root' => '@root',
        // [template, format, name the translator keeps the file under, what stands before its keys in the contexts]
        'patterns' => [
            ['messages/{locale}/{path}.php', 'php', 'messages/{path}.php', '{path}.'],
        ],
        // what messages are about, by category and key: 'app.order.status.*' => 'state of an order'
        'contexts' => [],
        // names no translation changes: ['Acme Pay']; and words with a translation of their own:
        // ['checkout' => ['ru' => 'оформление заказа']]
        'glossary' => ['keep' => [], 'terms' => []],
        // tried in order: objects, or ids of the container
        'providers' => [],
        // by format, besides "php"
        'formatters' => [],
    ],
    'yiisoft/yii-console' => [
        'commands' => [
            'icu-i18n:install' => InstallCommand::class,
            'icu-i18n:sync' => SyncCommand::class,
        ],
    ],
];
