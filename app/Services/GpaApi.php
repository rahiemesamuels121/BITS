<?php

namespace App\Services;

use App\Services\Auth\GpaSession;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class GpaApi
{
    public function __construct(private GpaSession $session) {}

    /** @param array<string, int|string> $query */
    public function get(string $endpoint, array $query = [], bool $authenticated = false): ?Response
    {
        try {
            return $this->request($authenticated)->get($this->url($endpoint), $query);
        } catch (ConnectionException) {
            return null;
        }
    }

    /** @param array<string, mixed> $data */
    public function post(string $endpoint, array $data, bool $authenticated = false): ?Response
    {
        try {
            return $this->request($authenticated)->post($this->url($endpoint), $data);
        } catch (ConnectionException) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $application
     * @param  array<string, mixed>  $payment
     */
    public function submitApplication(array $application, array $payment, UploadedFile $receipt): ?Response
    {
        $stream = fopen($receipt->getPathname(), 'rb');

        try {
            return $this->request(true)
                ->timeout(20)
                ->attach('ApplicationJson', json_encode($application, JSON_THROW_ON_ERROR), null, ['Content-Type' => 'application/json'])
                ->attach('PaymentRequest', json_encode($payment, JSON_THROW_ON_ERROR), null, ['Content-Type' => 'application/json'])
                ->attach(config('gpa.payment_receipt_field'), $stream, str_replace(["\r", "\n", '"'], '', $receipt->getClientOriginalName()), ['Content-Type' => $receipt->getMimeType()])
                ->post($this->url(config('gpa.payment_endpoint')));
        } catch (ConnectionException) {
            return null;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /** @return array{articles: array, testimonials: array} */
    public function homeFeeds(): array
    {
        $responses = Http::pool(fn (Pool $pool): array => [
            $this->configure($pool->as('articles'))->get($this->url('Article/getAllArticles')),
            $this->configure($pool->as('testimonials'))->get($this->url('Testimonial/getAllTestimonials')),
        ]);

        return [
            'articles' => $this->rows($responses['articles'] instanceof Response ? $responses['articles'] : null),
            'testimonials' => $this->rows($responses['testimonials'] instanceof Response ? $responses['testimonials'] : null),
        ];
    }

    public function data(?Response $response): mixed
    {
        $body = $this->body($response);

        return $response?->successful() && ($body['success'] ?? true) === true
            ? ($body['data'] ?? null)
            : null;
    }

    public function rows(?Response $response): array
    {
        $data = $response?->successful() ? ($this->body($response)['data'] ?? []) : [];

        return is_array($data) && array_is_list($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    /** @return array<array-key, mixed> */
    public function body(?Response $response): array
    {
        $body = $response?->json();

        return is_array($body) ? $this->normalizeKeys($body) : [];
    }

    public function message(?Response $response, string $fallback): string
    {
        $message = $this->body($response)['message'] ?? null;

        return is_string($message) && filled($message) ? $message : $fallback;
    }

    /** @param array<array-key, mixed> $values */
    private function normalizeKeys(array $values): array
    {
        return array_map(fn (mixed $value): mixed => is_array($value) ? $this->normalizeKeys($value) : $value, array_change_key_case($values));
    }

    private function request(bool $authenticated): PendingRequest
    {
        $request = $this->configure(Http::createPendingRequest());
        if ($authenticated && ($token = $this->session->token()) !== null) {
            $request->withToken($token);
        }

        return $request;
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        return $request->acceptJson()
            ->withoutRedirecting()
            ->connectTimeout(2)
            ->timeout(5);
    }

    private function url(string $endpoint): string
    {
        return rtrim(config('gpa.api_url'), '/').'/'.ltrim($endpoint, '/');
    }
}
