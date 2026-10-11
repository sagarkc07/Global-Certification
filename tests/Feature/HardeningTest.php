<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_pages_ignore_query_values_of_the_wrong_type(): void
    {
        $this->get('/contact?service[]=x&form[]=enquiry')->assertOk();
        $this->get('/request-certification?standard[]=iso-9001')->assertOk();
        $this->get('/products?sort[]=x&category[]=a&price[]=1&q[]=x&page[]=2')->assertOk();
    }

    public function test_sign_in_rejects_unexpected_input_types_without_an_error_page(): void
    {
        $this->from(route('login'))->post(route('login.store'), ['username' => ['admin'], 'password' => 'secret'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->post(route('passkey.login'), ['credential' => ['id' => ['x']]])->assertStatus(302);
    }

    public function test_too_many_sign_in_attempts_go_back_to_the_form(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login.store'), ['username' => 'nobody', 'password' => 'wrong-password']);
        }

        $this->from(route('login'))->post(route('login.store'), ['username' => 'nobody', 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => 'Too many attempts. Please wait a minute and try again.'])
            ->assertSessionHasInput('username', 'nobody')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_every_response_carries_security_headers(): void
    {
        foreach (['/', '/admin/login', '/does-not-exist'] as $url) {
            $this->get($url)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeaderMissing('Strict-Transport-Security');
        }
    }

    public function test_missing_pages_show_the_branded_not_found_page(): void
    {
        $this->get('/no-such-page')->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee(config('site.defaults.company_name'))
            ->assertSee(url('/products'), false);
    }

    public function test_error_pages_never_touch_the_database_so_they_work_when_it_is_down(): void
    {
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        foreach (['403' => 'Access denied', '404' => 'Page not found', '419' => 'This page has expired', '429' => 'Please slow down', '500' => 'Something went wrong', '503' => 'We are updating the website'] as $code => $title) {
            $this->assertStringContainsString($title, view("errors.{$code}")->render());
        }

        $this->assertSame(0, $queries);
    }
}
