<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Http\Controllers\Controller;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

abstract class BaseInventoryController extends Controller
{
    abstract protected function sheetKey(): string;
    abstract protected function modelClass(): string;
    abstract protected function baseQuery();

    protected function sheet(): array
    {
        return config('DataInventoryAlatUkur.sheets.' . $this->sheetKey());
    }

    protected function columns(): array
    {
        return $this->sheet()['columns'];
    }

    protected function displayHeaders(): array
    {
        return $this->sheet()['display'] ?? array_keys($this->columns());
    }

    protected function indexRoute(): string
    {
        return 'DataInventoryAlatUkur.' . $this->sheet()['route'] . '.index';
    }

    public function index(Request $request)
    {
        $sheet = $this->sheet();

        $paginator = $this->applyFilters($this->baseQuery(), $request)
            ->orderBy('id')
            ->paginate(100)
            ->withQueryString();

        $offset = ($paginator->currentPage() - 1) * $paginator->perPage();
        $rows = [];
        foreach ($paginator->items() as $index => $model) {
            $rows[] = $this->toRow($model, $offset + $index + 1);
        }

        return view('DataInventoryAlatUkur.PageIndex', array_merge([
            'sheet' => $sheet,
            'headers' => $this->displayHeaders(),
            'rows' => $rows,
            'paginator' => $paginator,
            'tahun' => $request->integer('tahun') ?: (int) date('Y'),
            'bulan' => $request->integer('bulan') ?: null,
            'tahunOptions' => range((int) date('Y'), 2023),
        ], $this->extraIndexData($request)));
    }

    protected function applyFilters($query, Request $request)
    {
        $column = $this->sheet()['filter_column'] ?? null;
        if (!$column) {
            return $query;
        }

        if ($this->sheetKey() === 'spp' && in_array($request->input('status_spp'), ['OPEN', 'CLOSED', 'CANCEL', 'RE-SPP'], true)) {
            $query->where('status_spp', $request->input('status_spp'));
        }

        $tahun = $request->integer('tahun') ?: (int) date('Y');
        $bulan = $request->integer('bulan') ?: null;

        if ($column === 'year') {
            if ($tahun) {
                $query->where('year', $tahun);
            }
            return $query;
        }

        $query->whereYear($column, $tahun);
        if ($bulan) {
            $query->whereMonth($column, $bulan);
        }
        return $query;
    }

    protected function extraIndexData(Request $request): array
    {
        return [];
    }

    protected function computedValues($model): array
    {
        return [];
    }

    protected function toRow($model, int $no): array
    {
        $computed = $this->computedValues($model);
        $row = ['_id' => $model->getKey()];
        if ($this->sheetKey() === 'spp' && $model->scan_path) {
            $row['_scan_url'] = $model->scan_url;
        }
        if ($this->sheetKey() === 'kedatangan' && $model->distribution_scan_path) {
            $row['_distribution_scan_url'] = $model->distribution_scan_url;
        }
        if ($this->sheetKey() === 'keluar' && $model->scan_path) {
            $row['_keluar_scan_url'] = $model->scan_url;
        }

        foreach ($this->columns() as $header => [$key, $type]) {
            $row[$header] = match ($type) {
                // Nomor tabel mengikuti hasil filter agar kembali ke 1 tiap tahun.
                'auto' => $this->present($no),
                'computed' => $computed[$key] ?? null,
                'from_rekap' => $model->rekap?->{$key},
                default => $this->present($model->{$key} ?? null),
            };
        }

        return $row;
    }

    protected function present(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('d/m/Y');
        }
        if ($value === null) {
            return '';
        }
        return $value;
    }

    public function create()
    {
        return $this->renderForm(null);
    }

    public function edit(int $id)
    {
        $model = $this->baseQuery()->findOrFail($id);
        return $this->renderForm($model);
    }

    protected function renderForm($model): View
    {
        $sheet = $this->sheet();
        $route = $sheet['route'];

        return view('DataInventoryAlatUkur.PageForm', [
            'sheet' => $sheet,
            'fields' => $this->formFields(),
            'values' => $this->formValues($model),
            'isEdit' => (bool) $model,
            'action' => $model
                ? route("DataInventoryAlatUkur.{$route}.update", $model->getKey())
                : route("DataInventoryAlatUkur.{$route}.store"),
            'method' => $model ? 'PUT' : 'POST',
            'backUrl' => route($this->indexRoute()),
            'extra' => array_merge($this->formExtra(), match ($this->sheetKey()) {
                'spp' => ['scanUrl' => $model?->scan_url],
                'kedatangan' => ['scanUrl' => $model?->distribution_scan_url],
                'keluar' => ['scanUrl' => $model?->scan_url],
                default => [],
            }),
        ]);
    }

    protected function formFields(): array
    {
        $fields = [];
        foreach ($this->columns() as $header => [$key, $type, $required]) {
            if (in_array($type, ['auto', 'computed'], true)) {
                continue;
            }
            [$baseType, $options] = $this->parseType($type);
            $fields[] = [
                'key' => $key,
                'label' => $header,
                'type' => $baseType,
                'options' => $options,
                'required' => (bool) $required,
                'readonly' => $type === 'from_rekap',
            ];
        }
        return $fields;
    }

    protected function parseType(string $type): array
    {
        if (str_starts_with($type, 'select:')) {
            return ['select', explode(',', substr($type, 7))];
        }
        return [$type === 'from_rekap' ? 'text' : $type, []];
    }

    protected function formValues($model = null): array
    {
        $values = $this->defaults();
        if (!$model) {
            return $values;
        }

        foreach ($this->columns() as $header => [$key, $type]) {
            if (in_array($type, ['auto', 'computed'], true)) {
                continue;
            }
            $value = $type === 'from_rekap' ? $model->rekap?->{$key} : $model->{$key};
            $values[$key] = $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;
        }

        return $values;
    }

    protected function defaults(): array
    {
        return [];
    }

    protected function formExtra(): array
    {
        return [];
    }

    protected function rules(?int $id = null): array
    {
        $rules = [];
        foreach ($this->formFields() as $field) {
            if ($field['readonly']) {
                continue;
            }
            $rule = [$field['required'] ? 'required' : 'nullable'];
            switch ($field['type']) {
                case 'number':
                    $rule[] = 'integer';
                    $rule[] = 'min:0';
                    break;
                case 'date':
                    $rule[] = 'date';
                    break;
                case 'select':
                    $rule[] = 'in:' . implode(',', $field['options']);
                    break;
                default:
                    $rule[] = 'string';
                    $rule[] = 'max:255';
            }
            $rules[$field['key']] = $rule;
        }
        return $rules;
    }

    protected function beforeSave(array $data, $model = null): void
    {
    }

    protected function beforeDelete($model): ?string
    {
        return null;
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $this->beforeSave($data);

        $class = $this->modelClass();
        $class::create($data);

        return redirect()->route($this->indexRoute())->with('success', 'Data berhasil disimpan.');
    }

    public function update(Request $request, int $id)
    {
        $class = $this->modelClass();
        $model = $class::findOrFail($id);

        $data = $request->validate($this->rules($id));
        $this->beforeSave($data, $model);
        $model->update($data);

        return redirect()->route($this->indexRoute())->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $class = $this->modelClass();
        $model = $class::findOrFail($id);

        if ($error = $this->beforeDelete($model)) {
            return back()->with('error', $error);
        }

        $model->delete();
        return redirect()->route($this->indexRoute())->with('success', 'Data berhasil dihapus.');
    }
}
