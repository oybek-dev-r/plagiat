<?php

namespace App\Controllers\Admin;

use App\Models\Group;
use App\Models\University;
use App\Models\Faculty;
use App\Models\Department;
use App\Models\AcademicYear;

class GroupController extends CrudController
{
    protected function boot(): void
    {
        $this->model = new Group();
        $this->module = 'groups';
        $this->viewName = 'groups';
        $this->entityLabel = 'Guruh';
        $this->rules = [
            'name'             => 'required|min:2|max:100',
            'university_id'    => 'required|int',
            'faculty_id'       => 'required|int',
            'department_id'    => 'required|int',
            'academic_year_id' => 'required|int',
        ];
        $this->labels = [
            'name' => 'Nomi', 'university_id' => 'Universitet', 'faculty_id' => 'Fakultet',
            'department_id' => 'Kafedra', 'academic_year_id' => "O'quv yili",
        ];
    }

    protected function indexData(): array
    {
        return [
            'universities'   => (new University())->all('name', 'ASC'),
            'faculties'      => (new Faculty())->all('name', 'ASC'),
            'departments'    => (new Department())->allWithFaculty(),
            'academic_years' => (new AcademicYear())->all('name', 'DESC'),
        ];
    }

    protected function listRows(): array
    {
        return (new Group())->allWithDetails();
    }

    protected function payload(): array
    {
        return [
            'name'             => $this->request->input('name'),
            'university_id'    => (int) $this->request->input('university_id'),
            'faculty_id'       => (int) $this->request->input('faculty_id'),
            'department_id'    => (int) $this->request->input('department_id'),
            'academic_year_id' => (int) $this->request->input('academic_year_id'),
        ];
    }
}
