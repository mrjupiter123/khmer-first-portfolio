<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\{PublicController,DashboardController,AuthController};
Route::get('/',[PublicController::class,'home'])->name('home');
Route::get('/profile',fn()=>view('public.profile'));
Route::get('/articles',[PublicController::class,'articles']);
Route::get('/category/{category}',[PublicController::class,'articles']);
Route::get('/articles/{article}',[PublicController::class,'article']);
Route::get('/signals',[PublicController::class,'signals']);
Route::get('/performance',[PublicController::class,'performance']);
Route::post('/locale',function(Request $r) { $d=$r->validate(['locale'=>'required|in:km,en']); session(['locale'=>$d['locale']]); return back(); });
Route::middleware('guest')->group(function() {
    Route::get('/login',fn()=>view('auth.login'))->name('login');
    Route::post('/login',[AuthController::class,'login'])->middleware('throttle:10,1');
});
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth');
Route::middleware(['auth','throttle:90,1'])->prefix('dashboard')->controller(DashboardController::class)->group(function() {
    Route::get('/','index'); Route::get('/signals','signals'); Route::get('/signals/create','createSignal'); Route::post('/signals','storeSignal');
    Route::get('/signals/{signal}','signal'); Route::post('/signals/{signal}/outcomes','outcome'); Route::post('/signals/{signal}/corrections','correction');
    Route::get('/content','content'); Route::post('/articles','article'); Route::post('/articles/{article}/visibility','publishArticle'); Route::post('/prices','price'); Route::post('/prices/{price}/visibility','publishPrice');
    Route::get('/trades','trades'); Route::post('/trades','trade'); Route::get('/recap','recap');
    Route::post('/preview','preview'); Route::get('/publications/{publication}','publication');
    Route::post('/publications/{publication}/approve','approve'); Route::post('/publications/{publication}/send','send');
    Route::post('/publications/{publication}/schedule','schedule'); Route::post('/publications/{publication}/review','review');
    Route::post('/publications/{publication}/cancel-schedule','cancelSchedule');
    Route::get('/settings','settings')->middleware(\App\Http\Middleware\OwnerOnly::class); Route::post('/settings','setting');
    Route::post('/settings/production','production')->middleware(\App\Http\Middleware\OwnerOnly::class);
});
