<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Pollora\Doctor\Application\Services\Doctor;
use Pollora\Doctor\Domain\Contracts\CheckInterface;
use Pollora\Doctor\Domain\Enums\RunContext;
use Pollora\Doctor\Domain\Models\CheckResult;
use Pollora\Doctor\UI\Console\DoctorCommand;
use Pollora\Nectar\Mcp\Nectar;
use Pollora\Nectar\Mcp\Tools\PolloraDoctor;

it('says doctor is unavailable on a framework without it', function (): void {
    Nectar::tool(PolloraDoctor::class)
        ->assertOk()
        ->assertSee(['"available":false', '13.34']);
});

it('reports what the framework doctor command reports, secrets masked', function (): void {
    config(['database.connections.mysql.password' => 'hunter2-hunter2']);

    $check = Mockery::mock(CheckInterface::class);
    $check->shouldReceive('id')->andReturn('database');
    $check->shouldReceive('label')->andReturn('Database');
    $check->shouldReceive('runsIn')->andReturn([RunContext::Console]);
    $check->shouldReceive('run')->andReturn(CheckResult::error('Cannot connect with hunter2-hunter2', ['mysql://root:pw@db'], 'Fix it'));

    app()->instance(Doctor::class, new Doctor([$check]));
    app(Kernel::class)->registerCommand(app(DoctorCommand::class));

    Nectar::tool(PolloraDoctor::class)
        ->assertOk()
        ->assertSee(['"available":true', '"errors":1', 'Cannot connect with [masqué]', 'mysql://[masqué]@db', 'Fix it'])
        ->assertDontSee('hunter2');
});

it('reports a command that fails without leaking what it says', function (): void {
    Artisan::command('pollora:doctor {--json}', fn () => throw new RuntimeException('password=hunter2'));

    Nectar::tool(PolloraDoctor::class)
        ->assertHasErrors(['pollora:doctor failed: password=[masqué]']);
});

it('reports output that is not a report', function (): void {
    Artisan::command('pollora:doctor {--json}', function (): void {
        $this->line('nothing to see');
    });

    Nectar::tool(PolloraDoctor::class)->assertHasErrors(['did not print a JSON report']);
});
