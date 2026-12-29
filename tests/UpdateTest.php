<?php

declare(strict_types=1);

namespace Asher\Tests;

use Asher\Client;
use PHPUnit\Framework\TestCase;

final class UpdateTest extends TestCase
{
    /** @var resource */
    private static $server;
    private static string $log;
    private static string $url;

    public static function setUpBeforeClass(): void
    {
        self::$log = (string) tempnam(sys_get_temp_dir(), 'asher');

        // Ask the system for a free port, then hand it to the server.
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        self::$url = "http://{$address}";

        self::$server = proc_open(
            [PHP_BINARY, '-S', $address, __DIR__ . '/Fixtures/server.php'],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            null,
            ['ASHER_TEST_LOG' => self::$log] + getenv(),
        );

        for ($i = 0; $i < 100; $i++) {
            if (@file_get_contents(self::$url . '/ready') !== false) {
                return;
            }
            usleep(50_000);
        }
        self::fail('The test server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$server);
        proc_close(self::$server);
        unlink(self::$log);
    }

    public function testCustomerUpdateSendsOnlyGivenFields(): void
    {
        $customer = $this->client()->customers->update(7, [
            'email' => 'ada@example.com',
            'phone' => '+2348012345678',
        ]);

        self::assertSame(7, $customer->id);
        self::assertSame([
            'method' => 'PUT',
            'path' => '/v1/customers/7',
            'idempotency_key' => null,
            'body' => ['email' => 'ada@example.com', 'phone' => '+2348012345678'],
        ], $this->lastRequest());
    }

    public function testPaymentLinkUpdateSendsOnlyGivenFields(): void
    {
        $link = $this->client()->paymentLinks->update(9, ['title' => 'Hoodie', 'product_id' => 0]);

        self::assertSame(9, $link->id);
        self::assertSame([
            'method' => 'PUT',
            'path' => '/v1/payment-links/9',
            'idempotency_key' => null,
            'body' => ['title' => 'Hoodie', 'product_id' => 0],
        ], $this->lastRequest());
    }

    private function client(): Client
    {
        return new Client('sk_test_x', ['base_url' => self::$url, 'max_retries' => 0]);
    }

    /** @return array<string, mixed> */
    private function lastRequest(): array
    {
        return json_decode((string) file_get_contents(self::$log), true);
    }
}
