<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NotBuggySoapClientTest extends TestCase
{
    private const CURL_UNSUPPORTED_PROTOCOL = 1;
    private const CURL_COULD_NOT_CONNECT = 7;

    private string $wsdlPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wsdlPath = tempnam(sys_get_temp_dir(), 'pastell_wsdl_');
    }

    protected function tearDown(): void
    {
        unlink($this->wsdlPath);
        parent::tearDown();
    }

    /**
     * Nothing listens on port 1: "could not connect" means that curl accepted the protocol and tried to reach the host
     */
    public static function locationProvider(): Generator
    {
        yield 'gopher' => ['gopher://127.0.0.1:1/_PING', self::CURL_UNSUPPORTED_PROTOCOL];
        yield 'dict' => ['dict://127.0.0.1:1/PING', self::CURL_UNSUPPORTED_PROTOCOL];
        yield 'file' => ['file:///etc/hostname', self::CURL_UNSUPPORTED_PROTOCOL];
        yield 'http' => ['http://127.0.0.1:1/', self::CURL_COULD_NOT_CONNECT];
        yield 'https' => ['https://127.0.0.1:1/', self::CURL_COULD_NOT_CONNECT];
    }

    #[DataProvider('locationProvider')]
    public function testOnlyHttpLocationsOfTheWsdlAreCalled(string $location, int $expectedCurlError): void
    {
        file_put_contents($this->wsdlPath, $this->getWsdl($location));
        $client = (new SoapClientFactory())->getInstance(
            $this->wsdlPath,
            ['login' => '', 'use_curl' => 1, 'cache_wsdl' => WSDL_CACHE_NONE]
        );

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("curl error ($expectedCurlError)");
        $client->__soapCall('ping', []);
    }

    public static function ftpWsdlProvider(): Generator
    {
        yield 'url' => [false];
        yield 'import' => [true];
    }

    #[DataProvider('ftpWsdlProvider')]
    public function testWsdlIsNotLoadedFromFtp(bool $fromImport): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $wsdl = 'ftp://' . stream_socket_get_name($server, false) . '/test.wsdl';
        if ($fromImport) {
            file_put_contents(
                $this->wsdlPath,
                "<definitions xmlns=\"http://schemas.xmlsoap.org/wsdl/\"><import location=\"$wsdl\"/></definitions>"
            );
            $wsdl = $this->wsdlPath;
        }
        // The server never answers
        $previousTimeout = ini_set('default_socket_timeout', '1');

        try {
            (new SoapClientFactory())->getInstance($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
            self::fail('The WSDL should not be loaded');
        } catch (SoapFault) {
            self::assertFalse(@stream_socket_accept($server, 0));
        } finally {
            ini_set('default_socket_timeout', $previousTimeout);
            fclose($server);
        }
        self::assertContains('ftp', stream_get_wrappers());
        self::assertContains('ftps', stream_get_wrappers());
    }

    private function getWsdl(string $location): string
    {
        return <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <definitions name="Test" targetNamespace="urn:test" xmlns:tns="urn:test"
                         xmlns="http://schemas.xmlsoap.org/wsdl/"
                         xmlns:soap="http://schemas.xmlsoap.org/wsdl/soap/">
                <message name="pingRequest"/>
                <portType name="TestPort">
                    <operation name="ping"><input message="tns:pingRequest"/></operation>
                </portType>
                <binding name="TestBinding" type="tns:TestPort">
                    <soap:binding style="rpc" transport="http://schemas.xmlsoap.org/soap/http"/>
                    <operation name="ping">
                        <soap:operation soapAction="ping"/>
                        <input><soap:body use="literal" namespace="urn:test"/></input>
                    </operation>
                </binding>
                <service name="TestService">
                    <port name="TestPort" binding="tns:TestBinding">
                        <soap:address location="$location"/>
                    </port>
                </service>
            </definitions>
            XML;
    }
}
