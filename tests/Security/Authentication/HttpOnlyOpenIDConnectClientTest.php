<?php

declare(strict_types=1);

namespace Pastell\Tests\Security\Authentication;

use InvalidArgumentException;
use Jumbojett\OpenIDConnectClient;
use Jumbojett\OpenIDConnectClientException;
use Pastell\Security\Authentication\OpenIDConnectClientFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HttpOnlyOpenIDConnectClientTest extends TestCase
{
    private function getClient(string $providerUrl): OpenIDConnectClient
    {
        $client = (new OpenIDConnectClientFactory())->getInstance($providerUrl, 'id', 'secret');
        $client->setTimeout(1);
        return $client;
    }

    public static function forbiddenUrlProvider(): \Generator
    {
        yield 'gopher' => ['gopher://127.0.0.1:1/_PING'];
        yield 'dict' => ['dict://127.0.0.1:1/PING'];
        yield 'ftp' => ['ftp://127.0.0.1:1/'];
        yield 'file' => ['file:///etc/hostname'];
        yield 'uppercase scheme' => ['GOPHER://127.0.0.1:1/_PING'];
    }

    #[DataProvider('forbiddenUrlProvider')]
    public function testProviderUrlIsLimitedToHttp(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->getClient($url)->requestClientCredentialsToken();
    }

    #[DataProvider('forbiddenUrlProvider')]
    public function testEndpointsAreLimitedToHttp(string $url): void
    {
        $client = $this->getClient('https://provider.test');
        $client->providerConfigParam(['token_endpoint' => $url]);

        $this->expectException(InvalidArgumentException::class);
        $client->requestClientCredentialsToken();
    }

    public static function httpUrlProvider(): \Generator
    {
        yield 'http' => ['http://provider.test'];
        yield 'uppercase scheme' => ['HTTP://provider.test'];
        yield 'without scheme' => ['provider.test'];
        yield 'protocol that curl would guess from the host name' => ['dict.provider.test'];
        yield 'scheme separator in the query' => ['dict.provider.test/SET:key:value?x=://y'];
    }

    #[DataProvider('httpUrlProvider')]
    public function testProviderIsCalledInHttp(string $url): void
    {
        // Used as a proxy, so that the host name does not need to be resolved
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $client = $this->getClient($url);
        $client->setHttpProxy('http://' . stream_socket_get_name($server, false));

        try {
            $client->requestClientCredentialsToken();
            self::fail('The server never answers');
        } catch (OpenIDConnectClientException) {
            $connection = stream_socket_accept($server, 0);
            self::assertStringStartsWith('GET http://', (string)fread($connection, 1024));
        } finally {
            fclose($server);
        }
    }
}
