<?php

declare(strict_types=1);

use Pollora\Nectar\Mcp\Nectar;
use Pollora\Nectar\Mcp\Tools\AbilitiesInfo;
use Pollora\Nectar\Mcp\Tools\ActiveThemeInfo;
use Pollora\Nectar\Mcp\Tools\BlocksInfo;
use Pollora\Nectar\Mcp\Tools\DiscoveredComponents;
use Pollora\Nectar\Mcp\Tools\MetaInfo;
use Pollora\Nectar\Mcp\Tools\ModulesInfo;
use Pollora\Nectar\Mcp\Tools\PolloraDoctor;
use Pollora\Nectar\Mcp\Tools\PolloraStatus;
use Pollora\Nectar\Mcp\Tools\PostTypesInfo;
use Pollora\Nectar\Mcp\Tools\RegisteredHooks;
use Pollora\Nectar\Mcp\Tools\RolesInfo;
use Pollora\Nectar\Mcp\Tools\ScheduledEvents;
use Pollora\Nectar\Mcp\Tools\TaxonomiesInfo;
use Pollora\Nectar\Mcp\Tools\WordPressInfo;
use Pollora\Nectar\Mcp\Tools\WordPressRoutes;
use Pollora\Nectar\Mcp\Tools\WpOption;

it('registers all 16 tools', function () {
    $reflection = new ReflectionClass(Nectar::class);
    $property = $reflection->getProperty('tools');
    $tools = $property->getDefaultValue();

    expect($tools)->toHaveCount(16)
        ->toContain(PolloraStatus::class)
        ->toContain(WordPressInfo::class)
        ->toContain(PostTypesInfo::class)
        ->toContain(TaxonomiesInfo::class)
        ->toContain(RegisteredHooks::class)
        ->toContain(ActiveThemeInfo::class)
        ->toContain(DiscoveredComponents::class)
        ->toContain(WordPressRoutes::class)
        ->toContain(ModulesInfo::class)
        ->toContain(ScheduledEvents::class)
        ->toContain(WpOption::class)
        ->toContain(AbilitiesInfo::class)
        ->toContain(BlocksInfo::class)
        ->toContain(MetaInfo::class)
        ->toContain(PolloraDoctor::class)
        ->toContain(RolesInfo::class);
});

it('has correct server metadata', function () {
    $reflection = new ReflectionClass(Nectar::class);

    $name = $reflection->getProperty('name')->getDefaultValue();
    $version = $reflection->getProperty('version')->getDefaultValue();

    expect($name)->toBe('Pollora Nectar');
    expect($version)->toBe('1.1.1');
});
