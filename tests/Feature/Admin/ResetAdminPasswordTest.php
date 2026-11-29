<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** A database brought from an earlier copy keeps its administrator; at the computer the first password is given again. */
class ResetAdminPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['fairvalue.admin.email' => 'admin@fairvalue.uz', 'fairvalue.admin.password' => 'admin12345']);
    }

    public function test_the_administrator_gets_the_first_password_and_may_sign_in(): void
    {
        $admin = User::factory()->create(['email' => 'admin@fairvalue.uz', 'role' => UserRole::Admin, 'password' => 'forgotten-one',
            'is_active' => false, 'access_until' => now()->subDay()]);

        $this->artisan('admin:password')
            ->expectsOutputToContain('admin@fairvalue.uz / admin12345')
            ->assertSuccessful();

        $admin->refresh();
        $this->assertTrue(Hash::check('admin12345', $admin->password));
        $this->assertTrue($admin->is_active);
        $this->assertNull($admin->access_until);
        $this->post('/login', ['email' => 'admin@fairvalue.uz', 'password' => 'admin12345'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_another_e_mail_finds_the_first_administrator_or_makes_one(): void
    {
        $this->artisan('admin:password')->assertSuccessful();
        $this->assertTrue(Hash::check('admin12345', User::where('email', 'admin@fairvalue.uz')->sole()->password), 'No administrator: one is made.');

        User::where('email', 'admin@fairvalue.uz')->update(['email' => 'boss@example.uz']);
        $this->artisan('admin:password')->expectsOutputToContain('boss@example.uz')->assertSuccessful();
        $this->assertSame(1, User::count());
    }

    public function test_an_unknown_account_is_refused(): void
    {
        $this->artisan('admin:password', ['email' => 'nobody@example.uz'])->assertFailed();
        $this->assertSame(0, User::count());
    }
}
