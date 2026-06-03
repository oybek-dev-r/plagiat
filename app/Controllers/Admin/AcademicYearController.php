<?php

namespace App\Controllers\Admin;

use App\Models\AcademicYear;

class AcademicYearController extends CrudController
{
    protected function boot(): void
    {
        $this->model = new AcademicYear();
        $this->module = 'academic_years';
        $this->viewName = 'academic_years';
        $this->entityLabel = "O'quv yili";
        $this->rules = ['name' => 'required|min:4|max:20'];
        $this->labels = ['name' => 'Nomi'];
    }

    protected function payload(): array
    {
        return [
            'name'       => $this->request->input('name'),
            'start_date' => $this->request->input('start_date') ?: null,
            'end_date'   => $this->request->input('end_date') ?: null,
            'is_active'  => $this->request->input('is_active') ? 1 : 0,
        ];
    }

    protected function afterStore(int $id): void
    {
        if ($this->request->input('is_active')) {
            (new AcademicYear())->setActive($id);
        }
    }

    protected function afterUpdate(int $id): void
    {
        if ($this->request->input('is_active')) {
            (new AcademicYear())->setActive($id);
        }
    }
}
