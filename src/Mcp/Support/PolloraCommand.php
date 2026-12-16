<?php

declare(strict_types=1);

namespace Pollora\Nectar\Mcp\Support;

use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Runs a read-only command of the framework and hands back what it printed, so a tool reports
 * exactly what the command reports, without a second implementation.
 *
 * A command the installed framework does not register is "unavailable", not an error.
 *
 * @internal
 */
final class PolloraCommand
{
    public static function exists(string $command): bool
    {
        return array_key_exists($command, Artisan::all());
    }

    /**
     * The output of the command, whatever its exit code: these commands exit 1 to report a finding.
     *
     * @param  array<string, mixed>  $parameters
     *
     * @throws Throwable What the command throws
     */
    public static function output(string $command, array $parameters = []): string
    {
        Artisan::call($command, $parameters);

        return trim(Artisan::output());
    }

    /**
     * The document a command prints under `--json`, null when it printed something else.
     *
     * @return array<array-key, mixed>|null
     *
     * @throws Throwable What the command throws
     */
    public static function json(string $command): ?array
    {
        $decoded = json_decode(self::output($command, ['--json' => true]), true);

        return is_array($decoded) ? $decoded : null;
    }
}
