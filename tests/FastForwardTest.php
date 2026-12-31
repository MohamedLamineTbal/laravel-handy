<?php

namespace MohamedLamineTbal\FastForward\Tests;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use MohamedLamineTbal\FastForward\FastForwardServiceProvider;
use MohamedLamineTbal\FastForward\UseChosenDate;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

class FastForwardTest extends TestCase
{
    private string $environment = 'local';

    protected function getPackageProviders($app): array
    {
        return [FastForwardServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['env'] = $this->environment;
        $app['config']->set('app.key', random_bytes(32));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('queue.default', 'database');
        $app->make(Kernel::class)->appendMiddlewareToGroup('web', AddTodayHeader::class);
    }

    protected function defineWebRoutes($router): void
    {
        $router->get('/page', fn () => '<html><body><p>'.now()->format('Y-m-d').'</p></body></html>');
        $router->get('/json', fn () => ['html' => '</body>', 'today' => now()->format('Y-m-d')]);
    }

    public function test_the_app_uses_the_chosen_date_until_going_back_to_today(): void
    {
        $this->changeDate('2030-06-15');
        $this->assertToday('2030-06-15');
        $this->get('/page')->assertSee('Back to today');

        $this->changeDate(date('Y-m-d'));
        $this->assertToday(date('Y-m-d'));
        $this->get('/page')->assertDontSee('Back to today');
    }

    #[TestWith(['2030-01-15'])]
    #[TestWith(['2030-07-15'])]
    public function test_going_back_to_today_is_exact_when_the_clocks_changed_in_between(string $date): void
    {
        date_default_timezone_set('Europe/Paris');

        $this->changeDate($date);
        $this->changeDate(date('Y-m-d'));

        $this->get('/page')->assertDontSee('Back to today');
    }

    public function test_an_invalid_date_is_rejected(): void
    {
        $this->postDate('2030-02-31')->assertSessionHasErrors('date');
    }

    public function test_going_back_in_time_does_not_expire_the_login_or_form_cookies(): void
    {
        $this->changeDate('2020-01-01');

        $cookies = collect($this->get('/page')->headers->getCookies());

        foreach ([config('session.cookie'), 'XSRF-TOKEN'] as $name) {
            $cookie = $cookies->first(fn ($cookie) => $cookie->getName() === $name);

            $this->assertGreaterThan(time(), $cookie->getExpiresTime(), $name);
        }
    }

    public function test_the_apps_own_middleware_sees_the_chosen_date(): void
    {
        $this->changeDate('2030-06-15');

        $this->get('/page')->assertHeader('X-Today', '2030-06-15');
    }

    public function test_the_clock_keeps_ticking_on_the_chosen_date(): void
    {
        Route::middleware('web')->get('/wait', function () {
            $start = now();
            usleep(1000);

            return ['ticks' => now()->isAfter($start)];
        });

        $this->changeDate('2030-06-15');

        $this->get('/wait')->assertJson(['ticks' => true]);
    }

    #[DataProvider('jobs')]
    public function test_jobs_wait_as_long_as_they_would_without_a_chosen_date(string $date, callable $dispatch, int $delay): void
    {
        Schema::create('jobs', function ($table) {
            $table->id();
            $table->string('queue');
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
        Route::middleware('web')->get('/dispatch', function () use ($dispatch) {
            $dispatch();
        });

        $this->changeDate($date);
        $this->get('/dispatch')->assertOk();

        $this->assertEqualsWithDelta(time() + $delay, DB::table('jobs')->value('available_at'), 2);
    }

    public static function jobs(): iterable
    {
        foreach (['ahead' => '2030-06-15', 'back' => '2020-01-01'] as $direction => $date) {
            yield "$direction, plain" => [$date, fn () => dispatch(new SomeJob), 0];
            yield "$direction, in a group" => [$date, fn () => Queue::bulk([new SomeJob]), 0];
            yield "$direction, delayed by seconds" => [$date, fn () => dispatch((new SomeJob)->delay(600)), 600];
            yield "$direction, delayed to a date" => [$date, fn () => dispatch((new SomeJob)->delay(now()->addMinutes(10))), 600];
        }
    }

    public function test_only_html_pages_get_the_bar(): void
    {
        $this->get('/page')->assertSee('id="fast-forward"', false);
        $this->get('/json')->assertExactJson(['html' => '</body>', 'today' => date('Y-m-d')]);
    }

    public function test_visitors_from_the_internet_get_the_real_date_and_no_bar(): void
    {
        $this->changeDate('2030-06-15');
        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8']);

        $this->assertToday(date('Y-m-d'));
        $this->get('/page')->assertDontSee('id="fast-forward"', false);
    }

    #[TestWith(['8.8.8.8'])]
    #[TestWith(['192.168.1.5, 8.8.8.8'])]
    public function test_visitors_from_the_internet_behind_a_proxy_get_the_real_date_and_no_bar(string $forwardedFor): void
    {
        $this->changeDate('2030-06-15');
        $this->withHeader('X-Forwarded-For', $forwardedFor);

        $this->assertToday(date('Y-m-d'));
        $this->get('/page')->assertDontSee('id="fast-forward"', false);
    }

    public function test_a_proxy_on_the_developers_own_network_keeps_the_bar(): void
    {
        $this->changeDate('2030-06-15');
        $this->withHeader('X-Forwarded-For', '192.168.1.5, 127.0.0.1');

        $this->assertToday('2030-06-15');
        $this->get('/page')->assertSee('id="fast-forward"', false);
    }

    public function test_it_is_off_outside_the_local_environment(): void
    {
        $this->environment = 'production';
        $this->refreshApplication();

        $this->withCookie(UseChosenDate::COOKIE, '86400');

        $this->assertToday(date('Y-m-d'));
        $this->get('/page')->assertDontSee('id="fast-forward"', false);
        $this->post('/_fast-forward')->assertNotFound();
    }

    private function assertToday(string $date): void
    {
        $this->get('/page')->assertSee("<p>$date</p>", false);
    }

    private function changeDate(string $date): void
    {
        $response = $this->postDate($date)->assertRedirect()->assertSessionHasNoErrors();

        $this->withCookie(UseChosenDate::COOKIE, $response->getCookie(UseChosenDate::COOKIE)->getValue());
    }

    private function postDate(string $date): TestResponse
    {
        return $this->withSession(['_token' => 'token'])->post('/_fast-forward', ['_token' => 'token', 'date' => $date]);
    }
}

class SomeJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void {}
}

class AddTodayHeader
{
    public function handle($request, $next)
    {
        $today = now()->format('Y-m-d');

        return tap($next($request))->header('X-Today', $today);
    }
}
