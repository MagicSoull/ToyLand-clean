<x-layouts::auth title="Регистрация">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Регистрация в ToyLand" description="Создайте аккаунт покупателя" />
        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
            @csrf
            <flux:input name="lastname" label="Фамилия" :value="old('lastname')" required autofocus autocomplete="family-name" />
            <flux:input name="firstname" label="Имя" :value="old('firstname')" required autocomplete="given-name" />
            <flux:input name="middlename" label="Отчество (необязательно)" :value="old('middlename')" autocomplete="additional-name" />
            <flux:input name="tel" label="Телефон" type="tel" :value="old('tel')" required autocomplete="tel" placeholder="+7 (999) 999-99-99" />
            <flux:input name="email" label="Адрес электронной почты" type="email" :value="old('email')" required autocomplete="email" />
            <flux:input name="login" label="Логин" :value="old('login')" required autocomplete="username" />
            <flux:input name="password" label="Пароль" type="password" required autocomplete="new-password" viewable />
            <flux:input name="password_confirmation" label="Повторите пароль" type="password" required autocomplete="new-password" viewable />
            <flux:button variant="primary" type="submit" class="w-full" data-test="register-user-button">Зарегистрироваться</flux:button>
        </form>
        <div class="text-center text-sm text-zinc-600 dark:text-zinc-400">
            Уже есть аккаунт? <flux:link :href="route('login')" wire:navigate>Войти</flux:link>
        </div>
    </div>
</x-layouts::auth>
