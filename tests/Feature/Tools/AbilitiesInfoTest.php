<?php

declare(strict_types=1);

use Pollora\Discovery\Application\Services\DiscoveryManager;
use Pollora\Nectar\Mcp\Nectar;
use Pollora\Nectar\Mcp\Tools\AbilitiesInfo;

afterEach(function (): void {
    unset($GLOBALS['nectar_test_abilities'], $GLOBALS['nectar_test_did_init']);
});

function fakeAbility(string $name, array $input = [], array $meta = []): object
{
    return new class($name, $input, $meta)
    {
        public function __construct(private string $name, private array $input, private array $meta) {}

        public function get_name(): string
        {
            return $this->name;
        }

        public function get_label(): string
        {
            return 'Label of '.$this->name;
        }

        public function get_description(): string
        {
            return 'Description';
        }

        public function get_category(): string
        {
            return 'content';
        }

        public function get_input_schema(): array
        {
            return $this->input;
        }

        public function get_output_schema(): array
        {
            return [];
        }

        public function get_meta(): array
        {
            return $this->meta;
        }

        public function execute(): never
        {
            throw new LogicException('An inspection must not run an ability.');
        }

        public function check_permissions(): never
        {
            throw new LogicException('An inspection must not run a permission callback.');
        }
    };
}

function fakeDiscoveredAbilities(array $items): void
{
    $manager = Mockery::mock();
    $manager->shouldReceive('getDiscoveredItems')->with('ability')->andReturn($items);
    app()->instance(DiscoveryManager::class, $manager);
}

function discoveredAbility(string $class, string $name): array
{
    return ['class' => $class, 'attribute' => new class($name)
    {
        public function __construct(private string $name) {}

        public function newInstance(): object
        {
            return (object) ['name' => $this->name];
        }
    }];
}

it('is unavailable until WordPress has initialised', function (): void {
    $GLOBALS['nectar_test_did_init'] = 0;

    Nectar::tool(AbilitiesInfo::class)
        ->assertOk()
        ->assertSee(['"available":false', '6.9']);
});

it('lists abilities with the class that declares them, and those left unregistered', function (): void {
    $GLOBALS['nectar_test_abilities'] = [
        fakeAbility('shop/list-books', meta: ['annotations' => ['readonly' => true], 'show_in_rest' => true, 'internal' => 'hidden-meta']),
    ];
    fakeDiscoveredAbilities([
        discoveredAbility('App\\Abilities\\ListBooks', 'shop/list-books'),
        discoveredAbility('App\\Abilities\\Broken', 'shop/broken'),
        'not an item',
    ]);

    Nectar::tool(AbilitiesInfo::class)
        ->assertOk()
        ->assertSee(['"count":1', 'Label of shop/list-books', 'ListBooks', '"readonly":true', '"pollora_ability_module":false', 'Broken'])
        ->assertDontSee('hidden-meta');
});

it('filters by name', function (): void {
    $GLOBALS['nectar_test_abilities'] = [fakeAbility('shop/list-books'), fakeAbility('core/get-site-info')];
    fakeDiscoveredAbilities([discoveredAbility('App\\Abilities\\Broken', 'blog/broken')]);

    Nectar::tool(AbilitiesInfo::class, ['filter' => 'shop/'])
        ->assertOk()
        ->assertSee('shop/list-books')
        ->assertDontSee(['core/get-site-info', 'blog/broken']);
});

it('masks the values a schema holds for a secret-looking property', function (): void {
    $GLOBALS['nectar_test_abilities'] = [fakeAbility('shop/sync', [
        'type' => 'object',
        'properties' => [
            'api_key' => ['type' => 'string', 'default' => 'sk-visible', 'enum' => ['sk-other']],
            'limit' => ['type' => 'integer', 'default' => 25],
        ],
    ])];

    Nectar::tool(AbilitiesInfo::class)
        ->assertOk()
        ->assertSee(['"default":"[masqué]"', '"default":25', '"type":"string"'])
        ->assertDontSee(['sk-visible', 'sk-other']);
});

it('keeps listing abilities when discovery knows none of them', function (): void {
    $manager = Mockery::mock();
    $manager->shouldReceive('getDiscoveredItems')->andThrow(new RuntimeException('Unknown discovery'));
    app()->instance(DiscoveryManager::class, $manager);
    $GLOBALS['nectar_test_abilities'] = [fakeAbility('core/get-site-info')];

    Nectar::tool(AbilitiesInfo::class)
        ->assertOk()
        ->assertSee(['core/get-site-info', '"declared_by":null']);
});

it('answers the whole description of each ability, past the entries it skips', function (): void {
    $GLOBALS['nectar_test_abilities'] = [
        fakeAbility('core/other'),
        fakeAbility(''),
        fakeAbility('shop/list-books', ['type' => 'object'], ['annotations' => ['readonly' => true], 'show_in_rest' => false]),
    ];
    fakeDiscoveredAbilities([
        'not an item',
        ['class' => null, 'attribute' => null],
        discoveredAbility('App\\Abilities\\Nameless', ''),
        discoveredAbility('App\\Abilities\\ListBooks', 'shop/list-books'),
        discoveredAbility('App\\Abilities\\Broken', 'shop/broken'),
    ]);

    expect(inspectionPayload(AbilitiesInfo::class, ['filter' => 'shop/']))->toBe([
        'available' => true,
        'pollora_ability_module' => false,
        'count' => 1,
        'abilities' => ['shop/list-books' => [
            'label' => 'Label of shop/list-books',
            'description' => 'Description',
            'category' => 'content',
            'declared_by' => 'App\\Abilities\\ListBooks',
            'annotations' => ['readonly' => true],
            'show_in_rest' => false,
            'input_schema' => ['type' => 'object'],
            'output_schema' => [],
        ]],
        'declared_but_not_registered' => ['shop/broken' => 'App\\Abilities\\Broken'],
    ])->and(inspectionPayload(AbilitiesInfo::class)['count'])->toBe(2);
});
