<?php

declare(strict_types=1);

namespace EugeneErg\YiiIcuI18nTranslator;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Tools\DsnParser;
use EugeneErg\DbalIcuI18nTranslator\DbalStorage;
use EugeneErg\DbalIcuI18nTranslator\Tables;
use EugeneErg\IcuI18nTranslator\FormatterInterface;
use EugeneErg\IcuI18nTranslator\MessageTranslatorInterface;
use EugeneErg\IcuI18nTranslator\Translator;
use EugeneErg\IcuI18nTranslator\TranslatorInterface;
use EugeneErg\PhpArrayFormatterIcuI18nTranslator\PhpArrayFormatter;
use EugeneErg\SyncIcuI18nTranslator\CatalogSync;
use EugeneErg\SyncIcuI18nTranslator\FilePattern;
use InvalidArgumentException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Yiisoft\Aliases\Aliases;

use function dirname;
use function get_debug_type;
use function is_dir;
use function is_string;
use function mkdir;

/**
 * Builds the services of the package from its settings; config/di.php gives them to the container.
 */
final readonly class ServiceFactory
{
    public function __construct(
        private Settings $settings,
        private Aliases $aliases,
        private ContainerInterface $container,
    ) {
    }

    /**
     * The url of the settings, else SQLite in a file of the runtime folder: it works without a server, but
     * a production site names its database.
     *
     * @throws Exception
     */
    public function storage(): DbalStorage
    {
        if ($this->settings->url !== null) {
            $connection = DriverManager::getConnection((new DsnParser())->parse($this->settings->url));
        } else {
            $path = $this->aliases->get($this->settings->sqlitePath);

            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0o777, true);
            }

            $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $path]);
        }

        return new DbalStorage($connection, new Tables($this->settings->tablePrefix));
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws InvalidArgumentException
     * @throws NotFoundExceptionInterface
     */
    public function translator(DbalStorage $storage): Translator
    {
        $providers = [];

        foreach ($this->settings->providers as $provider) {
            $provider = $this->resolve($provider);
            $providers[] = $provider instanceof TranslatorInterface || $provider instanceof MessageTranslatorInterface
                ? $provider
                : throw new InvalidArgumentException('A provider must implement TranslatorInterface or MessageTranslatorInterface, ' . get_debug_type($provider) . ' given.');
        }

        $formatters = ['php' => new PhpArrayFormatter()];

        foreach ($this->settings->formatters as $format => $formatter) {
            $formatter = $this->resolve($formatter);
            $formatters[$format] = $formatter instanceof FormatterInterface
                ? $formatter
                : throw new InvalidArgumentException("The formatter \"{$format}\" must implement FormatterInterface, " . get_debug_type($formatter) . ' given.');
        }

        return $storage->translator($providers, $formatters, glossary: $this->settings->glossary, logger: $this->logger());
    }

    public function sync(Translator $translator): CatalogSync
    {
        $patterns = [];

        foreach ($this->settings->patterns as $pattern) {
            $patterns[] = new FilePattern($pattern[0], $pattern[1], $pattern[2] ?? null, keys: $pattern[3] ?? null);
        }

        return new CatalogSync($translator, $this->aliases->get($this->settings->root), $patterns, $this->settings->contexts);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    /**
     * The logger of the application: yiisoft/log, or whatever the container has.
     */
    private function logger(): LoggerInterface
    {
        $logger = $this->container->has(LoggerInterface::class) ? $this->container->get(LoggerInterface::class) : null;

        return $logger instanceof LoggerInterface ? $logger : new NullLogger();
    }

    private function resolve(object|string $service): mixed
    {
        return is_string($service) ? $this->container->get($service) : $service;
    }
}
