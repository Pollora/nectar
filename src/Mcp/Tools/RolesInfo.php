<?php

declare(strict_types=1);

namespace Pollora\Nectar\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Pollora\Nectar\Mcp\Support\PolloraCommand;
use Pollora\Nectar\Mcp\Support\SecretRedactor;
use Throwable;

#[IsReadOnly]
class RolesInfo extends Tool
{
    protected string $name = 'roles_info';

    protected string $description = 'List the WordPress roles as the code makes them ("php artisan pollora:roles:list": origin, number of capabilities and of users), and how the database differs from them (the dry run of "pollora:roles:dump"). Never writes, and never names a user.';

    public function handle(Request $request): Response
    {
        if (! PolloraCommand::exists('pollora:roles:list')) {
            return Response::json([
                'available' => false,
                'message' => 'pollora:roles:list is not available: it needs pollora/framework 13.35 or later.',
            ]);
        }

        $redactor = SecretRedactor::fromApplication();

        try {
            $roles = PolloraCommand::json('pollora:roles:list');

            // Without --force, which this tool never passes, the command only shows the changes.
            $dryRun = PolloraCommand::exists('pollora:roles:dump') ? PolloraCommand::output('pollora:roles:dump') : null;
        } catch (Throwable $throwable) {
            return Response::error('The roles could not be read: '.$redactor->text($throwable->getMessage()));
        }

        if ($roles === null) {
            return Response::error('pollora:roles:list did not print a JSON list: is WordPress loaded?');
        }

        return Response::json([
            'available' => true,
            'count' => count($roles),
            'roles' => $redactor->redact($roles),
            'database_differences' => $dryRun === null ? null : array_values(array_filter(
                array_map(trim(...), explode("\n", $redactor->text($dryRun))),
                static fn (string $line): bool => $line !== '',
            )),
        ]);
    }
}
