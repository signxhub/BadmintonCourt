<?php

namespace Tests\Unit;

use App\Support\EmvQr;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EmvQrTest extends TestCase
{
    // A real bKash Bangla QR (send-money) payload.
    private const SAMPLE = '00020101021226470014bd.org.bb.npsb01020202042002031101763308308520460165303050540532.005802BD5916MD SALMAN HOSSEN6010Chittagong62350125CDBQR0Vb3RQT5uZJ3OXmwK0KF0602FT80660014bd.org.bb.npsb0144UhXv8j5FK+C/wGA0BQ2dxiTwqu2wvTl/s1jKky36kdzP81660014bd.org.bb.npsb0144yUOfDwVBBjqxLJKnv9CZNgxmIKqRq/VM0qPB49roBg==63045013';

    public function test_reads_merchant_details(): void
    {
        $qr = EmvQr::parse(self::SAMPLE);
        $this->assertSame('MD SALMAN HOSSEN', $qr->merchantName());
        $this->assertSame('01763308308', $qr->account());
        $this->assertSame('Chittagong', $qr->city());
        $this->assertSame('32.00', $qr->amount());
    }

    public function test_rebuilds_with_amount_and_valid_crc(): void
    {
        $qr = EmvQr::parse(self::SAMPLE);
        // Same amount reproduces the original byte for byte (CRC included).
        $this->assertSame(self::SAMPLE, $qr->withAmount('32'));

        $new = $qr->withAmount(500);
        $this->assertTrue(EmvQr::isValid($new));
        $this->assertSame('500.00', EmvQr::parse($new)->amount());
        $this->assertStringContainsString('5406500.00', $new);
    }

    public function test_static_qr_becomes_dynamic(): void
    {
        $body = '000201010211'.'26260014bd.org.bb.npsb03040171'.'5303050'.'5802BD'.'5903ABC'.'6005Dhaka'.'6304';
        $static = $body.EmvQr::crc16($body);
        $dynamic = EmvQr::parse($static)->withAmount('150.5');
        $this->assertStringStartsWith('000201010212', $dynamic);
        $this->assertSame('150.50', EmvQr::parse($dynamic)->amount());
    }

    public function test_rejects_tampered_or_foreign_payloads(): void
    {
        $this->assertFalse(EmvQr::isValid(substr(self::SAMPLE, 0, -1).'0'));
        $this->assertFalse(EmvQr::isValid('https://example.com'));
        $this->expectException(InvalidArgumentException::class);
        EmvQr::parse('hello');
    }
}
