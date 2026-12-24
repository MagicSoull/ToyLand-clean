<?php

use App\Models\Order;
use App\Models\Status;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Все заказы')] class extends Component {
    public function with(): array
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        return [
            'orders' => Order::with(['user', 'product', 'status'])->latest('id')->get(),
            'statuses' => Status::whereIn('title', Status::TITLES)->orderBy('id')->get(),
        ];
    }

    public function updateStatus(int $orderId, int $statusId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $status = Status::whereIn('title', Status::TITLES)->findOrFail($statusId);
        $order = Order::findOrFail($orderId);
        $order->status()->associate($status);
        $order->save();

        session()->flash('success', 'Статус заказа обновлён.');
    }
}; ?>

<section class="w-full min-w-0 max-w-5xl space-y-6">
    <div>
        <flux:heading level="1" size="xl">Все заказы</flux:heading>
        <flux:text class="mt-2">Панель администратора: обработка заказов покупателей.</flux:text>
    </div>

    @if (session('success'))
        <flux:callout icon="check-circle" color="green">{{ session('success') }}</flux:callout>
    @endif

    @forelse ($orders as $order)
        <div wire:key="admin-order-{{ $order->id }}">
            <x-order-card :order="$order" :admin="true">
                <div class="min-w-0 w-full sm:w-48">
                    <flux:select label="Изменить статус" wire:change="updateStatus({{ $order->id }}, $event.target.value)" wire:loading.attr="disabled">
                        @foreach ($statuses as $status)
                            <flux:select.option :value="$status->id" :selected="$status->id === $order->status_id">{{ $status->title }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            </x-order-card>
        </div>
    @empty
        <div class="rounded-xl border border-zinc-200 p-6 text-center dark:border-zinc-700">
            <flux:heading size="lg">Заказов пока нет</flux:heading>
            <flux:text class="mt-2">Здесь появятся заказы покупателей.</flux:text>
        </div>
    @endforelse
</section>
