<?php

namespace Tests\Unit;

use App\Http\Requests\LoginRequest;
use PHPUnit\Framework\TestCase;

final class LoginRequestTest extends TestCase
{
    public function test_the_throttle_key_ignores_the_case_of_the_email(): void
    {
        $a = LoginRequest::create('/login', 'POST', ['email' => 'Sos@Mail.am'], server: ['REMOTE_ADDR' => '10.0.0.1']);
        $b = LoginRequest::create('/login', 'POST', ['email' => 'sos@mail.am'], server: ['REMOTE_ADDR' => '10.0.0.1']);
        $c = LoginRequest::create('/login', 'POST', ['email' => 'sos@mail.am'], server: ['REMOTE_ADDR' => '10.0.0.2']);

        $this->assertSame($a->throttleKey(), $b->throttleKey());
        $this->assertNotSame($b->throttleKey(), $c->throttleKey());
    }
}
