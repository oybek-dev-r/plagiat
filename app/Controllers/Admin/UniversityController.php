<?php

namespace App\Controllers\Admin;

use App\Models\University;

class UniversityController extends CrudController
{
    protected function boot(): void
    {
        $this->model = new University();
        $this->module = 'universities';
        $this->viewName = 'universities';
        $this->entityLabel = 'Universitet';
        $this->rules = ['name' => 'required|min:3|max:255'];
        $this->labels = ['name' => 'Nomi'];
    }

    protected function listRows(): array
    {
        return (new University())->withCounts();
    }

    protected function payload(): array
    {
        return [
            'name'    => $this->request->input('name'),
            'code'    => $this->request->input('code') ?: null,
            'address' => $this->request->input('address') ?: null,
        ];
    }
}
