<?php

namespace Tests\Unit;

use App\Rules\SecurePin;
use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SecurePinTest extends TestCase
{
    public static function weakPins(): array
    {
        return [['0000'], ['1111'], ['1234'], ['4321'], ['123456'], ['654321'], ['1212'], ['121212'], ['123123'], ['000000']];
    }

    #[DataProvider('weakPins')]
    public function test_rejects_weak_pins(string $pin): void
    {
        $this->assertTrue(SecurePin::isWeak($pin));
    }

    public function test_accepts_reasonable_pins(): void
    {
        foreach (['5831', '7392', '482915', '739152'] as $pin) {
            $this->assertFalse(SecurePin::isWeak($pin), $pin);
        }
    }

    public function test_rejects_tail_of_phone_number(): void
    {
        $this->assertTrue(SecurePin::isWeak('5678', '01712345678'));
    }

    public function test_phone_normalisation(): void
    {
        $this->assertSame('01712345678', Phone::normalize('+880 1712-345678'));
        $this->assertSame('01712345678', Phone::normalize('০১৭১২৩৪৫৬৭৮'));
        $this->assertTrue(Phone::isValid('01712345678'));
        $this->assertFalse(Phone::isValid('01212345678'));
    }
}
