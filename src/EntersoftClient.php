<?php

declare(strict_types=1);

namespace TecDynamics\Entersoft;

use SoapClient;
use SoapFault;
use SoapHeader;
use Throwable;

/**
 * Minimal wrapper around the Entersoft SOAP web service.
 *
 * Design notes:
 *   - One client instance == one authenticated session.
 *   - All request errors are normalised to EntersoftException so callers
 *     never have to catch SoapFault directly.
 *   - The client is intentionally stateless beyond the SoapClient itself;
 *     use a DI container or a per-job factory in real applications.
 *
 * IMPORTANT: the exact operation names, header shape and parameter envelopes
 * vary by Entersoft installation. Treat the methods below as a TEMPLATE — map
 * them to the operations actually exposed by your Entersoft WSDL.
 */
final class EntersoftClient
{
    private SoapClient $soap;

    public function __construct(
        private readonly string $endpoint,
        private readonly string $username,
        private readonly string $password,
        private readonly string $subscriptionKey,
        private readonly int $timeoutSeconds = 30,
        private readonly bool $debug = false
    ) {
        if ($this->endpoint === '' || $this->username === '' || $this->password === '') {
            throw new EntersoftException(
                'Missing required Entersoft connection parameter.',
                EntersoftException::ERR_VALIDATION
            );
        }

        try {
            $this->soap = new SoapClient($this->endpoint . '?wsdl', [
                'trace'              => $this->debug,
                'exceptions'         => true,
                'connection_timeout' => $this->timeoutSeconds,
                'cache_wsdl'         => WSDL_CACHE_BOTH,
                'keep_alive'         => true,
                'soap_version'       => SOAP_1_2,
                'stream_context'     => stream_context_create([
                    'http' => ['timeout' => $this->timeoutSeconds],
                    'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
                ]),
            ]);
        } catch (SoapFault $e) {
            throw new EntersoftException(
                'Could not load Entersoft WSDL: ' . $e->getMessage(),
                EntersoftException::ERR_TRANSPORT,
                $e
            );
        }

        $this->attachAuthHeader();
    }

    /**
     * Make a SOAP call and return the decoded response payload.
     *
     * @param string $operation The WSDL operation name (e.g. "ExecuteQuery").
     * @param array<string,mixed> $params Parameter envelope.
     * @return mixed Decoded response (object/array depending on WSDL).
     * @throws EntersoftException
     */
    public function call(string $operation, array $params = []): mixed
    {
        if ($this->debug) {
            fwrite(STDERR, "[entersoft] -> {$operation} " . json_encode($params, JSON_UNESCAPED_UNICODE) . PHP_EOL);
        }

        try {
            $response = $this->soap->__soapCall($operation, [$params]);
        } catch (SoapFault $e) {
            throw $this->classifySoapFault($e, $operation);
        } catch (Throwable $e) {
            throw new EntersoftException(
                "Unexpected error calling {$operation}: " . $e->getMessage(),
                EntersoftException::ERR_REMOTE,
                $e
            );
        }

        if ($this->debug) {
            fwrite(STDERR, "[entersoft] <- {$operation} " . substr(json_encode($response, JSON_UNESCAPED_UNICODE) ?: '', 0, 500) . PHP_EOL);
        }

        return $response;
    }

    /** Lightweight liveness check; safe to run on a schedule. */
    public function ping(): bool
    {
        try {
            // Map this to whatever cheap, idempotent op exists in your WSDL
            // (e.g. fetching server time, executing a SELECT 1, etc.).
            $this->call('Ping');
            return true;
        } catch (EntersoftException) {
            return false;
        }
    }

    /** Build a typed factory for product-related calls. */
    public function products(): Resources\Products
    {
        return new Resources\Products($this);
    }

    /** Build a typed factory for customer-related calls. */
    public function customers(): Resources\Customers
    {
        return new Resources\Customers($this);
    }

    /** Build a typed factory for order-related calls. */
    public function orders(): Resources\Orders
    {
        return new Resources\Orders($this);
    }

    /** Build a typed factory for inventory-related calls. */
    public function inventory(): Resources\Inventory
    {
        return new Resources\Inventory($this);
    }

    // -------------------------------------------------------------- internals

    private function attachAuthHeader(): void
    {
        $headerBody = [
            'Username'        => $this->username,
            'Password'        => $this->password,
            'SubscriptionKey' => $this->subscriptionKey,
        ];

        // The namespace + element name below are placeholders; adjust to
        // whatever your Entersoft WSDL declares for its auth header.
        $authHeader = new SoapHeader(
            'http://entersoft.example/auth',
            'AuthHeader',
            $headerBody,
            mustUnderstand: false
        );

        $this->soap->__setSoapHeaders([$authHeader]);
    }

    private function classifySoapFault(SoapFault $e, string $operation): EntersoftException
    {
        $message = $e->getMessage();
        $haystack = strtolower($message);

        $code = match (true) {
            str_contains($haystack, 'timed out'),
            str_contains($haystack, 'connection refused'),
            str_contains($haystack, 'could not connect') => EntersoftException::ERR_TRANSPORT,

            str_contains($haystack, 'unauthorized'),
            str_contains($haystack, 'invalid credentials'),
            str_contains($haystack, 'access denied') => EntersoftException::ERR_AUTH,

            str_contains($haystack, 'too many requests'),
            str_contains($haystack, 'throttle') => EntersoftException::ERR_THROTTLED,

            default => EntersoftException::ERR_REMOTE,
        };

        return new EntersoftException(
            "Entersoft fault on {$operation}: {$message}",
            $code,
            $e,
            ['operation' => $operation]
        );
    }
}
