<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\PendingCommand;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Views under test pull assets through @vite; tests don't build them.
        $this->withoutVite();
    }

    /**
     * A test may act as several users over one session. A real sign-in starts a
     * new session, so the previous user's password hash must not carry over.
     *
     * @param  string|null  $guard
     */
    public function be(UserContract $user, $guard = null): static
    {
        session()->forget('password_hash_web');

        return parent::be($user, $guard);
    }

    /**
     * artisan() is typed to also return an int, which only happens when console
     * output mocking is off.
     *
     * @param  array<string, mixed>  $parametros
     */
    protected function comando(string $nombre, array $parametros = []): PendingCommand
    {
        $comando = $this->artisan($nombre, $parametros);
        assert($comando instanceof PendingCommand, 'console output mocking must be on');

        return $comando;
    }
}
