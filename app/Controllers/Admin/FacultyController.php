<?php

namespace App\Controllers\Admin;

use App\Models\Faculty;

class FacultyController extends CrudController
{
    protected function boot(): void
    {
        $this->model = new Faculty();
        $this->module = 'faculties';
        $this->viewName = 'faculties';
        $this->entityLabel = 'Fakultet';
        $this->rules = ['name' => 'required|min:3|max:200'];
        $this->labels = ['name' => 'Nomi'];
    }

    protected function payload(): array
    {
        return [
            'name' => $this->request->input('name'),
            'code' => $this->request->input('code') ?: null,
        ];
    }
}
