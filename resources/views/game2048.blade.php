@extends('layouts.app')

@section('content')
<main class="g4-wrap" id="game-2048">

  <header class="g4-head">
    <div class="g4-head-text">
      <h1 class="g4-title">2048</h1>
      <p class="g4-sub">Join the tiles, get to <strong>2048!</strong></p>
    </div>
    <div class="g4-scores">
      <div class="g4-score-box">
        <div class="g4-label">Score</div>
        <div class="g4-value" id="g4-score">0</div>
      </div>
      <div class="g4-score-box">
        <div class="g4-label">Best</div>
        <div class="g4-value" id="g4-best">0</div>
      </div>
    </div>
  </header>

  <div class="g4-actions">
    <p class="g4-hint">Use arrow keys (or WASD / swipe) to move tiles.</p>
    <button class="btn" id="g4-new-game" type="button">New Game</button>
  </div>

  <div class="g4-board-wrap">
    <div class="g4-board" id="g4-board"></div>
    <div class="g4-overlay" id="g4-overlay">
      <h2 id="g4-overlay-text">Game Over!</h2>
      <div class="g4-btns">
        <button class="btn" id="g4-try-again" type="button">Try again</button>
        <button class="btn btn-ghost" id="g4-keep-going" type="button" style="display:none">Keep going</button>
      </div>
    </div>
  </div>

</main>
@endsection

@push('scripts')
  @vite('resources/js/game2048.js')
@endpush
