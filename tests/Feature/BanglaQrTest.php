<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings;
use App\Livewire\Member\Wallet;
use App\Support\EmvQr;
use Livewire\Livewire;
use Tests\TestCase;

class BanglaQrTest extends TestCase
{
    private const SAMPLE = '00020101021226470014bd.org.bb.npsb01020202042002031101763308308520460165303050540532.005802BD5916MD SALMAN HOSSEN6010Chittagong62350125CDBQR0Vb3RQT5uZJ3OXmwK0KF0602FT80660014bd.org.bb.npsb0144UhXv8j5FK+C/wGA0BQ2dxiTwqu2wvTl/s1jKky36kdzP81660014bd.org.bb.npsb0144yUOfDwVBBjqxLJKnv9CZNgxmIKqRq/VM0qPB49roBg==63045013';

    public function test_admin_saves_qr_and_member_gets_it_with_the_amount(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);
        Livewire::test(Settings::class)->call('saveBanglaQr', 'not a qr');
        $this->assertNull(setting('payment.bangla_qr'));
        Livewire::test(Settings::class)->call('saveBanglaQr', self::SAMPLE)->assertSee('MD SALMAN HOSSEN');
        $this->assertSame(self::SAMPLE, setting('payment.bangla_qr'));

        $this->actingAs($this->makeUser());
        $expected = EmvQr::parse(self::SAMPLE)->withAmount(250);
        Livewire::test(Wallet::class)
            ->assertSee(__('wallet.method_bangla_qr'))
            ->assertDontSee(__('wallet.method_bank'))
            ->set('method', 'bangla_qr')
            ->set('amount', '250')
            ->assertViewHas('qrPayload', $expected);
    }

    public function test_bangla_qr_hidden_until_configured(): void
    {
        $this->actingAs($this->makeUser());
        Livewire::test(Wallet::class)->assertDontSee(__('wallet.method_bangla_qr'));
    }
}
