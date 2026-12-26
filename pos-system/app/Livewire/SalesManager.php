<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Sales - POS System')]
class SalesManager extends Component
{
    use WithPagination;

    public ?int $selectedSaleId = null;

    public string $customer_id = '';
    public array $items = [
        ['product_id' => '', 'quantity' => 1],
    ];

    protected function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    protected function messages(): array
    {
        return [
            'items.*.product_id.required' => 'Please select a product.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
        ];
    }

    public function addItem(): void
    {
        $this->items[] = ['product_id' => '', 'quantity' => 1];
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) === 1) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->resetValidation();
    }

    public function createSale(): void
    {
        $this->validate();

        try {
            $sale = DB::transaction(function () {
                $sale = Sale::create([
                    'customer_id' => $this->customer_id === '' ? null : (int) $this->customer_id,
                    'total' => 0,
                ]);

                $total = 0;

                foreach ($this->items as $index => $item) {
                    $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                    $quantity = (int) $item['quantity'];

                    if ($product->stock < $quantity) {
                        throw ValidationException::withMessages([
                            "items.{$index}.quantity" => "Only {$product->stock} in stock for {$product->name}.",
                        ]);
                    }

                    $product->decrement('stock', $quantity);

                    $sale->items()->create([
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'price' => $product->price,
                    ]);

                    $total += (float) $product->price * $quantity;
                }

                $sale->update(['total' => $total]);

                return $sale;
            });
        } catch (ValidationException $e) {
            throw $e;
        }

        $this->customer_id = '';
        $this->items = [['product_id' => '', 'quantity' => 1]];
        $this->selectedSaleId = $sale->id;
        $this->resetValidation();
        $this->resetPage();

        session()->flash('status', "Sale #{$sale->id} completed successfully.");
    }

    public function viewSale(int $id): void
    {
        $this->selectedSaleId = $this->selectedSaleId === $id ? null : $id;
    }

    public function closeDetail(): void
    {
        $this->selectedSaleId = null;
    }

    public function render()
    {
        $sales = Sale::query()
            ->with('customer')
            ->withCount('items')
            ->latest()
            ->paginate(10);

        $selectedSale = $this->selectedSaleId
            ? Sale::with(['customer', 'items.product'])->find($this->selectedSaleId)
            : null;

        $customers = Customer::orderBy('name')->get();
        $products = Product::orderBy('name')->get();
        $productsById = $products->keyBy('id');

        $liveTotal = 0;
        foreach ($this->items as $item) {
            $productId = $item['product_id'] ?? '';
            $qty = max(0, (int) ($item['quantity'] ?? 0));
            if ($productId !== '' && isset($productsById[$productId])) {
                $liveTotal += (float) $productsById[$productId]->price * $qty;
            }
        }

        return view('livewire.sales-manager', [
            'sales' => $sales,
            'selectedSale' => $selectedSale,
            'customers' => $customers,
            'products' => $products,
            'productsById' => $productsById,
            'liveTotal' => $liveTotal,
        ]);
    }
}
