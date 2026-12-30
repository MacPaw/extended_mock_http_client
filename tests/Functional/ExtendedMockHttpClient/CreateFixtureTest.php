<?php

declare(strict_types=1);

namespace ExtendedMockHttpClient\Tests\Functional\ExtendedMockHttpClient\Request;

use ExtendedMockHttpClient\Excpetion\NotFountSuitableFixtureException;
use ExtendedMockHttpClient\Tests\Functional\ExtendedMockHttpClient\AbstractExtendedMockHttpClientTestCase;

class CreateFixtureTest extends AbstractExtendedMockHttpClientTestCase
{
    public function testEmpty(): void
    {
        $httpFixture = $this->client->createFixture();
        $this->client->addFixture($httpFixture);

        $this->client->request('GET', 'https://test.test/foo?foo=bar', [
            'headers' => [
                'x-header' => 'x-value',
                'Content-Type' => 'application/json'
            ]
        ]);

        $this->expectNotToPerformAssertions();
    }

    public function testWithAllArguments(): void
    {
        $httpFixture = $this->client->createFixture(
            'POST',
            'https://test.test/foo',
            '{"foo":"bar"}',
            [
                'x-header' => 'x-value',
            ],
            200,
            'ok'
        );
        $this->client->addFixture($httpFixture);

        $response = $this->client->request('POST', 'https://test.test/foo?foo=bar', [
            'json' => [
                'foo' => 'bar'
            ],
            'headers' => [
                'x-header' => 'x-value',
                'Content-Type' => 'application/json'
            ]
        ]);

        self::assertEquals(200, $response->getStatusCode());
        self::assertEquals('ok', $response->getContent());
    }

    public function testFail(): void
    {
        $httpFixture = $this->client->createFixture(
            'POST',
            'https://test.test/foo',
            '{"foo":"bar"}',
            [
                'x-header' => 'x-value',
            ],
            200,
            'ok'
        );
        $this->client->addFixture($httpFixture);

        $this->expectException(NotFountSuitableFixtureException::class);

        $this->client->request('GET', 'https://test.test');
    }

    public function testWithQueryMatchesExpectedFixture(): void
    {
        $this->client->addFixture($this->client->createFixture(
            'GET',
            'https://test.test/users?page=1&email=a%40b.com',
            null,
            null,
            200,
            'page-1'
        ));
        $this->client->addFixture($this->client->createFixture(
            'GET',
            'https://test.test/users?page=2&email=a%40b.com',
            null,
            null,
            200,
            'page-2'
        ));

        $response = $this->client->request('GET', 'https://test.test/users?email=a%40b.com&page=2');

        self::assertEquals(200, $response->getStatusCode());
        self::assertEquals('page-2', $response->getContent());
    }

    public function testWithQueryFailsOnDifferentQuery(): void
    {
        $this->client->addFixture($this->client->createFixture(
            'GET',
            'https://test.test/users?page=1',
            null,
            null,
            200,
            'page-1'
        ));

        $this->expectException(NotFountSuitableFixtureException::class);

        $this->client->request('GET', 'https://test.test/users?page=2');
    }

    public function testWithQueryFailsOnExtraQueryParameter(): void
    {
        $this->client->addFixture($this->client->createFixture(
            'GET',
            'https://test.test/users?page=1',
            null,
            null,
            200,
            'page-1'
        ));

        $this->expectException(NotFountSuitableFixtureException::class);

        $this->client->request('GET', 'https://test.test/users?page=1&extra=1');
    }
}
