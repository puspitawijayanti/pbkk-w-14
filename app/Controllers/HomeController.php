<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;

class HomeController extends BaseController
{
    public function index()
    {
        $events = new EventModel();
        $base   = fn () => $events->listing()->where('events.status', 'published')->where('events.event_date >=', date('Y-m-d'));

        $popular = $base()
            ->select('(SELECT COALESCE(SUM(tc.sold_qty + tc.reserved_qty),0) FROM ticket_categories tc WHERE tc.event_id = events.id) AS demand', false)
            ->orderBy('demand', 'DESC')->orderBy('events.event_date', 'ASC')->findAll(4);

        $latest = $base()->orderBy('events.created_at', 'DESC')->findAll(4);

        return view('home/index', [
            'popular'    => $popular,
            'latest'     => $latest,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
        ]);
    }

    public function howToBuy()
    {
        return view('home/how_to_buy');
    }

    public function help()
    {
        return view('home/help');
    }
}
