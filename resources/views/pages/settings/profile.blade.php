<?php

use App\Concerns\ProfileValidationRules;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Профиль')] class extends Component {
    use ProfileValidationRules;

    public string $lastname = '';
    public string $firstname = '';
    public ?string $middlename = null;
    public string $tel = '';
    public string $email = '';
    public string $login = '';

    public function mount(): void
    {
        $user = Auth::user();
        foreach (['lastname', 'firstname', 'middlename', 'tel', 'email', 'login'] as $field) {
            $this->$field = $user->$field;
        }
    }

    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        $this->email = Str::lower(trim($this->email));
        // Логин и роль неизменяемы при редактировании профиля.
        $this->login = $user->login;
        $data = $this->validate($this->profileRules($user->id));
        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        Flux::toast(variant: 'success', text: 'Профиль сохранён.');
    }
}; ?>

<section class="w-full min-w-0 max-w-3xl">
    <flux:heading size="xl" level="1">Настройки</flux:heading>
    <flux:text class="mt-2 mb-6">Данные вашего аккаунта.</flux:text>
    <x-pages::settings.layout heading="Профиль" subheading="Измените контактные данные">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-4">
            <flux:input wire:model="lastname" label="Фамилия" required />
            <flux:input wire:model="firstname" label="Имя" required />
            <flux:input wire:model="middlename" label="Отчество" />
            <flux:input wire:model="tel" type="tel" label="Телефон" required />
            <flux:input wire:model="email" type="email" label="Адрес электронной почты" required />
            <flux:input wire:model="login" label="Логин" readonly />
            <flux:button variant="primary" type="submit" data-test="update-profile-button">Сохранить</flux:button>
        </form>
    </x-pages::settings.layout>
</section>
