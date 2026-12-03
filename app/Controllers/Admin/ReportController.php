<?php

namespace App\Controllers\Admin;

use App\Models\EventModel;
use App\Services\ReportService;

class ReportController extends AdminController
{
    public function index()
    {
        $events = new EventModel();
        $this->scopeOrganizer($events, 'organizer_id');
        return view('admin/reports', ['types' => ReportService::TYPES, 'events' => $events->orderBy('event_name')->findAll()]);
    }

    public function export(string $type, string $format)
    {
        if (! isset(ReportService::TYPES[$type]) || ! in_array($format, ['pdf', 'xlsx', 'view'], true)) {
            return redirect()->to('/admin/reports')->with('error', 'Jenis laporan tidak valid.');
        }
        $from = $this->dateParam('from');
        $to   = $this->dateParam('to');
        $eid  = (int) $this->request->getGet('event') ?: null;
        if ($eid) {
            $this->eventOrFail($eid); // otorisasi kepemilikan
        }

        $svc  = new ReportService();
        $data = $svc->build($type, ['id' => $this->uid(), 'role' => session()->get('role')], $from, $to, $eid);
        $periode = ($from || $to) ? ($from ?: '...') . ' s/d ' . ($to ?: '...') : 'Semua periode';
        $file = 'laporan-' . $type . '-' . date('Ymd');

        if ($format === 'view') {
            return view('admin/report_view', $data + ['periode' => $periode, 'type' => $type]);
        }
        if ($format === 'pdf') {
            return $this->response->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $file . '.pdf"')
                ->setBody($svc->pdf($data, $periode));
        }
        return $this->response->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $file . '.xlsx"')
            ->setBody($svc->xlsx($data));
    }

    private function dateParam(string $k): ?string
    {
        $v = (string) $this->request->getGet($k);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
