<?php

namespace Tests\Feature\I18n;

use App\Http\Middleware\DetectLocale;
use Database\Seeders\LanguagesSeeder;
use Illuminate\Http\Request;
use Tests\TestCase;

class DetectLocaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LanguagesSeeder::class);
    }

    public function test_query_string_overrides_other_sources(): void
    {
        $middleware = new DetectLocale;
        $request = Request::create('/?locale=el');

        $middleware->handle($request, fn ($r) => response('ok'));

        $this->assertSame('el', app()->getLocale());
    }

    public function test_accept_language_header_is_used_when_no_explicit_choice(): void
    {
        $middleware = new DetectLocale;
        $request = Request::create('/');
        $request->headers->set('Accept-Language', 'fr-FR,fr;q=0.9');

        $middleware->handle($request, fn ($r) => response('ok'));

        $this->assertSame('fr', app()->getLocale());
    }

    public function test_unknown_locale_falls_back_to_app_default(): void
    {
        $middleware = new DetectLocale;
        $request = Request::create('/?locale=xx');

        $middleware->handle($request, fn ($r) => response('ok'));

        $this->assertSame(config('app.fallback_locale', 'en'), app()->getLocale());
    }
}
