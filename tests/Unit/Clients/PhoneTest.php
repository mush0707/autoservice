<?php

namespace Tests\Unit\Clients;

use App\Clients\Phone;
use PHPUnit\Framework\TestCase;

/** B-CLIENT-4: one phone, one stored form, however it is typed; a search by its digits. */
final class PhoneTest extends TestCase
{
    public function test_every_way_of_typing_an_armenian_number_is_one(): void
    {
        foreach (['091 23 45 67', '(091) 23-45-67', '091234567', '+374 91 234567', '+37491234567', '0037491234567', '37491234567', '91234567', '91.23.45.67'] as $typed) {
            $this->assertSame('+37491234567', Phone::normalise($typed), $typed);
        }
    }

    public function test_a_foreign_number_keeps_its_country_and_what_is_no_phone_is_refused(): void
    {
        $this->assertSame('+79161234567', Phone::normalise('+7 916 123-45-67'));
        $this->assertSame('+4915112345678', Phone::normalise('0049 151 12345678'));
        foreach (['', '091', '+374 91 2345', '+374 91 2345678', 'ten', '091-23-45-6x', '12345', '+0123456789', '1234567890'] as $typed) {
            $this->assertNull(Phone::normalise($typed), $typed);
        }
    }

    public function test_shown_formatted_and_searched_by_its_digits(): void
    {
        $this->assertSame('+374 91 23 45 67', Phone::human('+37491234567'));
        $this->assertSame('+79161234567', Phone::human('+79161234567'));
        $this->assertSame('9123', Phone::searchDigits('091 23'));
        $this->assertSame('91234567', Phone::searchDigits('+374 91 234567'));
        $this->assertSame('', Phone::searchDigits('09'));
        $this->assertSame('91', Phone::searchDigits('091'));
        $this->assertSame('', Phone::searchDigits('374'));
        $this->assertSame('', Phone::searchDigits('Արամ'));
        $this->assertSame('', Phone::searchDigits('35OS350'));
    }
}
