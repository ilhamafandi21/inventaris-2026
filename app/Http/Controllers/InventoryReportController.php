<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventoryFilterRequest;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryReportController extends Controller
{
    public function index(InventoryFilterRequest $request): View
    {
        $movementDateToRules = ['nullable', 'date'];

        if ($request->filled('movement_date_from')) {
            $movementDateToRules[] = 'after_or_equal:movement_date_from';
        }

        $movementFilters = $request->validate([
            'movement_direction' => ['nullable', Rule::in(['all', 'in', 'out'])],
            'movement_search' => ['nullable', 'string', 'max:100'],
            'movement_category' => ['nullable', 'string', 'max:100'],
            'movement_location' => ['nullable', 'string', 'max:150'],
            'movement_date_from' => ['nullable', 'date'],
            'movement_date_to' => $movementDateToRules,
        ]);
        $movementQueryFilters = [
            'direction' => $movementFilters['movement_direction'] ?? 'all',
            'search' => $movementFilters['movement_search'] ?? null,
            'category' => $movementFilters['movement_category'] ?? null,
            'location' => $movementFilters['movement_location'] ?? null,
            'date_from' => $movementFilters['movement_date_from'] ?? null,
            'date_to' => $movementFilters['movement_date_to'] ?? null,
        ];

        return view('reports.index', [
            'items' => $this->filteredItems($request->validated())
                ->select(['id', 'code', 'name', 'category', 'location', 'quantity', 'condition', 'purchase_date'])
                ->orderBy('code')
                ->paginate(20)
                ->withQueryString(),
            'filters' => $request->validated(),
            'categories' => Category::query()->orderBy('name')->pluck('name'),
            'conditions' => InventoryItem::CONDITIONS,
            'movements' => StockTransaction::query()
                ->filtered($movementQueryFilters)
                ->with('user:id,name')
                ->orderByRaw('COALESCE(transaction_date, created_at) DESC')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'movement_page')
                ->withQueryString(),
            'movementFilters' => $movementFilters,
            'movementCategories' => StockTransaction::query()
                ->whereNotNull('item_category')
                ->select('item_category')
                ->distinct()
                ->orderBy('item_category')
                ->pluck('item_category'),
            'movementDirections' => StockTransaction::DIRECTIONS,
        ]);
    }

    public function pdf(InventoryFilterRequest $request): Response
    {
        $filters = $request->validated();
        $pdfTempDirectory = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($pdfTempDirectory);

        if (! is_writable($pdfTempDirectory)) {
            throw new RuntimeException("PDF temporary directory is not writable: {$pdfTempDirectory}");
        }

        $options = new Options;
        $options->setTempDir($pdfTempDirectory);
        $options->setFontCache($pdfTempDirectory);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('reports.pdf', [
            'items' => $this->filteredItems($filters)
                ->select(['id', 'code', 'name', 'category', 'location', 'quantity', 'condition', 'purchase_date', 'notes'])
                ->orderBy('code')
                ->cursor(),
            'conditions' => InventoryItem::CONDITIONS,
            'filterSummary' => $this->filterSummary($filters),
            'generatedAt' => now(),
        ])->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan-inventaris-'.now()->format('Ymd-His').'.pdf"',
        ]);
    }

    public function excel(InventoryFilterRequest $request): StreamedResponse
    {
        $filters = $request->validated();
        $items = $this->filteredItems($filters)
            ->select(['id', 'code', 'name', 'category', 'location', 'quantity', 'condition', 'purchase_date', 'notes'])
            ->orderBy('code')
            ->cursor();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Inventaris');
        $sheet->setCellValue('A1', __('Inventory report'));
        $sheet->setCellValue('A2', __('Generated at').': '.now()->format('Y-m-d H:i:s'));
        $sheet->setCellValue('A3', __('Filters').': '.$this->filterSummary($filters));
        $sheet->fromArray([
            __('Code'),
            __('Item name'),
            __('Category'),
            __('Location'),
            __('Quantity'),
            __('Condition'),
            __('Purchase date'),
            __('Notes'),
        ], null, 'A4');
        $sheet->getStyle('A4:H4')->getFont()->setBold(true);
        $sheet->getStyle('A4:H4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8F6ED');

        $row = 5;

        foreach ($items as $item) {
            foreach ([
                'A' => $item->code,
                'B' => $item->name,
                'C' => $item->category,
                'D' => $item->location,
                'F' => __(InventoryItem::CONDITIONS[$item->condition]),
                'G' => $item->purchase_date?->format('Y-m-d') ?? '',
                'H' => $item->notes ?? '',
            ] as $column => $value) {
                $sheet->setCellValueExplicit($column.$row, $value, DataType::TYPE_STRING);
            }
            $sheet->setCellValue('E'.$row, $item->quantity);
            $row++;
        }

        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->freezePane('A5');

        return response()->streamDownload(
            static fn () => (new Xlsx($spreadsheet))->save('php://output'),
            'laporan-inventaris-'.now()->format('Ymd-His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private function filteredItems(array $filters): Builder
    {
        return InventoryItem::query()->filtered($filters);
    }

    private function filterSummary(array $filters): string
    {
        $appliedFilters = [];

        foreach ([
            'search' => __('Search'),
            'category' => __('Category'),
            'location' => __('Location'),
            'condition' => __('Condition'),
        ] as $key => $label) {
            if (! empty($filters[$key])) {
                $value = $key === 'condition' ? __($filters[$key]) : $filters[$key];
                $appliedFilters[] = $label.': '.$value;
            }
        }

        return $appliedFilters === [] ? __('All inventory items') : implode(' | ', $appliedFilters);
    }
}
