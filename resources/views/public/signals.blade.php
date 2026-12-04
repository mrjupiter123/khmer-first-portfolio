@extends('layouts.app')
@section('content')
<section class="page-container page-section"><h1>{{ __('ui.signals') }}</h1><p>{{ __('ui.risk') }}</p>@foreach($signals as $s)<article class="history-row"><h2>#{{ $s->id }} XAU/USD · {{ __('ui.'.$s->direction) }}</h2><p>{{ $s->sample?__('ui.sample'):__('ui.actual') }} · {{ \App\Services\MarketClock::display($s->signal_at) }}</p><p>{{ __('ui.entry_low') }}: {{ $s->entry_low }} – {{ $s->entry_high }} · SL: {{ $s->stop_loss }} · TP: {{ implode(', ',$s->targets) }}</p><p>{{ $s->analysis }}</p><p>{{ __('ui.result') }}: {{ __('ui.'.($s->latestOutcome?->result ?? 'open')) }}</p>@foreach($s->corrections as $c)<p>{{ __('ui.correction') }}: {{ $c->text }}</p>@endforeach</article>@endforeach{{ $signals->links() }}</section>
@endsection
