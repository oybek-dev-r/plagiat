<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Model;
use App\Models\ActivityLog;

/**
 * Reusable CRUD controller for simple resources.
 * Subclasses configure model, rules, labels, view name and list query.
 */
abstract class CrudController extends Controller
{
    protected Model $model;
    protected array $rules = [];
    protected array $labels = [];
    protected string $module = 'general';
    protected string $viewName;
    protected string $entityLabel = 'Yozuv';

    /** Initialise $this->model and config. */
    abstract protected function boot(): void;

    public function __construct()
    {
        parent::__construct();
        $this->boot();
    }

    /** Extra data passed to the index view (e.g. select options). */
    protected function indexData(): array
    {
        return [];
    }

    /** Rows for the DataTable. Override for joined data. */
    protected function listRows(): array
    {
        return $this->model->all();
    }

    /** Map request input to storable fields. */
    abstract protected function payload(): array;

    public function index(): void
    {
        $this->view("admin.{$this->viewName}", array_merge([
            'title' => $this->entityLabel,
        ], $this->indexData()));
    }

    public function list(): void
    {
        $this->json(['data' => $this->listRows()]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        $v = $this->validate($this->rules, $this->labels);
        if ($v->fails()) {
            $this->json(['success' => false, 'message' => $v->firstError()], 422);
        }
        $id = $this->model->create($this->payload());
        $this->afterStore($id);
        ActivityLog::record('create', $this->module, "#{$id}");
        $this->json(['success' => true, 'message' => "{$this->entityLabel} qo'shildi."]);
    }

    public function edit(int $id): void
    {
        $row = $this->model->find($id);
        if (!$row) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $this->json(['success' => true, 'data' => $this->editData($row)]);
    }

    public function update(int $id): void
    {
        $this->verifyCsrf();
        if (!$this->model->find($id)) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $v = $this->validate($this->rules, $this->labels);
        if ($v->fails()) {
            $this->json(['success' => false, 'message' => $v->firstError()], 422);
        }
        $this->model->update($id, $this->payload());
        $this->afterUpdate($id);
        ActivityLog::record('update', $this->module, "#{$id}");
        $this->json(['success' => true, 'message' => 'Saqlandi.']);
    }

    public function destroy(int $id): void
    {
        $this->verifyCsrf();
        if (!$this->model->find($id)) {
            $this->json(['success' => false, 'message' => 'Topilmadi'], 404);
        }
        $this->model->delete($id);
        ActivityLog::record('delete', $this->module, "#{$id}");
        $this->json(['success' => true, 'message' => "O'chirildi."]);
    }

    // ---- Hooks (override as needed) ----
    protected function editData(array $row): array { return $row; }
    protected function afterStore(int $id): void {}
    protected function afterUpdate(int $id): void {}
}
