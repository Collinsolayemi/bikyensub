<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserLang
{
  /**
   * Handle an incoming request.
   *
   * @param  \Illuminate\Http\Request  $request
   * @param  \Closure  $next
   * @return mixed
   */
  public function handle($request, Closure $next)
  {
    $supported = config('backend.languageCodes', ['en']);
    $normalize = static function (?string $raw) use ($supported): ?string {
      if (!$raw) {
        return null;
      }
      $clean = strtolower(str_replace('_', '-', trim($raw)));
      if (in_array($clean, $supported, true)) {
        return $clean;
      }
      $base = explode('-', $clean)[0];
      return in_array($base, $supported, true) ? $base : $clean;
    };

    if ($request->header('lang')) {
      \App::setLocale($normalize($request->header('lang')));
    } elseif ($request->has('lan')) {
      $locale = $normalize($request->input('lan')) ?? 'en';
      if (Auth::user()) {
        Auth::user()->language = $locale;
        Auth::user()->save(); // this will do database UPDATE only when language was changed
      }
      \App::setLocale($locale);
    } elseif (Auth::user() && !empty(Auth::user()->language)) {
      \App::setLocale($normalize(Auth::user()->language));
    } elseif ($request->header('Accept-Language')) {
      $preferred = $request->getPreferredLanguage($supported);
      \App::setLocale($preferred ?: 'en');
    } else {
      $locale = session('lan', 'en');
      app()->setLocale($locale);
    }

    session(['lan' => app()->getLocale()]);
    return $next($request);
  }
}
