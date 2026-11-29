<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_creates_user_with_hashed_password(): void
    {
        $user = (new UserService)->createUser([
            'name' => 'Тестова покупчиня',
            'email' => 'buyer@example.com',
            'password' => 'TestPass123!',
        ]);

        $this->assertTrue(
            Hash::check('TestPass123!', $user->password)
        );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'buyer@example.com',
        ]);
    }

    public function test_service_updates_user_without_changing_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OriginalPass123!'),
        ]);

        $originalHash = $user->password;

        $updated = (new UserService)->updateUser($user, [
            'name' => 'Оновлене ім’я',
            'email' => $user->email,
            'password' => '',
        ]);

        $this->assertSame('Оновлене ім’я', $updated->name);
        $this->assertSame($originalHash, $updated->password);
    }

    public function test_service_can_change_password(): void
    {
        $user = User::factory()->create();

        $updated = (new UserService)->updateUser($user, [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'NewPassword123!',
        ]);

        $this->assertTrue(
            Hash::check('NewPassword123!', $updated->password)
        );
    }

    public function test_service_deletes_user_without_relations(): void
    {
        $user = User::factory()->create();

        $result = (new UserService)->deleteUser($user);

        $this->assertTrue($result);

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    }

    public function test_service_cannot_delete_user_with_orders(): void
    {
        $user = User::factory()->create();

        Order::factory()->create([
            'user_id' => $user->id,
        ]);

        $result = (new UserService)->deleteUser($user);

        $this->assertFalse($result);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);
    }

    public function test_service_cannot_delete_user_with_cart(): void
    {
        $user = User::factory()->create();

        Cart::factory()->create([
            'user_id' => $user->id,
        ]);

        $result = (new UserService)->deleteUser($user);

        $this->assertFalse($result);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);
    }
}
