<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Мои заказы')] class extends Component {
    public function with(): array
    {
        abort_unless(auth()->user()?->role === 'user', 403);
        $orders = auth()->user()->orders()->with(['product', 'status'])->latest('id')->get();

        return ['orders' => $orders, 'sum' => $orders->where('status.title', '!=', 'отменён')->sum('total')];
    }
}; ?>

<section class="w-full min-w-0 max-w-5xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading level="1" size="xl">Мои заказы</flux:heading>
            <flux:text class="mt-2">История покупок и текущие статусы.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" :href="route('orders.create')" wire:navigate>Оформить заказ</flux:button>
    </div>

    @if (session('success'))
        <flux:callout icon="check-circle" color="green">{{ session('success') }}</flux:callout>
    @endif

    @forelse ($orders as $order)
        <x-order-card :order="$order" wire:key="order-{{ $order->id }}" />
    @empty
        <div class="rounded-xl border border-zinc-200 p-6 text-center dark:border-zinc-700">
            <flux:heading size="lg">У вас пока нет заказов</flux:heading>
            <flux:text class="mt-2">Оформите первый заказ из каталога игрушек.</flux:text>
        </div>
    @endforelse

    @if ($orders->isNotEmpty())
        <flux:text class="text-end">Итого по заказам (без отменённых): <strong>{{ number_format($sum, 0, ',', ' ') }} ₽</strong></flux:text>
    @endif
</section>
