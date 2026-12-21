<?php

use App\Http\Controllers\InquiryController;
use App\Http\Middleware\EnsureInquiriesEnabled;
use App\Support\Canonical;
use App\Support\Sitemap;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', ['services' => config('site.services')]);
})->name('home');

Route::view('/about', 'about')->name('about');
Route::view('/contact', 'contact')->name('contact');
Route::view('/galeria', 'gallery')->name('gallery');
Route::view('/poveritelnost', 'legal.privacy')->name('privacy');
Route::view('/biskvitki', 'legal.cookies')->name('cookies');

Route::get('/uslugi', function () {
    return view('services.index', ['services' => config('site.services')]);
})->name('services');

Route::get('/uslugi/{slug}', function (string $slug) {
    $services = config('site.services');
    abort_unless(isset($services[$slug]), 404);

    return view('services.show', [
        'service' => $services[$slug],
        'slug' => $slug,
        'services' => $services,
    ]);
})->name('service');

// Inquiry form (server-side). Guarded by config('inquiries.enabled').
Route::post('/zapitvane', [InquiryController::class, 'store'])->middleware([EnsureInquiriesEnabled::class, 'throttle:inquiries'])->name('inquiries.store');
Route::get('/blagodarim', [InquiryController::class, 'thanks'])->middleware(EnsureInquiriesEnabled::class)->name('inquiry.thanks');
Route::get('/zapitvane/snimki/{photo}', [InquiryController::class, 'photo'])->middleware(['signed', 'throttle:60,1'])->name('inquiries.photo');

Route::get('/sitemap.xml', function () {
    return response(Sitemap::xml(), 200)->header('Content-Type', 'application/xml; charset=utf-8');
})->name('sitemap');

Route::get('/robots.txt', function () {
    $content = "User-agent: *\nAllow: /\nSitemap: ".Canonical::url('/sitemap.xml')."\n";

    return response($content, 200)->header('Content-Type', 'text/plain; charset=utf-8');
})->name('robots');
