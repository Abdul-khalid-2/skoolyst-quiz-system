@extends('layouts.app')

<?php $metaDescription = 'Free typing practice on Skoolyst MCQs: three simple levels - Basic, Medium and Advanced with difficult keys like numbers, brackets and symbols. No timer, no sign-up.'; ?>
@section('title', 'Free Typing Practice')
@section('meta_description', $metaDescription)

@section('extra_css')
<link rel="stylesheet" href="{{ asset('assets/css/typing.css') }}?v=2" />
@endsection

@section('content')
@include('components.breadcrumb', ['breadcrumbs' => [['label' => 'Typing Practice', 'url' => '#']]])

<section class="sk-page-header sk-typing-hero" style="padding-bottom: 4.5rem;">
    <div class="container">
        <span class="sk-typing-badge"><i class="bi bi-keyboard"></i> Free &middot; No timer &middot; No sign-up</span>
        <h1>Typing Practice</h1>
        <p>Pick a level, click the box and type what you see. Simple and stress-free.</p>
    </div>
</section>

<section class="sk-typing">
    <div class="container">
        <div class="sk-typing-wrap">

            <div class="sk-typing-levels" id="skTypingLevels" role="tablist" aria-label="Typing level">
                <button type="button" class="sk-level-card active" data-level="basic">
                    <span class="sk-level-icon"><i class="bi bi-emoji-smile"></i></span>
                    <span>
                        <span class="sk-level-title d-block">Basic</span>
                        <span class="sk-level-desc">Easy lowercase words and short sentences.</span>
                    </span>
                </button>
                <button type="button" class="sk-level-card" data-level="medium">
                    <span class="sk-level-icon"><i class="bi bi-lightning-charge"></i></span>
                    <span>
                        <span class="sk-level-title d-block">Medium</span>
                        <span class="sk-level-desc">Capitals, commas, apostrophes and numbers.</span>
                    </span>
                </button>
                <button type="button" class="sk-level-card" data-level="advanced">
                    <span class="sk-level-icon"><i class="bi bi-fire"></i></span>
                    <span>
                        <span class="sk-level-title d-block">Advanced</span>
                        <span class="sk-level-desc">Difficult keys: symbols, brackets and slashes.</span>
                    </span>
                </button>
            </div>

            <div class="sk-typing-panel">
                <div class="sk-typing-stats">
                    <div class="sk-stat-group">
                        <span class="sk-stat-pill"><i class="bi bi-x-circle"></i> Mistakes <strong id="skTypingMistakes">0</strong></span>
                        <span class="sk-stat-pill"><i class="bi bi-bullseye"></i> Accuracy <strong id="skTypingLive">100%</strong></span>
                    </div>
                    <span class="sk-stat-pill"><i class="bi bi-type"></i> <strong id="skTypingCount">0 / 0</strong></span>
                </div>
                <div class="sk-typing-progress-bar"><div id="skTypingBar"></div></div>

                <div id="skTypingPlay">
                    <div class="sk-typing-keys" id="skTypingKeys" hidden>
                        <span class="sk-keys-label">Practise these keys:</span>
                        <span id="skTypingKeyList"></span>
                    </div>

                    <div class="sk-typing-box" id="skTypingBox">
                        <div class="sk-typing-text" id="skTypingText" aria-live="off"></div>
                        <textarea id="skTypingInput" class="sk-typing-input" style="position:absolute;inset:0;width:100%;height:100%;opacity:0;resize:none;border:0;" rows="1" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" aria-label="Type here"></textarea>
                        <span class="sk-typing-focus-hint"><i class="bi bi-cursor-text me-1"></i>Click here and start typing</span>
                    </div>

                    <div class="sk-typing-actions">
                        <span class="sk-tip"><i class="bi bi-lightbulb me-1"></i>Use Backspace to fix a mistake. Look at the text, not the keyboard.</span>
                        <span class="sk-btns">
                            <button type="button" class="btn btn-sk-outline" id="skTypingRestart"><i class="bi bi-arrow-counterclockwise me-1"></i>Restart</button>
                            <button type="button" class="btn btn-sk-navy" id="skTypingNext"><i class="bi bi-shuffle me-1"></i>New text</button>
                        </span>
                    </div>
                </div>

                <div class="sk-typing-result" id="skTypingResult" hidden>
                    <div class="sk-result-icon"><i class="bi bi-check-lg"></i></div>
                    <h2>Well done!</h2>
                    <p class="sk-result-sub">You finished this text. Keep practising a little every day.</p>
                    <div class="sk-result-tiles">
                        <div class="sk-result-tile"><div class="sk-tile-num" id="skTypingAccuracy">100%</div><div class="sk-tile-label">Accuracy</div></div>
                        <div class="sk-result-tile"><div class="sk-tile-num" id="skTypingResultMistakes">0</div><div class="sk-tile-label">Mistakes</div></div>
                    </div>
                    <button type="button" class="btn btn-sk-navy" id="skTypingAgain"><i class="bi bi-arrow-repeat me-1"></i>Try another text</button>
                </div>
            </div>

        </div>
    </div>
</section>
@endsection

@section('extra_js')
<script src="{{ asset('assets/js/typing.js') }}?v=2"></script>
@endsection
