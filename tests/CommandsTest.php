<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\DbalIcuI18nTranslator\DbalStorage;
use EugeneErg\IcuI18nTranslator\Testing\DictionaryTranslator;
use EugeneErg\YiiIcuI18nTranslator\Command\InstallCommand;
use EugeneErg\YiiIcuI18nTranslator\Command\SyncCommand;
use EugeneErg\YiiIcuI18nTranslator\Settings;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Support\App;
use Tests\Support\Folder;
use Tests\Support\RefusingTranslator;

use function file_get_contents;
use function file_put_contents;
use function mkdir;

/**
 * @internal
 */
final class CommandsTest extends TestCase
{
    private string $root;

    private ContainerInterface $container;

    protected function setUp(): void
    {
        $this->root = Folder::create();
        mkdir($this->root . '/messages/en-US', 0o777, true);
        file_put_contents($this->root . '/messages/en-US/app.php', <<<'PHP'
            <?php

            return [
                'home.welcome' => 'Welcome, {name}!',
                'cart.items' => '{count, plural, one {# item} other {# items}}',
            ];

            PHP);
        $this->container = App::container($this->root, [
            'yiisoft/translator' => ['locale' => 'en-US'],
            Settings::PARAMS => [
                'locales' => ['de'],
                'providers' => [new DictionaryTranslator(['Welcome, ' => 'Willkommen, ', 'item' => 'Artikel', 'items' => 'Artikel'])],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        Folder::remove($this->root);
    }

    #[Test]
    public function installCreatesTheTablesOnce(): void
    {
        $first = $this->tester(InstallCommand::class);
        $second = $this->tester(InstallCommand::class);

        $this->assertSame(Command::SUCCESS, $first->execute([]));
        $this->assertSame(Command::SUCCESS, $second->execute([]));
        $this->assertMatchesRegularExpression('/\\d+ statement\\(s\\) run\\./', $first->getDisplay());
        $this->assertStringContainsString('The tables are up to date.', $second->getDisplay());
    }

    #[Test]
    public function installCanPrintTheStatements(): void
    {
        $tester = $this->tester(InstallCommand::class);
        $tester->execute(['--dump-sql' => true]);

        $this->assertStringContainsString('CREATE TABLE icu_i18n_groups', $tester->getDisplay());
        $storage = $this->container->get(DbalStorage::class);
        $this->assertInstanceOf(DbalStorage::class, $storage);
        $this->assertFalse($storage->connection->createSchemaManager()->tablesExist(['icu_i18n_groups']));
    }

    #[Test]
    public function syncWritesTheLanguagesOfTheParams(): void
    {
        $this->tester(InstallCommand::class)->execute([]);
        $tester = $this->tester(SyncCommand::class);

        $this->assertSame(Command::SUCCESS, $tester->execute(['--show-machine' => true]));
        $this->assertSame(<<<'PHP'
            <?php

            return [
                'home.welcome' => 'Willkommen, {name}!',
                'cart.items' => '{count, number} Artikel',
            ];

            PHP, file_get_contents($this->root . '/messages/de/app.php'));
        $this->assertStringContainsString('1 file(s) written; 2 text(s) by a provider', $tester->getDisplay());
        $this->assertStringContainsString('home.welcome, cart.items', $tester->getDisplay());
    }

    #[Test]
    public function translationsLeftOutFailTheCommandAndUnusedContextsAreTold(): void
    {
        $this->container = App::container($this->root, [Settings::PARAMS => [
            'source' => 'en-US',
            'locales' => ['de'],
            'providers' => [new RefusingTranslator()],
            'contexts' => ['app.home.*' => 'the front page', 'home.*' => 'a typo'],
        ]]);
        $this->tester(InstallCommand::class)->execute([]);
        $tester = $this->tester(SyncCommand::class);

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertStringContainsString('Not written: home.welcome of', $tester->getDisplay());
        $this->assertStringContainsString('contexts: home.*.', $tester->getDisplay());
        $this->assertStringContainsString('2 translation(s) were left out', $tester->getDisplay());
    }

    #[Test]
    public function theWordsGivenAreTranslatedAgain(): void
    {
        $this->tester(InstallCommand::class)->execute([]);
        $this->tester(SyncCommand::class)->execute([]);
        $tester = $this->tester(SyncCommand::class);
        $tester->execute(['--retranslate' => ['welcome']]);

        $this->assertStringContainsString('Translated again: 1.', $tester->getDisplay());
    }

    #[Test]
    public function syncTakesTheLanguagesGiven(): void
    {
        $this->tester(InstallCommand::class)->execute([]);
        $tester = $this->tester(SyncCommand::class);

        $tester->execute(['--source' => 'en-US', '--locale' => ['fr', 'it'], '--dry-run' => true]);

        $this->assertStringContainsString('would be created ' . $this->root . '/messages/fr/app.php', $tester->getDisplay());
        $this->assertStringContainsString('would be created ' . $this->root . '/messages/it/app.php', $tester->getDisplay());
        $this->assertDirectoryDoesNotExist($this->root . '/messages/fr');
    }

    #[Test]
    public function withoutLanguagesThereIsNothingToDo(): void
    {
        $container = App::container($this->root);
        $command = $container->get(SyncCommand::class);
        $this->assertInstanceOf(SyncCommand::class, $command);
        $tester = new CommandTester($command);

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertStringContainsString('Nothing to do', $tester->getDisplay());
    }

    #[Test]
    public function aMissingSourceIsTold(): void
    {
        $this->tester(InstallCommand::class)->execute([]);
        $tester = $this->tester(SyncCommand::class);

        $this->assertSame(Command::FAILURE, $tester->execute(['--source' => 'ja']));
        $this->assertStringContainsString('No files of the source language "ja"', $tester->getDisplay());
    }

    /**
     * @param class-string<Command> $class
     */
    #[Test]
    private function tester(string $class): CommandTester
    {
        $command = $this->container->get($class);
        $this->assertInstanceOf(Command::class, $command);

        return new CommandTester($command);
    }
}
