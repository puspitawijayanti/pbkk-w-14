<?php

namespace App\Controllers\Admin;

use App\Models\TicketCategoryModel;

class TicketController extends AdminController
{
    public function index(int $eventId)
    {
        $event = $this->eventOrFail($eventId);
        return view('admin/tickets', [
            'event'   => $event,
            'tickets' => (new TicketCategoryModel())->where('event_id', $eventId)->orderBy('price')->findAll(),
            'edit'    => ($e = (int) $this->request->getGet('edit')) ? (new TicketCategoryModel())->where('event_id', $eventId)->find($e) : null,
        ]);
    }

    public function save(int $eventId)
    {
        $this->eventOrFail($eventId);
        if (! $this->validate([
            'ticket_name'   => 'required|max_length[100]',
            'price'         => 'required|numeric|greater_than_equal_to[0]',
            'quota'         => 'required|is_natural_no_zero',
            'max_per_order' => 'required|is_natural_no_zero|less_than_equal_to[50]',
            'sale_start'    => 'permit_empty|valid_date[Y-m-d\TH:i]',
            'sale_end'      => 'permit_empty|valid_date[Y-m-d\TH:i]',
            'status'        => 'required|in_list[active,inactive]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $start = $this->request->getPost('sale_start') ?: null;
        $end   = $this->request->getPost('sale_end') ?: null;
        if ($start && $end && $end <= $start) {
            return redirect()->back()->withInput()->with('error', 'Akhir penjualan harus setelah awal penjualan.');
        }

        $m    = new TicketCategoryModel();
        $id   = (int) $this->request->getPost('id');
        $data = [
            'event_id'      => $eventId,
            'ticket_name'   => trim($this->request->getPost('ticket_name')),
            'price'         => (float) $this->request->getPost('price'),
            'quota'         => (int) $this->request->getPost('quota'),
            'max_per_order' => (int) $this->request->getPost('max_per_order'),
            'sale_start'    => $start ? str_replace('T', ' ', $start) . ':00' : null,
            'sale_end'      => $end ? str_replace('T', ' ', $end) . ':00' : null,
            'status'        => $this->request->getPost('status'),
        ];

        if ($id) {
            $cur = $m->where('event_id', $eventId)->find($id);
            if (! $cur) {
                return redirect()->back()->with('error', 'Kategori tiket tidak ditemukan.');
            }
            if ($data['quota'] < (int) $cur['sold_qty'] + (int) $cur['reserved_qty']) {
                return redirect()->back()->withInput()->with('error', 'Kuota tidak boleh kurang dari tiket terjual + direservasi (' . ($cur['sold_qty'] + $cur['reserved_qty']) . ').');
            }
            $m->update($id, $data);
        } else {
            $m->insert($data);
        }
        log_activity('ticket.save', $data['ticket_name'] . ' (event #' . $eventId . ')');
        return redirect()->to('/admin/events/' . $eventId . '/tickets')->with('success', 'Kategori tiket disimpan.');
    }

    public function delete(int $eventId, int $id)
    {
        $this->eventOrFail($eventId);
        $m  = new TicketCategoryModel();
        $tc = $m->where('event_id', $eventId)->find($id);
        if (! $tc) {
            return redirect()->back()->with('error', 'Kategori tiket tidak ditemukan.');
        }
        if ((int) $tc['sold_qty'] + (int) $tc['reserved_qty'] > 0) {
            $m->update($id, ['status' => 'inactive']);
            return redirect()->back()->with('success', 'Tiket sudah terjual/direservasi, sehingga dinonaktifkan (tidak dihapus).');
        }
        $m->delete($id);
        log_activity('ticket.delete', $tc['ticket_name']);
        return redirect()->back()->with('success', 'Kategori tiket dihapus.');
    }
}
