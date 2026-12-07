<?php

use App\Models\Admin;
use App\Models\User;

test('only a signed in administrator can access the dashboard', function () {
    $user = User::factory()->create(['password' => 'ordinary-test-password']);

    $this->actingAs($user, 'web')
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('admin.login'));

    $this->from(route('admin.login'))
        ->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'ordinary-test-password',
        ])
        ->assertRedirect(route('admin.login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest('admin');
});

test('an administrator can sign in and sign out', function () {
    $password = 'admin-test-password';
    $admin = Admin::factory()->create(['password' => $password]);

    $this->get(route('admin.login'))->assertOk();

    $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => $password])
        ->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin, 'admin');
    $this->get(route('admin.dashboard'))->assertOk()->assertSee($admin->name);
    $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));
    $this->get('/admin/logout')->assertMethodNotAllowed();

    $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
    $this->assertGuest('admin');
    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
});
