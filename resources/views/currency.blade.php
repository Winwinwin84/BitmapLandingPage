@extends('layouts.app')

@section('content')
<main class="cc-wrap" id="currency-tool">

  <div class="cc-head">
    <div class="cc-head-text">
      <h1 class="cc-title">Currency Converter</h1>
      <p class="cc-sub">Type an amount into any box and it converts across all your selected currencies. Rates are live.</p>
    </div>
    <div class="cc-toolbar">
      <button class="btn btn-ghost" id="cc-pick-btn" type="button"
              aria-haspopup="dialog" aria-expanded="false" aria-controls="cc-modal">
        Select currencies
        <span class="cc-count" id="cc-count">0</span>
      </button>
      <button class="btn btn-ghost" id="cc-reset" type="button">Reset values</button>
      <span class="cc-status" id="cc-status" role="status">
        <span class="cc-dot" aria-hidden="true"></span>
        <span id="cc-status-text">Loading rates…</span>
      </span>
    </div>
  </div>

  <div class="cc-updated" id="cc-updated">Rates not loaded yet.</div>

  <div class="cc-src-row">
    <span class="cc-src-label">Rate source</span>
    <div class="cc-src-toggle" role="group" aria-label="Rate source">
      <button type="button" class="cc-src-btn is-active" data-source="mid" aria-pressed="true">Mid-market</button>
      <button type="button" class="cc-src-btn" data-source="bnm" aria-pressed="false">BNM · MYR</button>
      <button type="button" class="cc-src-btn" data-source="hlb" aria-pressed="false">HLB · MYR</button>
      <button type="button" class="cc-src-btn" data-source="mas" aria-pressed="false">MAS · SGD</button>
      <button type="button" class="cc-src-btn" data-source="ocbc" aria-pressed="false">OCBC · SGD</button>
    </div>
    <button type="button" class="cc-margin-btn" id="cc-margin-btn" aria-pressed="false" disabled
            title="Adds 5% on top of the selected bank or central-bank rate for a quick selling-price reference.">+5% margin</button>
    <span class="cc-src-hint" id="cc-src-hint">Interbank middle rate, what you see on most converters.</span>
  </div>

  <div class="cc-grid" id="cc-grid" aria-live="polite"></div>

  <p class="cc-foot">Your currency selection and recent picks are remembered on this computer only.</p>

  {{-- Currency picker. Rendered at the end of the page so no ancestor stacking
       context can trap it above the cards. --}}
  <div class="cc-backdrop" id="cc-backdrop" hidden></div>
  <div class="cc-modal card-panel" id="cc-modal" role="dialog" aria-modal="true" aria-label="Select currencies">
    <div class="cc-modal-head">
      <span class="cc-modal-title">Select currencies</span>
      <button class="cc-clear" type="button" id="cc-clear">Clear all</button>
    </div>

    <div class="cc-recent" id="cc-recent" hidden>
      <div class="cc-recent-label">Recently used</div>
      <div class="cc-recent-chips" id="cc-recent-chips"></div>
    </div>

    <div class="cc-search-wrap">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input class="cc-search" id="cc-search" type="search" placeholder="Search country or code…" autocomplete="off" aria-label="Search currencies">
    </div>

    <div class="cc-list" id="cc-list" role="listbox" aria-multiselectable="true"></div>

    <button class="btn btn-sm" type="button" id="cc-done">Done</button>
  </div>

</main>
@endsection

@push('scripts')
  @vite('resources/js/currency.js')
@endpush
