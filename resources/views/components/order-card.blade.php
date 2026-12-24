@props(['order', 'admin' => false])

<article class="min-w-0 rounded-xl border border-zinc-200 p-4 sm:p-5 dark:border-zinc-700">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <flux:text>Заказ № {{ $order->id }}</flux:text>
            <flux:heading level="2" size="lg" class="mt-1 break-words">{{ $order->product->title }}</flux:heading>
            <flux:text class="break-words">{{ $order->product->category }} · {{ $order->quantity }} шт. × {{ $order->unitPriceLabel() }}</flux:text>
        </div>
        <flux:badge :color="match ($order->status->title) {'доставлен' => 'green', 'отменён' => 'red', default => 'zinc'}">{{ $order->status->title }}</flux:badge>
    </div>
    <flux:separator class="my-4" />
    <dl class="grid min-w-0 gap-3 text-sm sm:grid-cols-2">
        @if($admin)
            <div class="min-w-0"><dt class="text-zinc-500">Покупатель</dt><dd class="break-words font-medium">{{ $order->user->fullName() }}</dd></div>
            <div class="min-w-0"><dt class="text-zinc-500">Телефон</dt><dd class="break-words">{{ $order->user->tel }}</dd></div>
            <div class="min-w-0 sm:col-span-2"><dt class="text-zinc-500">Email</dt><dd class="break-all">{{ $order->user->email }}</dd></div>
        @endif
        <div class="min-w-0"><dt class="text-zinc-500">Дата доставки</dt><dd>{{ $order->date->format('d.m.Y') }}</dd></div>
        <div class="min-w-0"><dt class="text-zinc-500">Способ оплаты</dt><dd class="break-words">{{ $order->payment }}</dd></div>
        <div class="min-w-0 sm:col-span-2"><dt class="text-zinc-500">Адрес доставки</dt><dd class="break-words [overflow-wrap:anywhere]">{{ $order->address }}</dd></div>
    </dl>
    <flux:separator class="my-4" />
    <div class="flex flex-wrap items-center justify-between gap-3">
        <flux:heading size="lg">Сумма: {{ $order->totalLabel() }}</flux:heading>
        @if($admin)
            {{ $slot }}
        @endif
    </div>
</article>
