<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockTransactionController extends Controller
{
    private const MAX_STOCK = 999999;

    public function index(Request $request): View
    {
        $itemCodes = StockTransaction::query()->select('item_code')->distinct()->orderBy('item_code')->pluck('item_code');
        $categories = StockTransaction::query()->whereNotNull('item_category')->select('item_category')->distinct()->orderBy('item_category')->pluck('item_category');
        $locations = StockTransaction::query()->whereNotNull('item_location')->select('item_location')->distinct()->orderBy('item_location')->pluck('item_location');
        $users = User::query()
            ->whereIn('id', StockTransaction::query()->select('user_id')->whereNotNull('user_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name']);
        $dateToRules = ['nullable', 'date'];

        if ($request->filled('date_from')) {
            $dateToRules[] = 'after_or_equal:date_from';
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'direction' => ['nullable', Rule::in(array_keys(StockTransaction::DIRECTIONS))],
            'item_code' => ['nullable', Rule::in($itemCodes->all())],
            'category' => ['nullable', Rule::in($categories->all())],
            'location' => ['nullable', Rule::in($locations->all())],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'date_from' => ['nullable', 'date'],
            'date_to' => $dateToRules,
        ]);

        $transactions = StockTransaction::query()
            ->with('user:id,name')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $query->where(function ($query) use ($pattern): void {
                    $query->whereRaw('LOWER(item_name) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(item_code) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(item_category, \'\')) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(item_location, \'\')) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(COALESCE(notes, \'\')) LIKE ?', [$pattern])
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->whereRaw('LOWER(name) LIKE ?', [$pattern]));
                });
            })
            ->when($filters['direction'] ?? null, fn ($query, string $direction) => $query->where('direction', $direction))
            ->when($filters['item_code'] ?? null, fn ($query, string $itemCode) => $query->where('item_code', $itemCode))
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('item_category', $category))
            ->when($filters['location'] ?? null, fn ($query, string $location) => $query->where('item_location', $location))
            ->when($filters['user_id'] ?? null, fn ($query, int $userId) => $query->where('user_id', $userId))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('inventory.index', [
            'transactions' => $transactions,
            'filters' => $filters,
            'directions' => StockTransaction::DIRECTIONS,
            'itemCodes' => $itemCodes,
            'categories' => $categories,
            'locations' => $locations,
            'users' => $users,
        ]);
    }

    public function createIncoming(Request $request): View
    {
        $filters = $this->validatedMovementFilters($request);
        $items = InventoryItem::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'quantity', 'location', 'condition']);

        return view('stock-transactions.incoming', [
            'items' => $items,
            'categories' => Category::query()->orderBy('name')->pluck('name')->all(),
            'conditions' => InventoryItem::CONDITIONS,
            'suggestedCode' => $this->suggestedCode(),
            'itemMode' => old('item_mode', $items->isEmpty() ? 'new' : 'existing'),
            'history' => $this->movements('in', $filters),
            'filters' => $filters,
            'historyCategories' => $this->movementCategories('in'),
        ]);
    }

    public function suggestCode(Request $request): JsonResponse
    {
        $request->validate([
            'current' => ['nullable', 'string', 'max:30'],
        ]);

        $currentCode = strtoupper(trim((string) $request->input('current')));

        return response()->json(['code' => $this->suggestedCode($currentCode)]);
    }

    public function storeIncoming(Request $request): RedirectResponse
    {
        $data = $this->validatedIncomingData($request);

        $transaction = DB::transaction(function () use ($data, $request): StockTransaction {
            if ($data['item_mode'] === 'new') {
                $item = InventoryItem::create([
                    'code' => $data['code'],
                    'name' => $data['name'],
                    'category' => $data['category'],
                    'location' => $data['location'],
                    'quantity' => 0,
                    'condition' => $data['condition'],
                    'purchase_date' => $data['purchase_date'] ?? null,
                    'notes' => $data['item_notes'] ?? null,
                ]);
            } else {
                $item = InventoryItem::query()
                    ->lockForUpdate()
                    ->findOrFail($data['inventory_item_id']);

                $item->update([
                    'location' => $data['location'],
                    'condition' => $data['condition'],
                    'purchase_date' => $data['purchase_date'] ?? null,
                ]);
            }

            if ($data['quantity'] > self::MAX_STOCK - $item->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('Stock cannot exceed :max units.', ['max' => self::MAX_STOCK]),
                ]);
            }

            $item->increment('quantity', $data['quantity']);

            return $this->recordMovement($request, $item, 'in', $data['quantity'], $data['notes'] ?? null);
        });

        return to_route('stock.in.create')
            ->with('success', __('Stock-in recorded for :item.', ['item' => $transaction->item_name]));
    }

    public function createOutgoing(Request $request): View
    {
        $filters = $this->validatedMovementFilters($request);

        return view('stock-transactions.outgoing', [
            'items' => InventoryItem::query()
                ->where('quantity', '>', 0)
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'quantity']),
            'history' => $this->movements('out', $filters),
            'filters' => $filters,
            'historyCategories' => $this->movementCategories('out'),
            'suggestedInvoiceNumber' => $this->suggestedInvoiceNumber(),
        ]);
    }

    public function exportPdf(Request $request, string $direction): Response
    {
        $filters = $this->validatedMovementFilters($request);
        $transactions = $this->filteredMovements($direction, $filters)
            ->select([
                'id',
                'inventory_item_id',
                'user_id',
                'direction',
                'quantity',
                'item_code',
                'item_name',
                'item_category',
                'item_location',
                'notes',
                'invoice_number',
                'destination',
                'transaction_date',
                'created_at',
            ])
            ->with('user:id,name')
            ->orderByRaw('COALESCE(transaction_date, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        $pdfTempDirectory = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($pdfTempDirectory);

        if (! is_writable($pdfTempDirectory)) {
            throw new RuntimeException("PDF temporary directory is not writable: {$pdfTempDirectory}");
        }

        $options = new Options;
        $options->setTempDir($pdfTempDirectory);
        $options->setFontCache($pdfTempDirectory);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('reports.stock-transactions-pdf', [
            'transactions' => $transactions,
            'direction' => $direction,
            'directions' => StockTransaction::DIRECTIONS,
            'filterSummary' => $this->movementFilterSummary($filters, $direction),
            'generatedAt' => now(),
        ])->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->movementFilename($direction, 'pdf').'"',
        ]);
    }

    public function exportExcel(Request $request, string $direction): StreamedResponse
    {
        $filters = $this->validatedMovementFilters($request);
        $transactions = $this->filteredMovements($direction, $filters)
            ->with('user:id,name')
            ->orderByRaw('COALESCE(transaction_date, created_at) DESC')
            ->orderByDesc('id')
            ->get([
                'id',
                'inventory_item_id',
                'user_id',
                'direction',
                'quantity',
                'item_code',
                'item_name',
                'item_category',
                'item_location',
                'notes',
                'invoice_number',
                'destination',
                'transaction_date',
                'created_at',
            ]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(__('Stock movement report'));
        $sheet->setCellValue('A1', __('Stock movement report'));
        $sheet->setCellValue('A2', __('Generated at').': '.now()->format('Y-m-d H:i:s'));
        $sheet->setCellValue('A3', __('Filters').': '.$this->movementFilterSummary($filters, $direction));
        $sheet->fromArray([
            __('Date'),
            __('Movement'),
            __('Code'),
            __('Item name'),
            __('Item status'),
            __('Category'),
            __('Location'),
            __('Quantity'),
            __('Invoice number'),
            __('Destination'),
            __('Notes'),
            __('Recorded by'),
        ], null, 'A4');
        $sheet->getStyle('A4:L4')->getFont()->setBold(true);
        $sheet->getStyle('A4:L4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8F6ED');

        $row = 5;

        foreach ($transactions as $transaction) {
            $values = [
                'A' => ($transaction->transaction_date ?? $transaction->created_at)->format('Y-m-d H:i:s'),
                'B' => __(StockTransaction::DIRECTIONS[$transaction->direction]),
                'C' => $transaction->item_code,
                'D' => $transaction->item_name,
                'E' => $transaction->inventory_item_id === null
                    ? __('Item deleted: :code', ['code' => $transaction->item_code])
                    : __('Active'),
                'F' => $transaction->item_category ?? '',
                'G' => $transaction->item_location ?? '',
                'I' => $transaction->invoice_number ?? '',
                'J' => $transaction->destination ?? '',
                'K' => $transaction->notes ?? '',
                'L' => $transaction->user?->name ?? __('Administrator'),
            ];

            foreach ($values as $column => $value) {
                $sheet->setCellValueExplicit($column.$row, $value, DataType::TYPE_STRING);
            }

            $sheet->setCellValue('H'.$row, $transaction->quantity);
            $row++;
        }

        foreach (range('A', 'L') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->freezePane('A5');

        return response()->streamDownload(
            static fn () => (new Xlsx($spreadsheet))->save('php://output'),
            $this->movementFilename($direction, 'xlsx'),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function storeOutgoing(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_item_id' => ['required', 'integer', Rule::exists('inventory_items', 'id')],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_STOCK],
            'invoice_number' => ['required', 'string', 'max:50', Rule::unique('stock_transactions', 'invoice_number')],
            'destination' => ['required', 'string', 'max:150'],
            'transaction_date' => ['required', 'date_format:Y-m-d\TH:i'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $transaction = DB::transaction(function () use ($data, $request): StockTransaction {
            $item = InventoryItem::query()
                ->lockForUpdate()
                ->findOrFail($data['inventory_item_id']);

            if ($data['quantity'] > $item->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __('Only :quantity units are currently available.', ['quantity' => $item->quantity]),
                ]);
            }

            $item->decrement('quantity', $data['quantity']);

            return $this->recordMovement(
                $request,
                $item,
                'out',
                $data['quantity'],
                $data['notes'] ?? null,
                [
                    'invoice_number' => $data['invoice_number'],
                    'destination' => $data['destination'],
                    'transaction_date' => $data['transaction_date'],
                ],
            );
        });

        return to_route('stock.out.create')
            ->with('success', __('Stock-out recorded for :item.', ['item' => $transaction->item_name]));
    }

    private function validatedIncomingData(Request $request): array
    {
        $itemMode = $request->input('item_mode');

        if ($itemMode === 'new') {
            $request->merge([
                'code' => strtoupper(trim((string) $request->input('code'))),
            ]);
        }

        return $request->validate([
            'item_mode' => ['required', Rule::in(['existing', 'new'])],
            'inventory_item_id' => [
                Rule::requiredIf($itemMode === 'existing'),
                'nullable',
                'integer',
                Rule::exists('inventory_items', 'id'),
            ],
            'code' => [
                Rule::requiredIf($itemMode === 'new'),
                'nullable',
                'string',
                'max:30',
                Rule::unique('inventory_items', 'code'),
            ],
            'name' => [Rule::requiredIf($itemMode === 'new'), 'nullable', 'string', 'max:150'],
            'category' => [Rule::requiredIf($itemMode === 'new'), 'nullable', Rule::exists('categories', 'name')],
            'location' => ['required', 'string', 'max:150'],
            'condition' => ['required', Rule::in(array_keys(InventoryItem::CONDITIONS))],
            'purchase_date' => ['nullable', 'date'],
            'item_notes' => ['nullable', 'string', 'max:2000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_STOCK],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'code.unique' => __('This item code already exists. Please choose another code.'),
        ]);
    }

    /**
     * @param  array{invoice_number?: string, destination?: string, transaction_date?: string}  $details
     */
    private function recordMovement(
        Request $request,
        InventoryItem $item,
        string $direction,
        int $quantity,
        ?string $notes,
        array $details = [],
    ): StockTransaction {
        return StockTransaction::create([
            'inventory_item_id' => $item->id,
            'user_id' => $request->user()->id,
            'direction' => $direction,
            'quantity' => $quantity,
            'item_code' => $item->code,
            'item_name' => $item->name,
            'item_category' => $item->category,
            'item_location' => $item->location,
            'notes' => $notes,
        ] + $details);
    }

    private function movements(string $direction, array $filters = []): LengthAwarePaginator
    {
        return $this->filteredMovements($direction, $filters)
            ->select([
                'id',
                'inventory_item_id',
                'user_id',
                'direction',
                'quantity',
                'item_code',
                'item_name',
                'item_category',
                'item_location',
                'notes',
                'invoice_number',
                'destination',
                'transaction_date',
                'created_at',
            ])
            ->with('user:id,name')
            ->orderByRaw('COALESCE(transaction_date, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(10);
    }

    private function filteredMovements(string $direction, array $filters): Builder
    {
        $filters['direction'] = $direction;

        return StockTransaction::query()->filtered($filters);
    }

    /**
     * @return array{search: ?string, category: ?string, location: ?string, date_from: ?string, date_to: ?string}
     */
    private function validatedMovementFilters(Request $request): array
    {
        $dateToRules = ['nullable', 'date'];

        if ($request->filled('date_from')) {
            $dateToRules[] = 'after_or_equal:date_from';
        }

        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to' => $dateToRules,
        ]);
    }

    /**
     * @return list<string>
     */
    private function movementCategories(string $direction): array
    {
        return StockTransaction::query()
            ->when($direction !== 'all', fn (Builder $query): Builder => $query->where('direction', $direction))
            ->whereNotNull('item_category')
            ->select('item_category')
            ->distinct()
            ->orderBy('item_category')
            ->pluck('item_category')
            ->all();
    }

    private function movementFilterSummary(array $filters, string $direction): string
    {
        $appliedFilters = [];

        if ($direction !== 'all') {
            $appliedFilters[] = __('Movement').': '.__(StockTransaction::DIRECTIONS[$direction]);
        }

        foreach ([
            'search' => __('Search'),
            'category' => __('Category'),
            'location' => __('Location'),
            'date_from' => __('Date from'),
            'date_to' => __('Date to'),
        ] as $key => $label) {
            if (! empty($filters[$key])) {
                $appliedFilters[] = $label.': '.$filters[$key];
            }
        }

        return $appliedFilters === [] ? __('All movements') : implode(' | ', $appliedFilters);
    }

    private function movementFilename(string $direction, string $extension): string
    {
        $movementName = match ($direction) {
            'in' => 'barang-masuk',
            'out' => 'barang-keluar',
            default => 'mutasi',
        };

        return 'riwayat-'.$movementName.'-'.now()->format('Ymd-His').'.'.$extension;
    }

    private function suggestedCode(?string $excludedCode = null): string
    {
        $number = (int) InventoryItem::max('id') + 1;

        do {
            $code = 'INV-'.str_pad((string) $number++, 3, '0', STR_PAD_LEFT);
        } while ($code === $excludedCode || InventoryItem::where('code', $code)->exists());

        return $code;
    }

    private function suggestedInvoiceNumber(): string
    {
        do {
            $invoiceNumber = 'OUT-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));
        } while (StockTransaction::query()->where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }
}
