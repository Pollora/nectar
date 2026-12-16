<?php

declare(strict_types=1);

namespace Pollora\Nectar\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Pollora\Discovery\Application\Services\DiscoveryManager;
use Pollora\Nectar\Mcp\Support\OptionSecretGuard;
use Pollora\Nectar\Mcp\Support\SecretRedactor;
use Pollora\Nectar\Support\Value;
use Throwable;

#[IsReadOnly]
class AbilitiesInfo extends Tool
{
    protected string $name = 'abilities_info';

    protected string $description = 'List the WordPress Abilities API abilities (name, category, schemas, behaviour annotations), the class of those declared with #[Ability], and the declared ones WordPress did not register. Never runs an ability or its permission callback.';

    /** Keys of a JSON schema that carry a value rather than a description of it. */
    private const array SCHEMA_VALUES = ['default', 'examples', 'const', 'enum'];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'filter' => $schema->string()->description('Only the abilities whose name contains this text (e.g. "my-plugin/").'),
        ];
    }

    public function handle(Request $request): Response
    {
        if (! function_exists('wp_get_abilities') || ! function_exists('did_action') || ! did_action('init')) {
            return Response::json([
                'available' => false,
                'message' => 'The Abilities API is not available: it needs a loaded WordPress 6.9 or later.',
            ]);
        }

        $filter = Value::text($request->get('filter'));
        $matches = static fn (string $name): bool => $filter === '' || str_contains($name, $filter);
        $redactor = SecretRedactor::fromApplication();
        $declared = $this->declared();

        // Asking for the list initialises the registry, which publishes what the framework queued.
        $abilities = [];

        foreach (wp_get_abilities() as $ability) {
            $name = Value::text(Value::ask($ability, 'get_name'));

            if ($name === '' || ! $matches($name)) {
                continue;
            }

            $meta = Value::ask($ability, 'get_meta');
            $meta = is_array($meta) ? $meta : [];

            $abilities[$name] = [
                'label' => Value::text(Value::ask($ability, 'get_label')),
                'description' => Value::text(Value::ask($ability, 'get_description')),
                'category' => Value::text(Value::ask($ability, 'get_category')),
                'declared_by' => $declared[$name] ?? null,
                'annotations' => $meta['annotations'] ?? null,
                'show_in_rest' => $meta['show_in_rest'] ?? null,
                'input_schema' => $this->maskSchema(Value::ask($ability, 'get_input_schema')),
                'output_schema' => $this->maskSchema(Value::ask($ability, 'get_output_schema')),
            ];
        }

        $notRegistered = array_filter(
            array_diff_key($declared, $abilities),
            $matches,
            ARRAY_FILTER_USE_KEY,
        );

        return Response::json([
            'available' => true,
            'pollora_ability_module' => app()->bound('wp.abilities'),
            'count' => count($abilities),
            'abilities' => $redactor->redact($abilities),
            'declared_but_not_registered' => $notRegistered,
        ]);
    }

    /**
     * The classes discovery found with #[Ability], by ability name.
     *
     * @return array<string, string>
     */
    private function declared(): array
    {
        if (! app()->bound(DiscoveryManager::class)) {
            return [];
        }

        $declared = [];

        try {
            foreach (app(DiscoveryManager::class)->getDiscoveredItems('ability') as $item) {
                if (! is_array($item) || ! is_string($item['class'] ?? null)) {
                    continue;
                }

                $name = Value::text(Value::attribute($item['attribute'] ?? null)->name ?? null);

                if ($name !== '') {
                    $declared[$name] = $item['class'];
                }
            }
        } catch (Throwable) {
            // A framework without the Ability module has no "ability" discovery.
            return $declared;
        }

        return $declared;
    }

    /**
     * Masks the values a schema holds under a property that names a secret.
     */
    private function maskSchema(mixed $schema, bool $sensitive = false): mixed
    {
        if (! is_array($schema)) {
            return $schema;
        }

        $masked = [];

        foreach ($schema as $key => $value) {
            $masked[$key] = $sensitive && in_array($key, self::SCHEMA_VALUES, true)
                ? OptionSecretGuard::MASK
                : $this->maskSchema($value, $sensitive || SecretRedactor::namesSecret((string) $key));
        }

        return $masked;
    }
}
