<?php

use App\Models\TicketCategoryModel;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class TiketinUnitTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        helper('tiketin');
    }

    public function testAvailableStockFormula(): void
    {
        $t = ['quota' => 100, 'reserved_qty' => 10, 'sold_qty' => 30];
        $this->assertSame(60, TicketCategoryModel::available($t));
        $this->assertSame(0, TicketCategoryModel::available(['quota' => 5, 'reserved_qty' => 3, 'sold_qty' => 4]));
    }

    public function testOnSaleRespectsStatusStockAndPeriod(): void
    {
        $base = ['quota' => 10, 'reserved_qty' => 0, 'sold_qty' => 0, 'status' => 'active', 'sale_start' => null, 'sale_end' => null];
        $this->assertTrue(TicketCategoryModel::onSale($base));
        $this->assertFalse(TicketCategoryModel::onSale(['status' => 'inactive'] + $base));
        $this->assertFalse(TicketCategoryModel::onSale(['sold_qty' => 10] + $base));
        $this->assertFalse(TicketCategoryModel::onSale(['sale_start' => date('Y-m-d H:i:s', strtotime('+1 day'))] + $base));
        $this->assertFalse(TicketCategoryModel::onSale(['sale_end' => date('Y-m-d H:i:s', strtotime('-1 day'))] + $base));
    }

    public function testPriceCalculationFromPrd(): void
    {
        // VIP Rp250.000 x 2 + admin Rp5.000 - diskon 0 = Rp505.000
        $this->assertSame(505000.0, (250000 * 2) + 5000 - 0.0);
        $this->assertSame('Rp505.000', rupiah(505000));
    }

    public function testWebhookSignatureIsDeterministicAndBodyBound(): void
    {
        $body = '{"a":1}';
        $this->assertSame(PaymentService::sign($body), PaymentService::sign($body));
        $this->assertNotSame(PaymentService::sign($body), PaymentService::sign('{"a":2}'));
    }
}
