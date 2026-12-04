<?php
namespace App\Http\Controllers;
use App\Models\{Article,Price,Signal,Setting};
class PublicController extends Controller {
    public function home() { return view('public.home',['articles'=>Article::where('published',true)->latest()->limit(4)->get(),'price'=>Price::where('published',true)->latest('observed_at')->first()]); }
    public function articles($category=null) { abort_if($category && !in_array($category,['analysis','news','education']),404); return view('public.articles',['articles'=>Article::where('published',true)->when($category,fn($q)=>$q->where('category',$category))->latest()->paginate(12),'category'=>$category]); }
    public function article(Article $article) { abort_unless($article->published,404); return view('public.article',compact('article')); }
    public function signals() { abort_unless(Setting::enabled('public_signals'),404); return view('public.signals',['signals'=>Signal::with(['latestOutcome','corrections'])->whereIn('status',['published','manual'])->latest('signal_at')->paginate(15)]); }
    public function performance() { abort_unless(Setting::enabled('public_performance'),404); return view('public.performance',['report'=>app(\App\Services\RecapService::class)->report(now('Asia/Phnom_Penh')->toDateString())]); }
}
