<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Pollora\Doctor\Infrastructure\Support\ProjectModule;
use Pollora\Doctor\Infrastructure\Support\ProjectModules;
use Pollora\Nectar\Mcp\Nectar;
use Pollora\Nectar\Mcp\Tools\BlocksInfo;

beforeEach(function (): void {
    $this->root = base_path('nectar-blocks-theme');

    File::ensureDirectoryExists($this->root.'/resources/views/blocks/hero');
    File::ensureDirectoryExists($this->root.'/resources/blocks/old');
    File::put($this->root.'/resources/views/blocks/hero/block.json', '{"name":"demo/hero","title":"Hero","render":"file:./render.blade.php"}');
    File::put($this->root.'/resources/views/blocks/hero/other.json', '{}');
    File::put($this->root.'/resources/blocks/old/block.json', 'not json');
});

afterEach(function (): void {
    File::deleteDirectory($this->root);
    unset($GLOBALS['nectar_test_blocks']);
});

function fakeProjectModules(array $modules): void
{
    $service = Mockery::mock(ProjectModules::class);
    $service->shouldReceive('all')->andReturn($modules);
    app()->instance(ProjectModules::class, $service);
}

it('is unavailable on a framework without block discovery', function (): void {
    app()->bind(BlocksInfo::class, fn (): BlocksInfo => new BlocksInfo('Pollora\\Missing\\ProjectModules'));

    Nectar::tool(BlocksInfo::class)
        ->assertOk()
        ->assertSee(['"available":false', '13.34']);
});

it('lists the blocks on disk and whether WordPress registered them', function (): void {
    $GLOBALS['nectar_test_blocks'] = ['demo/hero'];
    fakeProjectModules([new ProjectModule('theme', 'buzz', $this->root, 'hot', 'build'), 'not a module']);

    Nectar::tool(BlocksInfo::class)
        ->assertOk()
        ->assertSee([
            '"count":2', 'demo/hero', '"title":"Hero"', 'theme buzz', '"dynamic":true', '"registered":true',
            'nectar-blocks-theme/resources/views/blocks/hero/block.json', '"deprecated_location":true', '"name":null', '"registered":false',
        ])
        ->assertDontSee('other.json');
});

it('reports a discovery that fails', function (): void {
    $service = Mockery::mock(ProjectModules::class);
    $service->shouldReceive('all')->andThrow(new RuntimeException('token=abc'));
    app()->instance(ProjectModules::class, $service);

    Nectar::tool(BlocksInfo::class)->assertHasErrors(['The blocks could not be read: token=[masqué]']);
});
