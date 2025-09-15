<?php

declare(strict_types=1);

namespace WpUsersTable\Tests\Unit\Frontend;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use WpUsersTable\Frontend\AjaxHandler;
use WpUsersTable\Api\ApiClient;
use WpUsersTable\Exception\ApiException;

final class AjaxHandlerTest extends TestCase
{
    private AjaxHandler $handler;
    private $apiClientMock;

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        $this->apiClientMock = $this->createMock(ApiClient::class);
        $this->handler = new AjaxHandler($this->apiClientMock);

        // Stub WordPress core functions
        Functions\when('wp_verify_nonce')->justReturn(true);
        Functions\when('wp_send_json_error')
        ->alias(static function (array|string $response, ?int $code = null): void {
            throw new \RuntimeException(json_encode(['error' => $response, 'code' => $code]));
        });
        Functions\when('wp_send_json_success')
        ->alias(static function (array|string $response) {
            throw new \RuntimeException(json_encode(['success' => true, 'response' => $response]));
        });

        // Escape functions
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('__')->returnArg();
        Functions\when('esc_html_e')->alias(fn($text) => null);
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testInvalidNonceReturnsError(): void
    {
        $_POST['nonce'] = 'invalid';
        Functions\when('wp_verify_nonce')->justReturn(false);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Security check failed/');

        $this->handler->userDetails();
    }

    public function testInvalidUserIdReturnsError(): void
    {
        $_POST['nonce'] = 'valid';
        $_POST['user_id'] = 0;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Invalid user ID/');

        $this->handler->userDetails();
    }

    public function testApiExceptionReturnsError(): void
    {
        $_POST['nonce'] = 'valid';
        $_POST['user_id'] = 42;

        $this->apiClientMock
            ->method('userById')
            ->willThrowException(new ApiException('API failed', 500));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/API failed/');

        $this->handler->userDetails();
    }

    public function testSuccessfulResponse(): void
    {
        $_POST['nonce'] = 'valid';
        $_POST['user_id'] = 123;

        $userData = [
            'name' => 'Muneeb Afzal',
            'username' => 'mughalmuneeb786',
            'email' => 'muneeb@gmail.com',
            'phone' => '123-456',
            'website' => 'https://muneeb.pro',
            'company' => ['name' => 'Muneeb Pro Inc.'],
            'address' => [
                'street' => '123 Main St',
                'city' => 'Anytown',
                'zipcode' => '12345',
            ],
        ];

        $this->apiClientMock
            ->method('userById')
            ->willReturn($userData);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/"success":true/');

        $this->handler->userDetails();
    }
}
