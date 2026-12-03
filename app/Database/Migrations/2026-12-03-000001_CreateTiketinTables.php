<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTiketinTables extends Migration
{
    private function id(): array
    {
        return ['id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true]];
    }

    private function fk(string $name, bool $null = false): array
    {
        return [$name => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $null]];
    }

    private function ts(bool $soft = false): array
    {
        $f = [
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];
        if ($soft) {
            $f['deleted_at'] = ['type' => 'DATETIME', 'null' => true];
        }
        return $f;
    }

    public function up()
    {
        // 1. roles
        $this->forge->addField($this->id() + [
            'role_name'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('role_name');
        $this->forge->createTable('roles');

        // 2. users
        $this->forge->addField($this->id() + $this->fk('role_id') + [
            'name'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'password'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'phone'         => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
            'reset_token'   => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'reset_expires' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->ts(true));
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('role_id');
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('users');

        // 3. event_categories
        $this->forge->addField($this->id() + [
            'category_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ] + $this->ts(true));
        $this->forge->addKey('id', true);
        $this->forge->createTable('event_categories');

        // 4. events
        $this->forge->addField($this->id() + $this->fk('organizer_id') + $this->fk('category_id') + [
            'event_name'  => ['type' => 'VARCHAR', 'constraint' => 200],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 220],
            'description' => ['type' => 'TEXT', 'null' => true],
            'poster'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'event_date'  => ['type' => 'DATE'],
            'start_time'  => ['type' => 'TIME'],
            'end_time'    => ['type' => 'TIME', 'null' => true],
            'venue'       => ['type' => 'VARCHAR', 'constraint' => 200],
            'address'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'      => ['type' => 'ENUM', 'constraint' => ['draft', 'pending', 'published', 'archived'], 'default' => 'draft'],
        ] + $this->ts(true));
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('organizer_id');
        $this->forge->addKey('category_id');
        $this->forge->addKey(['status', 'event_date']);
        $this->forge->addForeignKey('organizer_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('category_id', 'event_categories', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('events');

        // 5. ticket_categories
        $this->forge->addField($this->id() + $this->fk('event_id') + [
            'ticket_name'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'price'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'quota'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'reserved_qty'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'sold_qty'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'max_per_order' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 5],
            'sale_start'    => ['type' => 'DATETIME', 'null' => true],
            'sale_end'      => ['type' => 'DATETIME', 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['active', 'inactive'], 'default' => 'active'],
        ] + $this->ts(true));
        $this->forge->addKey('id', true);
        $this->forge->addKey('event_id');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('ticket_categories');

        // 6. bookings
        $this->forge->addField($this->id() + [
            'booking_code' => ['type' => 'VARCHAR', 'constraint' => 30],
        ] + $this->fk('user_id') + $this->fk('event_id') + [
            'buyer_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'buyer_email'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'buyer_phone'  => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'booking_date' => ['type' => 'DATETIME'],
            'subtotal'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'admin_fee'    => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'discount'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'status'       => ['type' => 'ENUM', 'constraint' => ['Pending', 'Paid', 'Expired', 'Cancelled', 'Refunded'], 'default' => 'Pending'],
            'expired_at'   => ['type' => 'DATETIME', 'null' => true],
        ] + $this->ts());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('booking_code');
        $this->forge->addKey('user_id');
        $this->forge->addKey('event_id');
        $this->forge->addKey(['status', 'expired_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('bookings');

        // 7. booking_items
        $this->forge->addField($this->id() + $this->fk('booking_id') + $this->fk('ticket_category_id') + [
            'quantity'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'unit_price' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'subtotal'   => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'attendees'  => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('booking_id');
        $this->forge->addKey('ticket_category_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('ticket_category_id', 'ticket_categories', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('booking_items');

        // 8. payments
        $this->forge->addField($this->id() + $this->fk('booking_id') + [
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 50],
            'payment_method'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'payment_code'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'amount'            => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'payment_status'    => ['type' => 'ENUM', 'constraint' => ['Pending', 'Paid', 'Failed', 'Expired', 'Refunded'], 'default' => 'Pending'],
            'paid_at'           => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('payment_reference');
        $this->forge->addKey('booking_id');
        $this->forge->addForeignKey('booking_id', 'bookings', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('payments');

        // 9. e_tickets
        $this->forge->addField($this->id() + $this->fk('booking_item_id') + [
            'ticket_code'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'attendee_name'  => ['type' => 'VARCHAR', 'constraint' => 120],
            'attendee_email' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'qr_token'       => ['type' => 'VARCHAR', 'constraint' => 64],
            'status'         => ['type' => 'ENUM', 'constraint' => ['Valid', 'Used', 'Cancelled'], 'default' => 'Valid'],
            'issued_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ticket_code');
        $this->forge->addUniqueKey('qr_token');
        $this->forge->addKey('booking_item_id');
        $this->forge->addForeignKey('booking_item_id', 'booking_items', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('e_tickets');

        // 10. check_ins
        $this->forge->addField($this->id() + $this->fk('e_ticket_id') + $this->fk('officer_id') + [
            'checkin_time' => ['type' => 'DATETIME'],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 30],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('e_ticket_id');
        $this->forge->addKey('officer_id');
        $this->forge->addForeignKey('e_ticket_id', 'e_tickets', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('check_ins');

        // 11. payment_logs
        $this->forge->addField($this->id() + $this->fk('payment_id', true) + [
            'gateway_event_id' => ['type' => 'VARCHAR', 'constraint' => 80],
            'payload'          => ['type' => 'TEXT', 'null' => true],
            'signature_valid'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'processed_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('gateway_event_id');
        $this->forge->addKey('payment_id');
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('payment_logs');

        // 12. activity_logs
        $this->forge->addField($this->id() + $this->fk('user_id', true) + [
            'activity'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'TEXT', 'null' => true],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'RESTRICT');
        $this->forge->createTable('activity_logs');

        // 13. event_officers
        $this->forge->addField($this->id() + $this->fk('event_id') + $this->fk('officer_id') + [
            'assigned_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['event_id', 'officer_id']);
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('event_officers');
    }

    public function down()
    {
        foreach (['event_officers', 'activity_logs', 'payment_logs', 'check_ins', 'e_tickets', 'payments',
            'booking_items', 'bookings', 'ticket_categories', 'events', 'event_categories', 'users', 'roles'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
