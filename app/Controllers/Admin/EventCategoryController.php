<?php

namespace App\Controllers\Admin;

use App\Models\EventCategoryModel;
use App\Models\EventModel;

class EventCategoryController extends AdminController
{
    public function index()
    {
        return view('admin/event_categories', [
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'edit'       => ($id = (int) $this->request->getGet('edit')) ? (new EventCategoryModel())->find($id) : null,
        ]);
    }

    public function save()
    {
        if (! $this->validate(['category_name' => 'required|max_length[100]', 'description' => 'permit_empty|max_length[255]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = [
            'category_name' => trim($this->request->getPost('category_name')),
            'description'   => $this->request->getPost('description'),
        ];
        $m  = new EventCategoryModel();
        $id = (int) $this->request->getPost('id');
        $id ? $m->update($id, $data) : $m->insert($data);
        log_activity('category.save', $data['category_name']);
        return redirect()->to('/admin/event-categories')->with('success', 'Kategori disimpan.');
    }

    public function delete(int $id)
    {
        if ((new EventModel())->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kategori masih dipakai oleh acara.');
        }
        (new EventCategoryModel())->delete($id);
        log_activity('category.delete', '#' . $id);
        return redirect()->back()->with('success', 'Kategori dihapus.');
    }
}
