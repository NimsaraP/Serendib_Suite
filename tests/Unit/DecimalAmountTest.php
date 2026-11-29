<?php

namespace Tests\Unit;

use App\Support\DecimalAmount;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DecimalAmountTest extends TestCase
{
    public function test_amounts_keep_exact_cent_precision_at_schema_limits(): void
    {
        $this->assertSame('0.30', DecimalAmount::format(DecimalAmount::cents('0.10') + DecimalAmount::cents('0.20')));
        $this->assertSame('0.00', DecimalAmount::format(DecimalAmount::cents('0')));
        $this->assertSame('99999999.99', DecimalAmount::format(DecimalAmount::cents('99999999.99')));
        $this->assertSame('1.01', DecimalAmount::format(DecimalAmount::cents('000001.01')));
    }

    public static function invalidAmounts(): array
    {
        return [['-1.00'], ['100000000.00'], ['0.001'], ['1e2'], ['invalid']];
    }

    #[DataProvider('invalidAmounts')]
    public function test_invalid_amounts_are_rejected(string $amount): void
    {
        $this->expectException(InvalidArgumentException::class);
        DecimalAmount::cents($amount);
    }
}
