<?php

namespace App\Jobs;

use App\Models\Connector;
use App\Support\ConnectorDelivery;
use App\Support\Locales;

/**
 * One event on its way to one connector.
 *
 * Dispatched after the response rather than queued, so it needs no worker.
 * Holds the connector's id rather than the model, so a connector removed in
 * the meantime is simply skipped.
 */
final class DeliverConnectorEvent
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly int $connectorId,
        public readonly array $payload,
    ) {}

    public function handle(): void
    {
        $connector = Connector::find($this->connectorId);

        if ($connector === null || ! $connector->isConnected()) {
            return;
        }

        // Whatever lands in the owner's sheets, docs and inbox is in their
        // language, not that of the visitor whose request set it off.
        $locale = $connector->user?->preferredLocale() ?? Locales::siteDefault();

        Locales::using($locale, fn () => ConnectorDelivery::send($connector, $this->payload));
    }
}
