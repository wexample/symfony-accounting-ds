<?php

declare(strict_types=1);

namespace Wexample\SymfonyAccountingDs\Tests\Unit\Helper;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyAccountingDs\Helper\TypedAmountHelper;

/**
 * What is typed in a field of the books is read as the books count it, in
 * whole units — never through a float.
 */
class TypedAmountHelperTest extends TestCase
{
    #[DataProvider('amounts')]
    public function testAnAmountIsReadInTheMinorUnitsOfItsCurrency(string $typed, string $currency, ?int $expected): void
    {
        $this->assertSame($expected, TypedAmountHelper::minor($typed, $currency));
    }

    public static function amounts(): iterable
    {
        yield 'a comma for the decimals' => ['1234,50', 'EUR', 123450];
        yield 'a point for the thousands' => ['1.234,50', 'EUR', 123450];
        yield 'a space for the thousands' => ['1 234,50', 'EUR', 123450];
        yield 'a point for the decimals' => ['1234.50', 'EUR', 123450];
        yield 'a cent a float would lose' => ['0,29', 'EUR', 29];
        yield 'nothing typed' => ['  ', 'EUR', null];
    }

    #[DataProvider('percentages')]
    public function testAPercentageIsReadInBasisPoints(string|int|float|null $typed, ?int $expected): void
    {
        $this->assertSame($expected, TypedAmountHelper::basisPoints($typed));
    }

    public static function percentages(): iterable
    {
        yield 'a comma' => ['12,5', 1250];
        yield 'a point and the sign' => ['12.5 %', 1250];
        yield 'a whole number' => [20, 2000];
        yield 'nothing typed' => ['', null];
        yield 'nothing at all' => [null, null];
    }
}
