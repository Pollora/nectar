<?php

declare(strict_types=1);

namespace Pollora\Nectar\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Pollora\Doctor\Infrastructure\Support\ProjectModules;
use Pollora\Nectar\Mcp\Support\SecretRedactor;
use Pollora\Nectar\Support\Value;
use Throwable;

#[IsReadOnly]
class BlocksInfo extends Tool
{
    protected string $name = 'blocks_info';

    protected string $description = 'List the Gutenberg blocks shipped by the active theme, the Pollora plugins and the Laravel modules (block.json under resources/views/blocks, or the deprecated resources/blocks), and whether WordPress registered each one.';

    /** Where Pollora looks for blocks, the location deprecated in 13.32 included. */
    private const array DIRECTORIES = ['resources/views/blocks' => false, 'resources/blocks' => true];

    /**
     * @param  string  $modules  The framework service that knows what the project builds
     */
    public function __construct(private readonly string $modules = ProjectModules::class) {}

    public function handle(Request $request): Response
    {
        if (! class_exists($this->modules)) {
            return Response::json([
                'available' => false,
                'message' => 'Block discovery is not available: it needs pollora/framework 13.34 or later.',
            ]);
        }

        $redactor = SecretRedactor::fromApplication();

        try {
            $blocks = $this->blocks();
        } catch (Throwable $throwable) {
            return Response::error('The blocks could not be read: '.$redactor->text($throwable->getMessage()));
        }

        return Response::json([
            'available' => true,
            'count' => count($blocks),
            'blocks' => $redactor->redact($blocks),
        ]);
    }

    /**
     * @return list<array{name: string|null, title: string|null, source: string, file: string, deprecated_location: bool, dynamic: bool, registered: bool|null}>
     */
    private function blocks(): array
    {
        $all = Value::ask(app($this->modules), 'all');
        $blocks = [];

        foreach (is_iterable($all) ? $all : [] as $module) {
            if (! is_object($module) || ! is_callable([$module, 'files'])) {
                continue;
            }

            $root = Value::text($module->root ?? null);

            foreach (self::DIRECTORIES as $directory => $deprecated) {
                $files = $module->files($directory, ['json']);

                foreach (is_array($files) ? $files : [] as $file) {
                    $file = Value::text($file);

                    if (basename($file) !== 'block.json') {
                        continue;
                    }

                    $metadata = json_decode((string) file_get_contents($root.'/'.$file), true);
                    $metadata = is_array($metadata) ? $metadata : [];
                    $name = is_string($metadata['name'] ?? null) ? $metadata['name'] : null;

                    $blocks[] = [
                        'name' => $name,
                        'title' => is_string($metadata['title'] ?? null) ? $metadata['title'] : null,
                        'source' => Value::text(Value::ask($module, 'label')),
                        'file' => str_replace(base_path().'/', '', $root.'/'.$file),
                        'deprecated_location' => $deprecated,
                        'dynamic' => isset($metadata['render']),
                        'registered' => $this->isRegistered($name),
                    ];
                }
            }
        }

        return $blocks;
    }

    /**
     * Null when WordPress is not loaded, so that nothing can tell.
     */
    private function isRegistered(?string $name): ?bool
    {
        if (! class_exists(\WP_Block_Type_Registry::class)) {
            return null;
        }

        return $name !== null && \WP_Block_Type_Registry::get_instance()->is_registered($name);
    }
}
