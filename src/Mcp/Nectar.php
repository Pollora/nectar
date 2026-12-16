<?php

declare(strict_types=1);

namespace Pollora\Nectar\Mcp;

use Laravel\Mcp\Server;
use Pollora\Nectar\Mcp\Prompts\UpgradePolloraV13\UpgradePolloraV13;
use Pollora\Nectar\Mcp\Prompts\UpgradePolloraV1332\UpgradePolloraV1332;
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

class Nectar extends Server
{
    /**
     * The tools added since 1.9.3, appended on boot: changing the default value of the
     * protected `$tools` would break a class that extends this server.
     */
    private const array INSPECTION_TOOLS = [
        AbilitiesInfo::class,
        PolloraDoctor::class,
        BlocksInfo::class,
        MetaInfo::class,
        RolesInfo::class,
    ];

    protected string $name = 'Pollora Nectar';

    protected string $version = '1.1.1';

    protected string $instructions = 'Pollora Nectar provides WordPress and Pollora-specific development tools. Use these tools to inspect WordPress configuration, registered post types, taxonomies, hooks, routes, and the active theme. These tools complement Laravel Boost with WordPress/Pollora context. Upgrade prompts are available when a newer Pollora version is detected.';

    protected array $tools = [
        PolloraStatus::class,
        WordPressInfo::class,
        PostTypesInfo::class,
        TaxonomiesInfo::class,
        RegisteredHooks::class,
        ActiveThemeInfo::class,
        DiscoveredComponents::class,
        WordPressRoutes::class,
        ModulesInfo::class,
        ScheduledEvents::class,
        WpOption::class,
    ];

    protected array $prompts = [
        UpgradePolloraV13::class,
        UpgradePolloraV1332::class,
    ];

    protected function boot(): void
    {
        parent::boot();

        $this->tools = [...$this->tools, ...self::INSPECTION_TOOLS];

        // The default page of laravel/mcp holds 15 tools: a client that does not follow the cursor would miss one.
        $this->defaultPaginationLength = $this->maxPaginationLength;
    }
}
