<?php

declare(strict_types=1);

namespace Tests;

use Closure;
use EugeneErg\DbalIcuI18nTranslator\DbalStorage;
use EugeneErg\IcuI18nTranslator\Testing\DictionaryTranslator;
use EugeneErg\IcuI18nTranslator\Translator;
use EugeneErg\PhpArrayFormatterIcuI18nTranslator\PhpArrayFormatter;
use EugeneErg\SyncIcuI18nTranslator\CatalogSync;
use EugeneErg\YiiIcuI18nTranslator\Command\InstallCommand;
use EugeneErg\YiiIcuI18nTranslator\Command\SyncCommand;
use EugeneErg\YiiIcuI18nTranslator\Settings;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use stdClass;
use Tests\Support\App;
use Tests\Support\FailingTranslator;
use Tests\Support\Folder;
use Tests\Support\RecordingLogger;
use Yiisoft\Di\BuildingException;

/**
 * @internal
 */
final class ContainerTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = Folder::create();
    }

    protected function tearDown(): void
    {
        Folder::remove($this->root);
    }

    /**
     * The message of the error the container caught while building a service.
     *
     * @param Closure(): mixed $build
     */
    private static function failure(Closure $build): string
    {
        try {
            $build();
        } catch (BuildingException $exception) {
            $previous = $exception->getPrevious();

            return $previous instanceof InvalidArgumentException ? $previous->getMessage() : 'another error';
        }

        return 'no error';
    }

    #[Test]
    public function theServicesAreInTheContainer(): void
    {
        $container = App::container($this->root);

        $this->assertInstanceOf(Translator::class, $container->get(Translator::class));
        $this->assertInstanceOf(CatalogSync::class, $container->get(CatalogSync::class));
        $this->assertInstanceOf(SyncCommand::class, $container->get(SyncCommand::class));
        $this->assertInstanceOf(InstallCommand::class, $container->get(InstallCommand::class));
        $this->assertSame($container->get(Translator::class), $container->get(Translator::class));
    }

    #[Test]
    public function aProviderThatFailsIsInTheLogOfTheApplication(): void
    {
        $logger = new RecordingLogger();
        $container = App::container(
            $this->root,
            ['eugene-erg/yii-icu-i18n-translator' => ['providers' => [new FailingTranslator(), new DictionaryTranslator(['Hello' => 'Привет'])]]],
            [LoggerInterface::class => $logger],
        );
        $storage = $container->get(DbalStorage::class);
        $translator = $container->get(Translator::class);
        $this->assertInstanceOf(DbalStorage::class, $storage);
        $this->assertInstanceOf(Translator::class, $translator);
        $storage->schema()->install($storage->connection);

        $this->assertSame('Привет', $translator->translateText('Hello', 'ru', 'en'));
        $this->assertSame(['Translation provider Tests\\Support\\FailingTranslator failed (en to ru): wrong key'], $logger->records);
    }

    #[Test]
    public function withoutAUrlTheMemoryIsSqliteInTheRuntimeFolder(): void
    {
        $storage = App::container($this->root)->get(DbalStorage::class);
        $this->assertInstanceOf(DbalStorage::class, $storage);

        $storage->schema()->install($storage->connection);

        $this->assertFileExists($this->root . '/runtime/icu-i18n.sqlite');
    }

    #[Test]
    public function aUrlAndAPrefixAreTaken(): void
    {
        $storage = App::container($this->root, [Settings::PARAMS => ['url' => 'pdo-sqlite:///:memory:', 'tablePrefix' => 'tr_']])->get(DbalStorage::class);
        $this->assertInstanceOf(DbalStorage::class, $storage);

        $this->assertSame('tr_groups', $storage->tables->groups());
        $this->assertDirectoryDoesNotExist($this->root . '/runtime');
    }

    #[Test]
    public function providersAndFormattersAreObjectsOrIds(): void
    {
        $container = App::container($this->root, [Settings::PARAMS => [
            'url' => 'pdo-sqlite:///:memory:',
            'providers' => [new DictionaryTranslator(['Hello' => 'Hallo'])],
            'formatters' => ['array' => PhpArrayFormatter::class],
        ]]);
        $storage = $container->get(DbalStorage::class);
        $translator = $container->get(Translator::class);
        $this->assertInstanceOf(DbalStorage::class, $storage);
        $this->assertInstanceOf(Translator::class, $translator);
        $storage->schema()->install($storage->connection);

        $this->assertSame('Hallo', $translator->translateText('Hello', 'de', 'en'));
        $translator->addFile('array', 'x', "<?php\n\nreturn ['a' => 'Hello'];\n", 'en');
        $this->assertSame("<?php\n\nreturn [\n    'a' => 'Hallo',\n];\n", $translator->getFile('array', 'x', 'de'));
    }

    #[Test]
    public function aProviderOfAnotherKindIsRefused(): void
    {
        $container = App::container($this->root, [Settings::PARAMS => ['providers' => [new stdClass()]]]);

        $this->assertSame('A provider must implement TranslatorInterface or MessageTranslatorInterface, stdClass given.', self::failure(static fn (): mixed => $container->get(Translator::class)));
    }

    #[Test]
    public function aFormatterOfAnotherKindIsRefused(): void
    {
        $container = App::container($this->root, [Settings::PARAMS => ['formatters' => ['json' => new stdClass()]]]);

        $this->assertSame('The formatter "json" must implement FormatterInterface, stdClass given.', self::failure(static fn (): mixed => $container->get(Translator::class)));
    }

    #[Test]
    public function theCommandsAreGivenToTheConsoleOfYii(): void
    {
        $this->assertSame(
            ['icu-i18n:install' => InstallCommand::class, 'icu-i18n:sync' => SyncCommand::class],
            (array) (((array) (App::params()['yiisoft/yii-console'] ?? []))['commands'] ?? []),
        );
    }
}
