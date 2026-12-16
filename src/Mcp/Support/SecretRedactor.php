<?php

declare(strict_types=1);

namespace Pollora\Nectar\Mcp\Support;

/**
 * Removes secrets from the free text a tool relays: messages written by checks, commands and
 * exceptions, which can quote a connection string or a configured value.
 *
 * It masks the values this application holds under a secret-looking name (configuration,
 * environment, WordPress constants), credentials written in a URL, and `name=value` pairs.
 * Values shorter than six characters are not searched for: they would mask ordinary words.
 *
 * @internal
 */
final readonly class SecretRedactor
{
    private const int SHORTEST_SECRET = 6;

    /**
     * Narrower than the pattern of OptionSecretGuard, which refuses a whole option: here a name
     * decides which values are erased from every text, and "is_author" must not erase "author".
     */
    private const string SECRET_NAME = '/pass(word|wd)|(^|_)pass($|_)|pwd|secret|token|api[_-]?key|private[_-]?key|salt|credential|license[_-]?key|(^|_)(key|dsn)$/i';

    private const string URL_CREDENTIALS = '#(?<=://)[^/\s:@\'"]*:[^/\s\'"]*(?=@)#';

    private const string ASSIGNMENT = '/\b([\w.-]*(?:password|passwd|pwd|secret|token|api[_-]?key|private[_-]?key|salt|license[_-]?key)[\w.-]*)(\s*[=:]\s*)(?![\s\'"]*(?:yes|no)\b)("[^"]*"|\'[^\']*\'|[^\s,;&)]+)/i';

    private const array WORDPRESS_CONSTANTS = [
        'DB_PASSWORD', 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY',
        'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT',
    ];

    /**
     * @param  list<string>  $secrets  The values to mask wherever they appear, longest first
     */
    private function __construct(private array $secrets) {}

    public static function fromApplication(): self
    {
        $secrets = [];

        $collect = static function (mixed $name, mixed $value) use (&$collect, &$secrets): void {
            if (is_array($value)) {
                foreach ($value as $key => $entry) {
                    $collect($key, $entry);
                }

                return;
            }

            $name = is_string($name) ? $name : '';

            // A class name (an alias, a middleware) is not a secret, whatever the entry is called.
            if (is_string($value) && strlen($value) >= self::SHORTEST_SECRET && self::namesSecret($name)
                && ! str_contains($value, '\\')) {
                $secrets[] = $value;
            }
        };

        $collect('', config()->all());
        $collect('', $_ENV);
        $collect('', $_SERVER);

        foreach (self::WORDPRESS_CONSTANTS as $constant) {
            if (defined($constant)) {
                $collect($constant, constant($constant));
            }
        }

        $secrets = array_values(array_unique($secrets));
        usort($secrets, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return new self($secrets);
    }

    /**
     * Whether the value held under this name is to be hidden.
     */
    public static function namesSecret(string $name): bool
    {
        return preg_match(self::SECRET_NAME, $name) === 1;
    }

    /**
     * The same structure with every string cleaned.
     */
    public function redact(mixed $value): mixed
    {
        if (is_string($value)) {
            return $this->text($value);
        }

        if (! is_array($value)) {
            return $value;
        }

        return array_map($this->redact(...), $value);
    }

    public function text(string $text): string
    {
        $text = str_replace($this->secrets, OptionSecretGuard::MASK, $text);
        $text = (string) preg_replace(self::URL_CREDENTIALS, OptionSecretGuard::MASK, $text);

        return (string) preg_replace(self::ASSIGNMENT, '$1$2'.OptionSecretGuard::MASK, $text);
    }
}
