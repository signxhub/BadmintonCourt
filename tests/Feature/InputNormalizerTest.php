<?php

namespace Tests\Feature;

use App\Livewire\Site\OrderForm;
use Livewire\Livewire;
use Tests\TestCase;

class InputNormalizerTest extends TestCase
{
    public function test_phone_numbers_are_saved_as_11_english_digits_and_links_have_no_spaces(): void
    {
        Livewire::test(OrderForm::class)
            ->set('phone', '+880 14 0399 0606')->assertSet('phone', '01403990606')
            ->set('phone', '০১৭১২-৩৪৫৬৭৮')->assertSet('phone', '01712345678')
            ->set('sender', '8801812345678')->assertSet('sender', '01812345678')
            ->set('slug', ' Uttara  Club! ')->assertSet('slug', 'uttara-club');
    }

    public function test_numbers_must_have_11_digits(): void
    {
        Livewire::test(OrderForm::class)->set('club_name', 'ক্লাব')->set('contact_name', 'রহিম')
            ->set('phone', '0171234')->call('next')->assertHasErrors('phone')
            ->set('phone', '01712345678')->call('next')->assertHasNoErrors('phone');
    }
}
