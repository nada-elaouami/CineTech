<?php

namespace App\Tests\Service;

use App\Service\LegacyBoxOfficeService;
use PHPUnit\Framework\TestCase;

final class LegacyBoxOfficeServiceTest extends TestCase
{
    private LegacyBoxOfficeService $service;
    protected function setUp(): void { $this->service = new LegacyBoxOfficeService(); }
    public function testBadgeUsesTag(): void { self::assertSame('[PREMIUM]', $this->service->badge('premium')); }
    public function testBadgeDefaultsWhenTagIsNull(): void { self::assertSame('[STANDARD]', $this->service->badge(null)); }
    public function testBadgeDefaultsWhenTagIsEmpty(): void { self::assertSame('[STANDARD]', $this->service->badge('')); }
    public function testBadgeDefaultsWhenTagContainsOnlyWhitespace(): void { self::assertSame('[STANDARD]', $this->service->badge(' ')); }
    public function testAverageIgnoresNullRatings(): void { self::assertSame(4.5, $this->service->averageRating([5, null, 4])); }
    public function testEmptyRatingsAverageToZero(): void { self::assertSame(0.0, $this->service->averageRating([])); }
    public function testRatingsWithOnlyNullValuesAverageToZero(): void { self::assertSame(0.0, $this->service->averageRating([null, null])); }
    public function testYoungNonSubscriberGetsDiscount(): void { self::assertSame(7.5, $this->service->ticketPrice(10, 17, false)); }
    public function testAdultSubscriberGetsDiscount(): void { self::assertSame(8.0, $this->service->ticketPrice(10, 30, true)); }
    public function testDiscountDoesNotApplyAtAge18(): void { self::assertSame(10.0, $this->service->ticketPrice(10, 18, false)); }
    public function testSeniorDiscountDoesNotApplyAtAge64(): void { self::assertSame(10.0, $this->service->ticketPrice(10, 64, false)); }
    public function testSeniorDiscountStartsAt65(): void { self::assertSame(7.5, $this->service->ticketPrice(10, 65, false)); }
    public function testSeniorAndSubscriberDiscountsAreCumulative(): void { self::assertSame(6.0, $this->service->ticketPrice(10, 65, true)); }
    public function testYoungSubscriberDiscountsAreCumulative(): void { self::assertSame(6.0, $this->service->ticketPrice(10, 17, true)); }
}
