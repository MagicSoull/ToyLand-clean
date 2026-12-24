<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\Status;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Оформление заказа')] class extends Component {
    public string $product_id = '';
    public ?int $quantity = 1;
    public string $date = '';
    public string $address = '';
    public string $payment = '';

    protected function rules(): array
    {
        return [
            'product_id' => ['required', Rule::exists(Product::class, 'id')],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.Order::MAX_QUANTITY],
            'date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'payment' => ['required', Rule::in(Order::PAYMENTS)],
        ];
    }

    #[Computed]
    public function total(): int
    {
        return (int) (Product::find($this->product_id)?->price ?? 0) * max(0, min(Order::MAX_QUANTITY, (int) $this->quantity));
    }

    public function with(): array
    {
        abort_unless(auth()->user()?->role === 'user', 403);

        return ['products' => Product::orderBy('category')->orderBy('title')->get()];
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->role === 'user', 403);

        $data = $this->validate();

        DB::transaction(function () use ($data) {
            $product = Product::findOrFail($data['product_id']);
            $data['total'] = $product->price * (int) $data['quantity'];
            $data['status_id'] = Status::firstOrCreate(['title' => Status::NEW])->id;
            auth()->user()->orders()->create($data);
        });

        session()->flash('success', 'Заказ оформлен. Статус заказа — «новый».');
        $this->redirectRoute('orders.index', navigate: true);
    }
}; ?>

<section class="w-full min-w-0 max-w-3xl space-y-6">
    <div>
        <flux:heading size="xl" level="1">Оформление заказа</flux:heading>
        <flux:text class="mt-2">Выберите игрушку и укажите данные доставки.</flux:text>
    </div>

    <form wire:submit="save" class="grid min-w-0 gap-5 rounded-xl border border-zinc-200 p-4 sm:grid-cols-2 sm:p-6 dark:border-zinc-700">
        <div class="min-w-0 sm:col-span-2">
            <flux:select wire:model.live="product_id" label="Игрушка" required>
                <flux:select.option value="">Выберите игрушку</flux:select.option>
                @foreach ($products as $product)
                    <flux:select.option :value="$product->id">{{ $product->category }}: {{ $product->title }} — {{ $product->priceLabel() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <flux:input wire:model.live="quantity" type="number" label="Количество" min="1" :max="\App\Models\Order::MAX_QUANTITY" required />
        <flux:input wire:model="date" type="date" label="Дата доставки" :min="now()->addDay()->toDateString()" required />
        <flux:textarea wire:model="address" label="Адрес доставки" rows="3" maxlength="500" required class="sm:col-span-2" />
        <flux:select wire:model="payment" label="Способ оплаты" required class="sm:col-span-2">
            <flux:select.option value="">Выберите способ оплаты</flux:select.option>
            @foreach (\App\Models\Order::PAYMENTS as $method)
                <flux:select.option :value="$method">{{ $method }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:callout icon="banknotes" class="min-w-0 sm:col-span-2" aria-live="polite">
            <flux:callout.heading>Сумма заказа: {{ number_format($this->total, 0, ',', ' ') }} ₽</flux:callout.heading>
            <flux:callout.text>Сумма рассчитывается автоматически по цене игрушки и количеству.</flux:callout.text>
        </flux:callout>
        <div class="flex flex-col-reverse gap-3 sm:col-span-2 sm:flex-row sm:justify-end">
            <flux:button :href="route('orders.index')" wire:navigate>Отмена</flux:button>
            <flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="save">Оформить заказ</flux:button>
        </div>
    </form>
</section>
