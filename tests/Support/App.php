<?php

declare(strict_types=1);

namespace Tests\Support;

use Psr\Container\ContainerInterface;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;

use function array_replace_recursive;
use function is_array;

/**
 * A Yii application of a test: the params and definitions of the package, as yiisoft/config merges them,
 * with a folder of its own.
 */
final class App
{
    /**
     * @param array<mixed> $params merged over the package's
     * @param array<string, mixed> $services of the application
     */
    public static function container(string $root, array $params = [], array $services = []): ContainerInterface
    {
        $params = array_replace_recursive(self::params(), $params);

        return new Container(ContainerConfig::create()->withDefinitions([
            ...self::definitions($params),
            ...$services,
            Aliases::class => new Aliases(['@root' => $root, '@runtime' => $root . '/runtime']),
        ]));
    }

    /**
     * @return array<mixed>
     */
    public static function params(): array
    {
        /** @var array<mixed> */
        return require __DIR__ . '/../../config/params.php';
    }

    /**
     * @param array<mixed> $params
     *
     * @return array<string, mixed>
     */
    private static function definitions(array $params): array
    {
        $definitions = (static fn (array $params): mixed => require __DIR__ . '/../../config/di.php')($params);
        $result = [];

        foreach (is_array($definitions) ? $definitions : [] as $id => $definition) {
            $result[(string) $id] = $definition;
        }

        return $result;
    }
}
