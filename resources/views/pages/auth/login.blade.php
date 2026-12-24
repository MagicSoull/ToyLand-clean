<x-layouts::auth title="Вход">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Вход в ToyLand" description="Введите логин и пароль" />
        <x-auth-session-status class="text-center" :status="session('status')" />
        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4">
            @csrf
            <flux:input name="login" label="Логин" :value="old('login')" required autofocus autocomplete="username" />
            <flux:input name="password" label="Пароль" type="password" required autocomplete="current-password" viewable />
            <flux:checkbox name="remember" label="Запомнить меня" :checked="old('remember')" />
            <flux:button variant="primary" type="submit" class="w-full" data-test="login-button">Войти</flux:button>
        </form>
        <div class="text-sm text-center text-zinc-600 dark:text-zinc-400">
            Нет аккаунта? <flux:link :href="route('register')" wire:navigate>Зарегистрироваться</flux:link>
        </div>
    </div>
</x-layouts::auth>
