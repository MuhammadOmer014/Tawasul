<?php

namespace App\Rules;

use App\Support\ConnectorCatalogue;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A webhook URL the server may post to on a user's behalf.
 *
 * Always HTTPS. For a named service, the host must be that service's own, so
 * a Slack connector cannot be pointed somewhere else. For the generic webhook
 * the host must be a public name: no localhost, no private or reserved IPs,
 * so the server cannot be used to reach machines on its own network.
 */
final class ConnectorWebhookUrl implements ValidationRule
{
    public function __construct(private readonly string $provider) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = is_string($value) ? parse_url($value) : false;

        if ($parts === false || ($parts['scheme'] ?? null) !== 'https' || ! isset($parts['host'])) {
            $fail(__('Enter the full https:// address the service gave you.'));

            return;
        }

        $host = mb_strtolower($parts['host']);
        $allowed = ConnectorCatalogue::hosts($this->provider);

        if ($allowed !== null) {
            $matches = array_filter(
                $allowed,
                fn (string $domain): bool => $host === $domain || str_ends_with($host, ".{$domain}"),
            );

            if ($matches === []) {
                $fail(__('That does not look like a :provider webhook address.', [
                    'provider' => ConnectorCatalogue::label($this->provider),
                ]));
            }

            return;
        }

        if (! $this->isPublicHost($host)) {
            $fail(__('The address must be a public website, not a local or private one.'));
        }
    }

    private function isPublicHost(string $host): bool
    {
        $host = trim($host, '[]');

        if ($host === 'localhost' || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            ) !== false;
        }

        // A bare name with no dot is an intranet host.
        return str_contains($host, '.');
    }
}
