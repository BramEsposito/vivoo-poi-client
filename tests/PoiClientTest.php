<?php

declare(strict_types=1);

namespace B35\Vivoo\Tests;

use B35\Vivoo\Exception\ApiException;
use B35\Vivoo\PoiClient;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class PoiClientTest extends TestCase
{
    private function makeClient(array $responses, array &$history = []): PoiClient
    {
        $mock    = new MockHandler($responses);
        $stack   = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $guzzle  = new Client(['handler' => $stack]);

        return new PoiClient($guzzle);
    }

    private function jsonResponse(mixed $data, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($data));
    }

    public function testGetCollectionsReturnsDecodedArray(): void
    {
        $payload = ['collections' => [['id' => 'POI', 'title' => 'POI']]];
        $client  = $this->makeClient([$this->jsonResponse($payload)]);

        $this->assertSame($payload, $client->getCollections());
    }

    public function testGetFeaturesPassesBboxAsCommaSeparatedString(): void
    {
        $history = [];
        $client  = $this->makeClient([$this->jsonResponse(['features' => []])], $history);

        $client->getFeatures('POI', ['bbox' => [2.5, 50.6, 5.9, 51.6]]);

        parse_str($history[0]['request']->getUri()->getQuery(), $params);
        $this->assertSame('2.5,50.6,5.9,51.6', $params['bbox']);
    }

    public function testGetFeaturesPassesSortbyAsCommaSeparatedString(): void
    {
        $history = [];
        $client  = $this->makeClient([$this->jsonResponse(['features' => []])], $history);

        $client->getFeatures('POI', ['sortby' => ['NAAM', 'GEMEENTE']]);

        parse_str($history[0]['request']->getUri()->getQuery(), $params);
        $this->assertSame('NAAM,GEMEENTE', $params['sortby']);
    }

    public function testGetFeaturesPassesFilterParams(): void
    {
        $history = [];
        $client  = $this->makeClient([$this->jsonResponse(['features' => []])], $history);

        $client->getFeatures('POI', [
            'filter'      => "GEMEENTE='Gent'",
            'filter-lang' => 'cql2-text',
        ]);

        parse_str($history[0]['request']->getUri()->getQuery(), $params);
        $this->assertSame("GEMEENTE='Gent'", $params['filter']);
        $this->assertSame('cql2-text', $params['filter-lang']);
    }

    public function testGetFeatureUrlEncodesCollectionAndFeatureId(): void
    {
        $history = [];
        $client  = $this->makeClient([$this->jsonResponse(['id' => '1 2'])], $history);

        $client->getFeature('My Collection', '1 2');

        $path = $history[0]['request']->getUri()->getPath();
        $this->assertStringContainsString('My%20Collection', $path);
        $this->assertStringContainsString('1%202', $path);
    }

    public function testSearchFeaturesUsesPostMethod(): void
    {
        $history = [];
        $client  = $this->makeClient([$this->jsonResponse(['features' => []])], $history);

        $client->searchFeatures('POI', ['limit' => 5]);

        $this->assertSame('POST', $history[0]['request']->getMethod());
    }

    public function testThrowsApiExceptionOnGuzzleError(): void
    {
        $mock   = new MockHandler([
            new RequestException('Connection refused', new Request('GET', '/')),
        ]);
        $client = new PoiClient(new Client(['handler' => HandlerStack::create($mock)]));

        $this->expectException(ApiException::class);
        $client->getCollections();
    }

    public function testThrowsApiExceptionOnInvalidJson(): void
    {
        $client = $this->makeClient([
            new Response(200, [], 'not-json'),
        ]);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('/Invalid JSON/');
        $client->getCollections();
    }
}
