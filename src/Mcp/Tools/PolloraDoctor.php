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
class PolloraDoctor extends Tool
{
    protected string $name = 'pollora_doctor';

    protected string $description = 'Run "php artisan pollora:doctor": the known silent failures of a Pollora project, with what proves each one and how to fix it. Only the checks that make sense in the console; the others are in WordPress Site Health. Secrets are masked.';

    public function handle(Request $request): Response
    {
        if (! PolloraCommand::exists('pollora:doctor')) {
            return Response::json([
                'available' => false,
                'message' => 'pollora:doctor is not available: it needs pollora/framework 13.34 or later.',
            ]);
        }

        $redactor = SecretRedactor::fromApplication();

        try {
            $report = PolloraCommand::json('pollora:doctor');
        } catch (Throwable $throwable) {
            return Response::error('pollora:doctor failed: '.$redactor->text($throwable->getMessage()));
        }

        if ($report === null) {
            return Response::error('pollora:doctor did not print a JSON report.');
        }

        return Response::json(['available' => true, ...(array) $redactor->redact($report)]);
    }
}
