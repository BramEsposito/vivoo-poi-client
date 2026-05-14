<?php

declare(strict_types=1);

namespace B35\Vivoo\Tests\Exception;

use B35\Vivoo\Exception\ApiException;
use PHPUnit\Framework\TestCase;

class ApiExceptionTest extends TestCase
{
    public function testGetStatusCode(): void
    {
        $e = new ApiException('Not Found', 404, '{"error":"not found"}');

        $this->assertSame(404, $e->getStatusCode());
    }

    public function testGetResponseBody(): void
    {
        $e = new ApiException('Not Found', 404, '{"error":"not found"}');

        $this->assertSame('{"error":"not found"}', $e->getResponseBody());
    }

    public function testNullResponseBody(): void
    {
        $e = new ApiException('Connection error', 0, null);

        $this->assertNull($e->getResponseBody());
    }

    public function testMessageIsAccessible(): void
    {
        $e = new ApiException('Something went wrong', 500);

        $this->assertSame('Something went wrong', $e->getMessage());
    }

    public function testIsRuntimeException(): void
    {
        $e = new ApiException('err');

        $this->assertInstanceOf(\RuntimeException::class, $e);
    }

    public function testPreviousExceptionIsChained(): void
    {
        $cause = new \RuntimeException('original');
        $e     = new ApiException('wrapped', 0, null, $cause);

        $this->assertSame($cause, $e->getPrevious());
    }
}
