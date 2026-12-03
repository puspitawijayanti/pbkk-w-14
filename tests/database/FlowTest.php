<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Services\BookingService;
use App\Services\CheckinService;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Menjalankan alur inti pada database `tiketin_test`.
 *
 * @internal
 */
final class FlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;
    protected $seedOnce    = false;
    protected $DBGroup     = 'tests';

    protected function setUp(): void
    {
        parent::setUp();
        helper('tiketin');
    }

    private function book(int $qty, int $ticketId = 2)
    {
        $uid = (int) $this->db->table('users')->where('email', 'customer@tiketin.test')->get()->getRow()->id;
        return (new BookingService())->create($uid, 1, [$ticketId => $qty], ['name' => 'Budi', 'email' => 'b@x.test']);
    }

    private function pay(array $booking, string $status = 'paid', ?string $sig = null): array
    {
        $svc = new PaymentService();
        $p   = $svc->create($booking, 'va')['payment'];
        return [$p, $svc->simulate($p, $status)];
    }

    public function testBookingReservesStockAndPreventsOverselling(): void
    {
        $this->db->table('ticket_categories')->where('id', 2)->update(['quota' => 3, 'max_per_order' => 5]);

        $a = $this->book(2);
        $this->assertTrue($a['ok']);
        $this->assertSame(2, (int) $this->db->table('ticket_categories')->where('id', 2)->get()->getRow()->reserved_qty);
        $this->assertEquals(2 * 250000 + 5000, $a['booking']['total_amount']);

        $b = $this->book(2); // hanya tersisa 1
        $this->assertFalse($b['ok']);
    }

    public function testExpiredBookingReleasesStock(): void
    {
        $a = $this->book(2);
        $this->db->table('bookings')->where('id', $a['booking']['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
        $this->assertSame(1, (new BookingService())->expirePending());
        $this->assertSame(0, (int) $this->db->table('ticket_categories')->where('id', 2)->get()->getRow()->reserved_qty);
    }

    public function testPaidCallbackIssuesTicketsOnceAndIsIdempotent(): void
    {
        $a = $this->book(2);
        [$payment, $res] = $this->pay($a['booking']);
        $this->assertTrue($res['ok']);
        $this->assertSame(2, $this->db->table('e_tickets')->countAllResults());

        $tc = $this->db->table('ticket_categories')->where('id', 2)->get()->getRow();
        $this->assertSame(0, (int) $tc->reserved_qty);
        $this->assertSame(2, (int) $tc->sold_qty);

        // Callback berulang dengan event id sama tidak menerbitkan tiket ganda.
        $raw = json_encode(['gateway_event_id' => 'EVT-1', 'payment_reference' => $payment['payment_reference'], 'status' => 'paid', 'amount' => (float) $payment['amount']]);
        (new PaymentService())->handleCallback($raw, PaymentService::sign($raw));
        (new PaymentService())->handleCallback($raw, PaymentService::sign($raw));
        $this->assertSame(2, $this->db->table('e_tickets')->countAllResults());
    }

    public function testCallbackRejectsBadSignatureAndWrongAmount(): void
    {
        $a  = $this->book(1);
        $p  = (new PaymentService())->create($a['booking'], 'qris')['payment'];
        $raw = json_encode(['gateway_event_id' => 'EVT-X', 'payment_reference' => $p['payment_reference'], 'status' => 'paid', 'amount' => (float) $p['amount']]);

        $this->assertSame(401, (new PaymentService())->handleCallback($raw, 'salah')['code']);

        $raw2 = json_encode(['gateway_event_id' => 'EVT-Y', 'payment_reference' => $p['payment_reference'], 'status' => 'paid', 'amount' => 1.0]);
        $this->assertSame(422, (new PaymentService())->handleCallback($raw2, PaymentService::sign($raw2))['code']);
        $this->assertSame('Pending', $this->db->table('payments')->where('id', $p['id'])->get()->getRow()->payment_status);
    }

    public function testCheckinOnlyOnce(): void
    {
        $a = $this->book(1);
        $this->pay($a['booking']);
        $token = $this->db->table('e_tickets')->get()->getRow()->qr_token;
        $off   = (int) $this->db->table('users')->where('email', 'officer@tiketin.test')->get()->getRow()->id;

        $svc = new CheckinService();
        $this->assertTrue($svc->validate($token, 1, $off, 'officer')['ok']);
        $second = $svc->validate($token, 1, $off, 'officer');
        $this->assertFalse($second['ok']);
        $this->assertSame('used', $second['result']);
        $this->assertFalse($svc->validate('token-palsu', 1, $off, 'officer')['ok']);
    }
}
