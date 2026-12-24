<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Status;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ToyLandTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $buyer;

    private Product $bear;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('login', 'administrator')->firstOrFail();
        $this->buyer = User::factory()->create(['login' => 'ivan']);
        $this->bear = Product::where('title', 'Плюшевый медведь, 40 см')->firstOrFail();
    }

    private function registration(): array
    {
        return [
            'lastname' => 'Иванов',
            'firstname' => 'Иван',
            'middlename' => 'Иванович',
            'tel' => '+7 (999) 123-45-67',
            'email' => 'new@example.test',
            'login' => 'newbuyer',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }

    private function makeOrder(User $user, array $overrides = []): Order
    {
        return $user->orders()->create(array_replace([
            'product_id' => $this->bear->id,
            'quantity' => 3,
            'total' => 2970,
            'date' => now()->addDay()->toDateString(),
            'address' => 'улица Ленина, дом 10',
            'payment' => Order::PAYMENTS[0],
            'status_id' => Status::where('title', Status::NEW)->value('id'),
        ], $overrides));
    }

    public function test_catalog_statuses_and_seed_are_correct_and_repeatable(): void
    {
        $this->seed();
        $this->assertSame(8, Product::count());
        $this->assertSame(5, Product::distinct()->count('category'));
        $this->assertEqualsCanonicalizing(Status::TITLES, Status::pluck('title')->all());
        $this->assertSame(1, User::where('login', 'administrator')->count());
        $this->assertTrue($this->admin->isAdmin());
        $this->assertTrue(Hash::check('administrator', $this->admin->password));
        $this->assertNull(User::make(['role' => 'admin'])->role);
    }

    public function test_guest_can_open_auth_pages(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Логин')->assertSee('Войти');
        $this->get('/register')->assertOk()->assertSee('Фамилия')->assertSee('Зарегистрироваться');
    }

    public function test_registration_cannot_escalate_role(): void
    {
        $this->post('/register', $this->registration() + ['role' => 'admin'])
            ->assertSessionHasNoErrors()->assertRedirect('/dashboard');

        $user = User::where('login', 'newbuyer')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role);
        $this->assertSame('Иванов Иван Иванович', $user->fullName());
        $this->get('/dashboard')->assertRedirect('/orders');
    }

    public function test_duplicate_login_and_email_are_rejected(): void
    {
        $record = $this->registration();
        User::factory()->create(['email' => $record['email'], 'login' => $record['login']]);
        $this->post('/register', $record)->assertSessionHasErrors(['email', 'login']);
        $this->assertGuest();
    }

    public function test_login_wrong_password_and_admin_redirect(): void
    {
        $this->from('/login')->post('/login', ['login' => 'administrator', 'password' => 'wrong'])
            ->assertSessionHasErrors(['login' => 'Неверный логин или пароль.']);
        $this->assertGuest();
        $this->post('/login', ['login' => 'administrator', 'password' => 'administrator'])
            ->assertSessionHasNoErrors()->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->admin);
        $this->get('/dashboard')->assertRedirect('/admin/orders');
    }

    public function test_role_separation(): void
    {
        $this->get('/orders')->assertRedirect('/login');
        $this->get('/admin/orders')->assertRedirect('/login');
        $this->actingAs($this->buyer)->get('/admin/orders')->assertForbidden();
        $this->actingAs($this->admin)->get('/orders')->assertForbidden();
        $this->actingAs($this->admin)->get('/orders/create')->assertForbidden();
    }

    public function test_catalog_and_live_total(): void
    {
        Livewire::actingAs($this->buyer)->test('pages::orders.create')
            ->assertSee('Плюшевый медведь, 40 см')
            ->assertSee('990 ₽')
            ->assertSee('Сумма заказа: 0 ₽')
            ->set('product_id', (string) $this->bear->id)
            ->assertSee('Сумма заказа: 990 ₽')
            ->set('quantity', 3)
            ->assertSee('Сумма заказа: 2 970 ₽');
    }

    public function test_order_validation_and_server_total(): void
    {
        $component = Livewire::actingAs($this->buyer)->test('pages::orders.create')
            ->set('product_id', '999999')
            ->set('quantity', 11)
            ->set('date', now()->toDateString())
            ->set('address', '123')
            ->set('payment', 'несуществующий способ')
            ->call('save')
            ->assertHasErrors(['product_id', 'quantity', 'date', 'address', 'payment']);

        $this->assertDatabaseCount('orders', 0);

        $component->set('product_id', (string) $this->bear->id)
            ->set('quantity', 0)->call('save')->assertHasErrors(['quantity'])
            ->set('quantity', 3)
            ->set('date', now()->addDay()->toDateString())
            ->set('address', 'улица Ленина, дом 10')
            ->set('payment', Order::PAYMENTS[1])
            ->call('save')->assertHasNoErrors()->assertRedirect(route('orders.index'));

        $this->assertDatabaseCount('orders', 1);
        $order = Order::firstOrFail();
        $this->assertSame($this->buyer->id, $order->user_id);
        $this->assertSame(2970, $order->total);
        $this->assertSame('новый', $order->status->title);
        $this->bear->update(['price' => 1800]);
        $this->assertSame(2970, $order->refresh()->total);
        $this->assertSame('990 ₽', $order->unitPriceLabel());
    }

    public function test_buyer_sees_only_own_orders(): void
    {
        $this->makeOrder($this->buyer, ['address' => 'Моя улица, дом № 101']);
        $this->makeOrder(User::factory()->create(), ['address' => 'Чужой адрес 202']);
        $this->actingAs($this->buyer)->get('/orders')
            ->assertOk()->assertSee('Моя улица, дом № 101')->assertDontSee('Чужой адрес 202')
            ->assertSee('2 970 ₽')->assertSee('новый');
    }

    public function test_administrator_sees_contacts_and_can_change_every_status(): void
    {
        $order = $this->makeOrder($this->buyer);
        $test = Livewire::actingAs($this->admin)->test('pages::admin.orders')
            ->assertSee($this->buyer->fullName())->assertSee($this->buyer->tel)
            ->assertSee($this->buyer->email)->assertSee('2 970 ₽');
        foreach (Status::all() as $status) {
            $test->call('updateStatus', $order->id, $status->id)->assertHasNoErrors();
            $this->assertSame($status->id, $order->refresh()->status_id);
        }
    }

    public function test_buyer_cannot_run_admin_action_or_admin_create_order(): void
    {
        $order = $this->makeOrder($this->buyer);
        $adminPanel = Livewire::actingAs($this->admin)->test('pages::admin.orders');
        $this->actingAs($this->buyer);
        $adminPanel->call('updateStatus', $order->id, Status::where('title', 'доставлен')->value('id'))->assertForbidden();
        $this->assertSame(Status::NEW, $order->refresh()->status->title);

        $buyerPanel = Livewire::actingAs($this->buyer)->test('pages::orders.create');
        $this->actingAs($this->admin);
        $buyerPanel->call('save')->assertForbidden();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_product_in_order_cannot_be_deleted(): void
    {
        $this->makeOrder($this->buyer);
        $this->expectException(QueryException::class);
        $this->bear->delete();
    }

    public function test_profile_edit_saves_name_without_changing_role(): void
    {
        Livewire::actingAs($this->buyer)->test('pages::settings.profile')
            ->set('lastname', 'Петров')->set('firstname', 'Пётр')
            ->call('updateProfileInformation')->assertHasNoErrors();
        $this->assertSame('Петров', $this->buyer->refresh()->lastname);
        $this->assertSame('user', $this->buyer->role);
    }
}
