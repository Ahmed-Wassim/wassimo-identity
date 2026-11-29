<?php

namespace Tests\Unit\Jwt;

use App\Support\Jwt\JwtConfigurationException;
use App\Support\Jwt\JwtKeyProvider;
use PHPUnit\Framework\TestCase;

class JwtKeyProviderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/wassimo-jwt-'.bin2hex(random_bytes(6));
        mkdir($this->directory, 0700, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);

        parent::tearDown();
    }

    public function test_it_loads_a_valid_keypair(): void
    {
        $provider = new JwtKeyProvider([
            'test' => [
                'private' => $this->writeKey('private', random_bytes(64)),
                'public' => $this->writeKey('public', random_bytes(32)),
            ],
        ], 'test');

        $this->assertSame('test', $provider->activeKid());
        $this->assertTrue($provider->knows('test'));
        $this->assertSame(64, strlen($provider->signingKey()->contents()));
        $this->assertSame(32, strlen($provider->verificationKey('test')->contents()));
    }

    public function test_a_truncated_public_key_is_a_configuration_error(): void
    {
        $provider = new JwtKeyProvider([
            'test' => [
                'private' => $this->writeKey('private', random_bytes(64)),
                'public' => $this->writeKey('public', random_bytes(17)),
            ],
        ], 'test');

        $this->expectException(JwtConfigurationException::class);

        $provider->verificationKey('test');
    }

    public function test_a_missing_key_is_a_configuration_error(): void
    {
        $provider = new JwtKeyProvider([
            'test' => [
                'private' => $this->directory.'/missing.key',
                'public' => $this->directory.'/missing.pub',
            ],
        ], 'test');

        $this->expectException(JwtConfigurationException::class);

        $provider->signingKey();
    }

    public function test_an_unknown_kid_is_not_accepted(): void
    {
        $provider = new JwtKeyProvider([], 'test');

        $this->assertFalse($provider->knows('other'));
    }

    private function writeKey(string $name, string $bytes): string
    {
        $path = $this->directory.'/'.$name.'.key';
        file_put_contents($path, rtrim(base64_encode($bytes), '='));

        return $path;
    }
}
