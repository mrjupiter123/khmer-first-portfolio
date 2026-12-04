@extends('layouts.app')
@section('content')
<h1>{{ __('ui.recap') }}</h1><p>{{ __('ui.recap_help') }}</p><form method="get" class="date-form"><x-field name="date" type="date" :value="$report['date']" /><button class="button secondary">{{ __('ui.preview') }}</button></form><div class="detail-grid"><section><pre class="telegram-preview">{{ $text }}</pre><x-preview type="recap" :id="0" :date="$report['date']" :destinations="$destinations" /></section><aside class="inset-note"><h2>{{ __('ui.private_pnl') }}</h2><p>{{ __('ui.pnl_help') }}</p>@forelse($report['totals'] as $key=>$total)<div class="pnl-row"><strong>{{ $key }}</strong><span>{{ $total }}</span></div>@empty<p>{{ __('ui.no_trades') }}</p>@endforelse</aside></div>
@endsection
