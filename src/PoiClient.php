<?php

declare(strict_types=1);

namespace B35\Vivoo;

use B35\Vivoo\Exception\ApiException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;

/**
 * PHP client for the Vlaanderen POI OGC API Features.
 *
 * @see https://geo.api.vlaanderen.be/POI/ogc/features/v1
 */
class PoiClient
{
    private const BASE_URL = 'https://geo.api.vlaanderen.be/POI/ogc/features/v1/';

    private readonly Client $http;

    public function __construct(?Client $http = null)
    {
        $this->http = $http ?? new Client([
            'base_uri' => self::BASE_URL,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * GET / — landing page with links to API definition, conformance, and collections.
     *
     * @return array<string, mixed>
     */
    public function getLandingPage(): array
    {
        return $this->get('');
    }

    /**
     * GET /conformance — list of conformance classes supported by the server.
     *
     * @return array<string, mixed>
     */
    public function getConformanceDeclaration(): array
    {
        return $this->get('conformance');
    }

    /**
     * GET /functions — CQL filter functions supported by the server.
     *
     * @return array<string, mixed>
     */
    public function getCQLFunctions(): array
    {
        return $this->get('functions');
    }

    /**
     * GET /collections — list all feature collections in the dataset.
     *
     * @return array<string, mixed>
     */
    public function getCollections(): array
    {
        return $this->get('collections');
    }

    /**
     * GET /collections/{collectionId} — describe a single feature collection.
     *
     * @return array<string, mixed>
     */
    public function describeCollection(string $collectionId): array
    {
        return $this->get('collections/' . rawurlencode($collectionId));
    }

    /**
     * GET /collections/{collectionId}/queryables — list queryable attributes for a collection.
     *
     * @return array<string, mixed>
     */
    public function getQueryables(string $collectionId): array
    {
        return $this->get(
            'collections/' . rawurlencode($collectionId) . '/queryables',
            [],
            'application/schema+json',
        );
    }

    /**
     * GET /collections/{collectionId}/items — fetch features from a collection.
     *
     * @param array{
     *   limit?: int,
     *   bbox?: float[],
     *   datetime?: string,
     *   filter?: string,
     *   filter-lang?: string,
     *   filter-crs?: string,
     *   sortby?: string[],
     *   crs?: string,
     *   bbox-crs?: string,
     * } $params
     * @return array<string, mixed>
     */
    public function getFeatures(string $collectionId, array $params = []): array
    {
        $query = $this->buildFeaturesQuery($params);

        return $this->get('collections/' . rawurlencode($collectionId) . '/items', $query, 'application/geo+json');
    }

    /**
     * POST /collections/{collectionId}/search — search features using a request body.
     *
     * @param array{
     *   limit?: int,
     *   bbox?: float[],
     *   datetime?: string,
     *   filter?: string,
     *   filter-lang?: string,
     *   filter-crs?: string,
     *   sortby?: string[],
     *   crs?: string,
     *   bbox-crs?: string,
     *   ids?: string[],
     * } $body
     * @return array<string, mixed>
     */
    public function searchFeatures(string $collectionId, array $body = []): array
    {
        return $this->post('collections/' . rawurlencode($collectionId) . '/search', $body);
    }

    /**
     * GET /collections/{collectionId}/items/{featureId} — fetch a single feature by ID.
     *
     * @param array{ crs?: string } $params
     * @return array<string, mixed>
     */
    public function getFeature(string $collectionId, string $featureId, array $params = []): array
    {
        $query = array_filter(['crs' => $params['crs'] ?? null]);

        return $this->get(
            'collections/' . rawurlencode($collectionId) . '/items/' . rawurlencode($featureId),
            $query,
            'application/geo+json',
        );
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function buildFeaturesQuery(array $params): array
    {
        $query = [];

        if (isset($params['limit'])) {
            $query['limit'] = (int) $params['limit'];
        }

        if (isset($params['bbox']) && is_array($params['bbox'])) {
            // OGC API expects bbox as a comma-separated string
            $query['bbox'] = implode(',', $params['bbox']);
        }

        foreach (['datetime', 'filter', 'filter-lang', 'filter-crs', 'crs', 'bbox-crs'] as $key) {
            if (isset($params[$key])) {
                $query[$key] = $params[$key];
            }
        }

        if (isset($params['sortby']) && is_array($params['sortby'])) {
            $query['sortby'] = implode(',', $params['sortby']);
        }

        return $query;
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query = [], ?string $accept = null): array
    {
        try {
            $options = [];
            if ($query) {
                $options[RequestOptions::QUERY] = $query;
            }
            if ($accept !== null) {
                $options[RequestOptions::HEADERS] = ['Accept' => $accept];
            }

            $response = $this->http->get($path, $options);

            return $this->decodeResponse((string) $response->getBody(), $response->getStatusCode());
        } catch (GuzzleException $e) {
            throw new ApiException($e->getMessage(), $e->getCode(), null, $e);
        }
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function post(string $path, array $body): array
    {
        try {
            $response = $this->http->post($path, [
                RequestOptions::JSON => $body,
            ]);

            return $this->decodeResponse((string) $response->getBody(), $response->getStatusCode());
        } catch (GuzzleException $e) {
            throw new ApiException($e->getMessage(), $e->getCode(), null, $e);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(string $body, int $statusCode): array
    {
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException(
                'Invalid JSON response: ' . json_last_error_msg(),
                $statusCode,
                $body,
            );
        }

        return $data;
    }
}
