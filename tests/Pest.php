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
