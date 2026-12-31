<?php

declare(strict_types=1);

use Laravel\Mcp\Request;
use Pollora\Nectar\Tests\TestCase;

// Loaded here, not by Composer's autoload-dev: PHPStan loads that autoload, then WordPress's stubs, and both declare these functions.
require_once __DIR__.'/Helpers/wordpress-stubs.php';

uses(TestCase::class)->in('Feature');

/**
 * The JSON document a tool answers, decoded.
 */
function inspectionPayload(string $tool, array $arguments = []): array
{
    $response = app()->call([app($tool), 'handle'], ['request' => new Request($arguments)]);

    return json_decode((string) $response->content(), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * A stand-in for the discovery cache manager that records what it is asked.
 *
 * The cache manager is final in pollora/discovery 0.4, so a test cannot mock
 * it; it binds this object under the class name instead. The container does not
 * check types, and the tool only calls these two methods.
 *
 * @param  bool|Throwable  $enabled  What isCacheEnabled() answers, or the error it raises
 * @param  list<string>|null  $missing  What classesMissingFromCache() answers
 * @param  object|null  $location  The only location classesMissingFromCache() may be asked about
 */
function discoveryCacheStub(bool|Throwable $enabled = true, ?array $missing = [], ?object $location = null): object
{
    return new class($enabled, $missing, $location)
    {
        /** @var list<string> */
        public array $calls = [];

        /**
         * @param  list<string>|null  $missing
         */
        public function __construct(
            private readonly bool|Throwable $enabled,
            private readonly ?array $missing,
            private readonly ?object $location,
        ) {}

        public function isCacheEnabled(): bool
        {
            $this->calls[] = 'isCacheEnabled';

            return $this->enabled instanceof Throwable ? throw $this->enabled : $this->enabled;
        }

        /**
         * @return list<string>|null
         */
        public function classesMissingFromCache(object $location): ?array
        {
            $this->calls[] = 'classesMissingFromCache';

            if ($this->location !== null && $location !== $this->location) {
                throw new LogicException('Asked about a location that is not the expected one.');
            }

            return $this->missing;
        }
    };
}
