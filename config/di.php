<?php

declare(strict_types=1);

use EugeneErg\DbalIcuI18nTranslator\DbalStorage;
use EugeneErg\IcuI18nTranslator\Translator;
use EugeneErg\SyncIcuI18nTranslator\CatalogSync;
use EugeneErg\YiiIcuI18nTranslator\Command\SyncCommand;
use EugeneErg\YiiIcuI18nTranslator\ServiceFactory;
use EugeneErg\YiiIcuI18nTranslator\Settings;
use Psr\Container\ContainerInterface;
use Yiisoft\Aliases\Aliases;

/** @var array<mixed> $params */
$settings = Settings::fromParams($params);

return [
    Settings::class => $settings,
    ServiceFactory::class => static fn (Aliases $aliases, ContainerInterface $container): ServiceFactory => new ServiceFactory($settings, $aliases, $container),
    DbalStorage::class => static fn (ServiceFactory $factory): DbalStorage => $factory->storage(),
    Translator::class => static fn (ServiceFactory $factory, DbalStorage $storage): Translator => $factory->translator($storage),
    CatalogSync::class => static fn (ServiceFactory $factory, Translator $translator): CatalogSync => $factory->sync($translator),
    SyncCommand::class => static fn (CatalogSync $sync): SyncCommand => new SyncCommand($sync, $settings->source ?? 'en', $settings->locales),
];
