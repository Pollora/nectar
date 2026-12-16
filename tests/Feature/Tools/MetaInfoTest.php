<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Pollora\Nectar\Mcp\Nectar;
use Pollora\Nectar\Mcp\Tools\MetaInfo;

function fakeMetaList(array|string $report): void
{
    Artisan::command('pollora:meta:list {--json}', function () use ($report): void {
        $this->line(is_string($report) ? $report : (string) json_encode($report));
    });
}

it('says typed meta are unavailable on a framework without them', function (): void {
    Nectar::tool(MetaInfo::class)
        ->assertOk()
        ->assertSee(['"available":false', '13.35']);
});

it('lists the schemas and the refused declarations', function (): void {
    fakeMetaList([
        'schemas' => [[
            'class' => 'App\\Meta\\BookMeta',
            'owner' => 'post: book',
            'meta' => [
                ['property' => 'isbn', 'key' => 'isbn', 'type' => 'string', 'default' => '978', 'flags' => ['rest']],
                ['property' => 'apiKey', 'key' => 'remote', 'type' => 'string', 'default' => 'sk-visible', 'flags' => []],
                ['property' => 'remote', 'key' => 'remote_token', 'type' => 'string', 'default' => 'tk-visible', 'flags' => []],
                ['property' => 'secret', 'key' => 'secret', 'type' => '?string', 'default' => null, 'flags' => []],
            ],
        ], 'unexpected'],
        'refused' => ['App\\Meta\\Broken' => 'Duplicate key'],
    ]);

    Nectar::tool(MetaInfo::class)
        ->assertOk()
        ->assertSee(['BookMeta', '"default":"978"', '"default":"[masqué]"', '"default":null', 'Duplicate key'])
        ->assertDontSee(['sk-visible', 'tk-visible']);
});

it('reports output that is not a report', function (): void {
    fakeMetaList('nope');

    Nectar::tool(MetaInfo::class)->assertHasErrors(['did not print a JSON report']);
});

it('reports a command that fails', function (): void {
    Artisan::command('pollora:meta:list {--json}', fn () => throw new RuntimeException('token=abc'));

    Nectar::tool(MetaInfo::class)->assertHasErrors(['pollora:meta:list failed: token=[masqué]']);
});

it('answers a schema without a list of meta as it is', function (): void {
    fakeMetaList(['schemas' => [['class' => 'App\\Meta\\Empty']], 'refused' => []]);

    expect(inspectionPayload(MetaInfo::class))->toBe([
        'available' => true,
        'schemas' => [['class' => 'App\\Meta\\Empty']],
        'refused' => [],
    ]);
});
