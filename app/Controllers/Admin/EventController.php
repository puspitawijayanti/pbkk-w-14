<?php

namespace App\Controllers\Admin;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\UserModel;
use Config\Database;

class EventController extends AdminController
{
    private const RULES = [
        'event_name'  => 'required|min_length[3]|max_length[200]',
        'category_id' => 'required|is_not_unique[event_categories.id]',
        'event_date'  => 'required|valid_date[Y-m-d]',
        'start_time'  => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
        'end_time'    => 'permit_empty|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
        'venue'       => 'required|max_length[200]',
        'address'     => 'permit_empty|max_length[255]',
        'description' => 'permit_empty|max_length[5000]',
        'poster'      => 'permit_empty|is_image[poster]|mime_in[poster,image/jpg,image/jpeg,image/png,image/webp]|max_size[poster,2048]',
    ];

    public function index()
    {
        $m = new EventModel();
        $m->listing()->select('users.name AS organizer_name')->join('users', 'users.id = events.organizer_id');
        $this->scopeOrganizer($m);
        if ($q = trim((string) $this->request->getGet('q'))) {
            $m->like('events.event_name', $q);
        }
        if ($s = $this->request->getGet('status')) {
            $m->where('events.status', $s);
        }
        return view('admin/events/index', [
            'events' => $m->orderBy('events.event_date', 'DESC')->paginate(10),
            'pager'  => $m->pager,
        ]);
    }

    public function new()
    {
        return view('admin/events/form', ['event' => null, 'categories' => (new EventCategoryModel())->findAll()]);
    }

    public function create()
    {
        if (! $this->validate(self::RULES)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $m    = new EventModel();
        $data = $this->payload();
        $data['slug']         = $m->makeSlug($data['event_name']);
        $data['organizer_id'] = $this->uid();
        $data['status']       = $this->initialStatus();
        $data['poster']       = $this->uploadPoster();
        $m->insert($data);
        log_activity('event.create', $data['event_name']);
        return redirect()->to('/admin/events/' . $m->getInsertID() . '/tickets')->with('success', 'Acara dibuat. Tambahkan kategori tiket.');
    }

    public function edit(int $id)
    {
        return view('admin/events/form', [
            'event'      => $this->eventOrFail($id),
            'categories' => (new EventCategoryModel())->findAll(),
            'officers'   => (new UserModel())->withRole()->where('roles.role_name', 'officer')->where('users.status', 'active')->findAll(),
            'assigned'   => array_column((new EventOfficerModel())->where('event_id', $id)->findAll(), 'officer_id'),
        ]);
    }

    public function update(int $id)
    {
        $event = $this->eventOrFail($id);
        if (! $this->validate(self::RULES)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $m    = new EventModel();
        $data = $this->payload();
        if ($data['event_name'] !== $event['event_name']) {
            $data['slug'] = $m->makeSlug($data['event_name'], $id);
        }
        if ($new = $this->uploadPoster()) {
            $this->removePoster($event['poster']);
            $data['poster'] = $new;
        }
        $m->update($id, $data);
        log_activity('event.update', $data['event_name']);
        return redirect()->to('/admin/events')->with('success', 'Acara diperbarui.');
    }

    public function status(int $id)
    {
        $event  = $this->eventOrFail($id);
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['draft', 'pending', 'published', 'archived'], true)) {
            return redirect()->back()->with('error', 'Status tidak valid.');
        }
        // Organizer tidak boleh mempublikasikan langsung bila persetujuan admin aktif.
        if ($status === 'published' && has_role('organizer') && setting('require_approval')) {
            $status = 'pending';
        }
        if ($status === 'pending' && ! setting('require_approval') && has_role('organizer')) {
            $status = 'published';
        }
        (new EventModel())->update($id, ['status' => $status]);
        log_activity('event.status', "{$event['event_name']} -> {$status}");
        return redirect()->back()->with('success', 'Status acara: ' . $status . '.');
    }

    public function delete(int $id)
    {
        $event = $this->eventOrFail($id);
        $db    = Database::connect();
        // Ada riwayat transaksi -> arsipkan saja, jangan hapus.
        if ($db->table('bookings')->where('event_id', $id)->countAllResults() > 0) {
            (new EventModel())->update($id, ['status' => 'archived']);
            return redirect()->back()->with('success', 'Acara memiliki transaksi, sehingga diarsipkan (tidak dihapus).');
        }
        (new EventModel())->delete($id);
        log_activity('event.delete', $event['event_name']);
        return redirect()->to('/admin/events')->with('success', 'Acara dihapus.');
    }

    public function officers(int $id)
    {
        $this->eventOrFail($id);
        $ids = array_unique(array_map('intval', (array) $this->request->getPost('officers')));
        $db  = Database::connect();
        $valid = $ids ? array_column($db->table('users u')->select('u.id')->join('roles r', 'r.id = u.role_id')
            ->where('r.role_name', 'officer')->whereIn('u.id', $ids)->get()->getResultArray(), 'id') : [];

        $db->transStart();
        $db->table('event_officers')->where('event_id', $id)->delete();
        foreach ($valid as $oid) {
            $db->table('event_officers')->insert(['event_id' => $id, 'officer_id' => $oid, 'assigned_at' => date('Y-m-d H:i:s')]);
        }
        $db->transComplete();
        log_activity('event.officers', 'Petugas acara #' . $id . ' diperbarui');
        return redirect()->back()->with('success', 'Petugas acara diperbarui.');
    }

    // ----------------------------------------------------------------
    private function payload(): array
    {
        $end = $this->request->getPost('end_time');
        return [
            'category_id' => (int) $this->request->getPost('category_id'),
            'event_name'  => trim($this->request->getPost('event_name')),
            'description' => $this->request->getPost('description'),
            'event_date'  => $this->request->getPost('event_date'),
            'start_time'  => $this->request->getPost('start_time'),
            'end_time'    => $end ?: null,
            'venue'       => trim($this->request->getPost('venue')),
            'address'     => $this->request->getPost('address'),
        ];
    }

    private function initialStatus(): string
    {
        $s = $this->request->getPost('status');
        if ($s === 'published') {
            return (has_role('organizer') && setting('require_approval')) ? 'pending' : 'published';
        }
        return 'draft';
    }

    /** Simpan poster dengan nama acak; MIME sudah divalidasi lewat is_image/mime_in. */
    private function uploadPoster(): ?string
    {
        $file = $this->request->getFile('poster');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $dir = FCPATH . 'uploads/posters';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ext  = ['image/jpeg' => 'jpg', 'image/jpg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()] ?? 'jpg';
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        $file->move($dir, $name);
        return $name;
    }

    private function removePoster(?string $name): void
    {
        if ($name && is_file($p = FCPATH . 'uploads/posters/' . basename($name))) {
            @unlink($p);
        }
    }
}
