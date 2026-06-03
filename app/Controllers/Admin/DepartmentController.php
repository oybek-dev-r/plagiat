<?php

namespace App\Controllers\Admin;

use App\Models\Department;
use App\Models\Faculty;

class DepartmentController extends CrudController
{
    protected function boot(): void
    {
        $this->model = new Department();
        $this->module = 'departments';
        $this->viewName = 'departments';
        $this->entityLabel = 'Kafedra';
        $this->rules = ['name' => 'required|min:3|max:200', 'faculty_id' => 'required|int'];
        $this->labels = ['name' => 'Nomi', 'faculty_id' => 'Fakultet'];
    }

    protected function indexData(): array
    {
        return ['faculties' => (new Faculty())->all('name', 'ASC')];
    }

    protected function listRows(): array
    {
        return (new Department())->allWithFaculty();
    }

    protected function payload(): array
    {
        return [
            'faculty_id' => (int) $this->request->input('faculty_id'),
            'name'       => $this->request->input('name'),
            'code'       => $this->request->input('code') ?: null,
        ];
    }
}
