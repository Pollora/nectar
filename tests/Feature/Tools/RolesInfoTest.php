<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Pollora\Nectar\Mcp\Nectar;
use Pollora\Nectar\Mcp\Support\PolloraCommand;
use Pollora\Nectar\Mcp\Tools\RolesInfo;
use Pollora\Role\Domain\Contracts\RoleStoreInterface;
use Pollora\Role\Infrastructure\Laravel\Console\RoleDumpCommand;

afterEach(function (): void {
    unset($GLOBALS['nectar_test_roles']);
});

function fakeRolesList(string $output): void
{
    Artisan::command('pollora:roles:list {--json}', function () use ($output): void {
        $this->line($output);
    });
}

it('says roles are unavailable on a framework without them', function (): void {
    Nectar::tool(RolesInfo::class)
        ->assertOk()
        ->assertSee(['"available":false', '13.35']);
});

it('lists the roles and only dry-runs the dump command', function (): void {
    $GLOBALS['nectar_test_roles'] = ['librarian' => ['name' => 'Librarian', 'capabilities' => ['read' => true]]];
    fakeRolesList((string) json_encode([['slug' => 'librarian', 'origin' => 'declared by App\\Roles\\Librarian', 'users' => 2]]));

    $store = Mockery::mock(RoleStoreInterface::class);
    $store->shouldReceive('storedRoles')->andReturn([]);
    $store->shouldNotReceive('saveStoredRoles');
    app()->instance(RoleStoreInterface::class, $store);
    app(Kernel::class)->registerCommand(app(RoleDumpCommand::class));

    Nectar::tool(RolesInfo::class)
        ->assertOk()
        ->assertSee(['"count":1', 'declared by', 'librarian', 'added', 'Dry run']);
});

it('lists the roles without a dump command', function (): void {
    fakeRolesList('[]');

    Nectar::tool(RolesInfo::class)
        ->assertOk()
        ->assertSee(['"count":0', '"database_differences":null']);
});

it('reports output that is not a list', function (): void {
    fakeRolesList('WordPress is not loaded.');

    Nectar::tool(RolesInfo::class)->assertHasErrors(['did not print a JSON list']);
});

it('reports a command that fails', function (): void {
    Artisan::command('pollora:roles:list {--json}', fn () => throw new RuntimeException('secret=abc'));

    Nectar::tool(RolesInfo::class)->assertHasErrors(['The roles could not be read: secret=[masqué]']);
});

it('answers the roles and the differences line by line, trimmed', function (): void {
    fakeRolesList('[{"slug":"editor"}]');
    Artisan::command('pollora:roles:dump {--force}', function (): void {
        $this->line('   librarian added   ');
        $this->line('');
        $this->line('editor changed');
    });

    expect(inspectionPayload(RolesInfo::class))->toBe([
        'available' => true,
        'count' => 1,
        'roles' => [['slug' => 'editor']],
        'database_differences' => ['librarian added', 'editor changed'],
    ]);
});

it('trims what a command prints', function (): void {
    fakeRolesList("\n  [] \n");

    expect(PolloraCommand::output('pollora:roles:list', ['--json' => true]))->toBe('[]');
});
