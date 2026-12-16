<?php

declare(strict_types=1);

use Pollora\Nectar\Mcp\Support\SecretRedactor;

afterEach(function (): void {
    unset($_ENV['NECTAR_TEST_TOKEN']);
});

it('masks the values the application holds under a secret-looking name', function (): void {
    config([
        'database.connections.mysql.password' => 'hunter2-hunter2',
        'services.stripe.key' => 'sk_live_abcdef',
        'logging.channels.sentry.dsn' => 'sentry-dsn-value',
    ]);
    $_ENV['NECTAR_TEST_TOKEN'] = 'token-from-the-environment';

    $text = SecretRedactor::fromApplication()->text('a hunter2-hunter2 b sk_live_abcdef c sentry-dsn-value d token-from-the-environment e');

    expect($text)->toBe('a [masqué] b [masqué] c [masqué] d [masqué] e');
});

it('leaves ordinary and very short values alone', function (): void {
    config([
        'app.name' => 'Pollora Demo',
        'database.connections.mysql.password' => 'db',
    ]);

    expect(SecretRedactor::fromApplication()->text('Pollora Demo uses db'))->toBe('Pollora Demo uses db');
});

it('masks credentials in a URL and in assignments', function (string $text, string $expected): void {
    expect(SecretRedactor::fromApplication()->text($text))->toBe($expected);
})->with([
    'url' => ['redis://admin:s3cr3t@cache:6379', 'redis://[masqué]@cache:6379'],
    'assignment' => ['DB_PASSWORD=abc123 is set', 'DB_PASSWORD=[masqué] is set'],
    'quoted' => ["api_key: 'abc def'", 'api_key: [masqué]'],
    'whether a password was sent' => ['Access denied (using password: YES)', 'Access denied (using password: YES)'],
]);

it('cleans every string of a structure and keeps the rest', function (): void {
    $redacted = SecretRedactor::fromApplication()->redact(['a' => ['token=xyz', 3, null, true]]);

    expect($redacted)->toBe(['a' => ['token=[masqué]', 3, null, true]]);
});

it('does not erase ordinary words and class names held under a name that only looks alike', function (): void {
    config([
        'wordpress.conditions.is_author' => 'author',
        'app.aliases.Password' => 'Illuminate\\Support\\Facades\\Password',
    ]);

    $text = 'author Illuminate\\Support\\Facades\\Password';

    expect(SecretRedactor::fromApplication()->text($text))->toBe($text);
});

it('masks a secret of six characters, from the server environment and from a WordPress constant', function (): void {
    config(['mail.mailers.smtp.password' => 'abc123']);
    $_SERVER['NECTAR_TEST_SECRET'] = 'from-the-server';
    defined('NONCE_SALT') || define('NONCE_SALT', 'salt-from-wordpress');

    $text = SecretRedactor::fromApplication()->text('abc123 from-the-server '.NONCE_SALT);
    unset($_SERVER['NECTAR_TEST_SECRET']);

    expect($text)->toBe('[masqué] [masqué] [masqué]');
});

it('masks the longest secret first, so that no part of it is left', function (): void {
    config([
        'services.short.secret' => 'abcdef',
        'services.long.secret' => 'abcdef-and-the-rest',
    ]);

    expect(SecretRedactor::fromApplication()->text('abcdef-and-the-rest'))->toBe('[masqué]');
});
