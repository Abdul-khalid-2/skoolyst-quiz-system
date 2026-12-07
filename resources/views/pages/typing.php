@extends('layouts.app')

<?php $metaDescription = 'Free typing practice on Skoolyst MCQs: three simple levels - Basic, Medium and Advanced with difficult keys like numbers, brackets and symbols. No timer, no sign-up.'; ?>
@section('title', 'Free Typing Practice')
@section('meta_description', $metaDescription)

@section('content')
@include('components.breadcrumb', ['breadcrumbs' => [['label' => 'Typing Practice', 'url' => '#']]])

<section class="sk-page-header">
    <div class="container">
        <h1>Typing Practice</h1>
        <p>Simple, no timer. Pick a level and type what you see.</p>
    </div>
</section>

<section class="sk-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">

                <div class="sk-typing-levels" id="skTypingLevels" role="tablist" aria-label="Typing level">
                    <button type="button" class="sk-filter-chip active" data-level="basic">Basic</button>
                    <button type="button" class="sk-filter-chip" data-level="medium">Medium</button>
                    <button type="button" class="sk-filter-chip" data-level="advanced">Advanced</button>
                </div>
                <p class="text-secondary-custom small mt-2" id="skTypingHint"></p>

                <div class="sk-typing-keys" id="skTypingKeys" hidden>
                    <span class="small text-secondary-custom me-1">Keys in this text:</span>
                    <span id="skTypingKeyList"></span>
                </div>

                <div class="sk-typing-box" id="skTypingBox" tabindex="-1">
                    <div class="sk-typing-text" id="skTypingText" aria-live="off"></div>
                    <textarea id="skTypingInput" class="sk-typing-input" rows="1" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" aria-label="Type here" placeholder="Click here and start typing..."></textarea>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <div class="sk-typing-progress small text-secondary-custom">
                        Mistakes: <strong id="skTypingMistakes">0</strong>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sk-outline btn-sm-sk" id="skTypingRestart"><i class="bi bi-arrow-counterclockwise me-1"></i>Restart</button>
                        <button type="button" class="btn btn-sk-navy btn-sm-sk" id="skTypingNext"><i class="bi bi-arrow-right me-1"></i>New text</button>
                    </div>
                </div>

                <div class="sk-typing-result" id="skTypingResult" hidden>
                    <h2>Well done!</h2>
                    <p class="mb-1">Accuracy: <strong id="skTypingAccuracy">100%</strong></p>
                    <p class="mb-3">Mistakes: <strong id="skTypingResultMistakes">0</strong></p>
                    <button type="button" class="btn btn-sk-navy" id="skTypingAgain">Try another text</button>
                </div>

                <p class="text-secondary-custom small mt-4 mb-0">Tip: you can use Backspace to fix a mistake. Keep your eyes on the text, not on the keyboard.</p>
            </div>
        </div>
    </div>
</section>
@endsection

@section('extra_js')
<script src="{{ asset('assets/js/typing.js') }}"></script>
@endsection
