<?php

namespace App\Livewire;

use App\Models\Customer;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Customers - POS System')]
class CustomersManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $name = '';
    public string $phone = '';
    public string $address = '';
    public ?int $editingId = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('customers', 'phone')->ignore($this->editingId),
            ],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $this->phone = trim($this->phone);
        $this->address = trim($this->address);

        $validated = $this->validate();
        $validated['address'] = $validated['address'] === '' ? null : $validated['address'];

        if ($this->editingId !== null) {
            $customer = Customer::findOrFail($this->editingId);
            $customer->update($validated);
            session()->flash('status', 'Customer updated successfully.');
        } else {
            Customer::create($validated);
            $this->resetPage();
            session()->flash('status', 'Customer added successfully.');
        }

        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $customer = Customer::findOrFail($id);
        $this->editingId = $customer->id;
        $this->name = $customer->name;
        $this->phone = $customer->phone;
        $this->address = $customer->address ?? '';
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $customer = Customer::findOrFail($id);
        $customer->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        session()->flash('status', 'Customer deleted successfully.');
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'phone', 'address', 'editingId']);
        $this->resetValidation();
    }

    public function render()
    {
        $customers = Customer::query()
            ->when(trim($this->search) !== '', function ($query) {
                $term = '%' . trim($this->search) . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                      ->orWhere('phone', 'like', $term);
                });
            })
            ->latest()
            ->paginate(10);

        return view('livewire.customers-manager', [
            'customers' => $customers,
        ]);
    }
}
