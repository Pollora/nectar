<?php

declare(strict_types=1);

namespace Pollora\Nectar\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Pollora\Nectar\Mcp\Support\OptionSecretGuard;
use Pollora\Nectar\Mcp\Support\PolloraCommand;
use Pollora\Nectar\Mcp\Support\SecretRedactor;
use Pollora\Nectar\Support\Value;
use Throwable;

#[IsReadOnly]
class MetaInfo extends Tool
{
    protected string $name = 'meta_info';

    protected string $description = 'List the typed meta declared with #[Meta] ("php artisan pollora:meta:list"): class, owning object, key, property, type, default and options, plus the declarations that were refused and why. Never reads stored values.';

    public function handle(Request $request): Response
    {
        if (! PolloraCommand::exists('pollora:meta:list')) {
            return Response::json([
                'available' => false,
                'message' => 'pollora:meta:list is not available: it needs pollora/framework 13.35 or later.',
            ]);
        }

        $redactor = SecretRedactor::fromApplication();

        try {
            $report = PolloraCommand::json('pollora:meta:list');
        } catch (Throwable $throwable) {
            return Response::error('pollora:meta:list failed: '.$redactor->text($throwable->getMessage()));
        }

        if ($report === null) {
            return Response::error('pollora:meta:list did not print a JSON report.');
        }

        $schemas = is_array($report['schemas'] ?? null) ? $report['schemas'] : [];

        return Response::json([
            'available' => true,
            'schemas' => $redactor->redact(array_map($this->maskDefaults(...), $schemas)),
            'refused' => $redactor->redact($report['refused'] ?? []),
        ]);
    }

    /**
     * Masks the default of a meta whose key or property names a secret.
     */
    private function maskDefaults(mixed $schema): mixed
    {
        if (! is_array($schema) || ! is_array($schema['meta'] ?? null)) {
            return $schema;
        }

        $schema['meta'] = array_map(static function (mixed $meta): mixed {
            if (is_array($meta) && ($meta['default'] ?? null) !== null
                && (SecretRedactor::namesSecret(Value::text($meta['key'] ?? null)) || SecretRedactor::namesSecret(Value::text($meta['property'] ?? null)))) {
                $meta['default'] = OptionSecretGuard::MASK;
            }

            return $meta;
        }, $schema['meta']);

        return $schema;
    }
}
