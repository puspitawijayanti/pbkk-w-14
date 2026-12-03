<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;
use CodeIgniter\Exceptions\PageNotFoundException;

abstract class AdminController extends BaseController
{
    protected function uid(): int
    {
        return (int) session()->get('user_id');
    }

    /** Batasi query ke acara milik organizer (admin melihat semua). $col = kolom organizer_id. */
    protected function scopeOrganizer($builder, string $col = 'events.organizer_id')
    {
        if (has_role('organizer')) {
            $builder->where($col, $this->uid());
        }
        return $builder;
    }

    /** Ambil event dan pastikan user berhak mengelolanya. */
    protected function eventOrFail(int $id): array
    {
        $event = (new EventModel())->find($id);
        if (! $event || (has_role('organizer') && (int) $event['organizer_id'] !== $this->uid())) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }
        return $event;
    }

    /** Daftar id acara yang boleh diakses user saat ini. */
    protected function accessibleEventIds(): array
    {
        $db = \Config\Database::connect();
        $q  = $db->table('events')->select('id')->where('deleted_at', null);
        if (has_role('organizer')) {
            $q->where('organizer_id', $this->uid());
        } elseif (has_role('officer')) {
            $q->whereIn('id', $db->table('event_officers')->select('event_id')->where('officer_id', $this->uid()), false);
        }
        return array_map('intval', array_column($q->get()->getResultArray(), 'id'));
    }
}
