<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class EventController extends BaseController
{
    public function index()
    {
        $m = new EventModel();
        $m->listing()->where('events.status', 'published')->where('events.event_date >=', date('Y-m-d'));

        $q   = trim((string) $this->request->getGet('q'));
        $cat = (int) $this->request->getGet('category');
        if ($q !== '') {
            $m->groupStart()->like('events.event_name', $q)->orLike('events.venue', $q)->orLike('events.description', $q)->groupEnd();
        }
        if ($cat) {
            $m->where('events.category_id', $cat);
        }
        $date = (string) $this->request->getGet('date');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $m->where('events.event_date >=', $date);
        }

        match ($this->request->getGet('sort')) {
            'price'  => $m->orderBy('min_price', 'ASC'),
            'newest' => $m->orderBy('events.created_at', 'DESC'),
            default  => $m->orderBy('events.event_date', 'ASC'),
        };

        return view('events/index', [
            'events'     => $m->paginate(9),
            'pager'      => $m->pager,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'filters'    => ['q' => $q, 'category' => $cat, 'date' => $date, 'sort' => $this->request->getGet('sort')],
        ]);
    }

    public function show(string $slug)
    {
        $event = (new EventModel())->listing()->where('events.slug', $slug)->first();

        // Acara non-published hanya terlihat oleh pengelolanya (pratinjau).
        $canPreview = $event && (has_role('admin') || (has_role('organizer') && (int) $event['organizer_id'] === (int) session()->get('user_id')));
        if (! $event || ($event['status'] !== 'published' && ! $canPreview)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        $tickets = (new TicketCategoryModel())->where('event_id', $event['id'])->where('status', 'active')->orderBy('price')->findAll();

        return view('events/show', ['event' => $event, 'tickets' => $tickets]);
    }
}
