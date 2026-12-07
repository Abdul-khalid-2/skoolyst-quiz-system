/* Skoolyst MCQs - simple typing practice (no timer). */
(function () {
  'use strict';

  var LEVELS = {
    basic: {
      hint: 'Easy lowercase words and short sentences.',
      texts: [
        'the sun is hot and the sky is blue',
        'she has a red bag and a small cat',
        'we read a book and then we play a game',
        'my dog likes to run in the green park',
        'a good student works hard every day',
        'open the door and let the fresh air in',
        'rain falls on the hills and fills the river'
      ]
    },
    medium: {
      hint: 'Capital letters, commas, full stops, apostrophes and a few numbers.',
      texts: [
        'Practice makes perfect, so type a little every day.',
        "It's 9 o'clock, and the exam starts in 15 minutes.",
        'Karachi, Lahore and Islamabad are big cities in Pakistan.',
        'Ali scored 85 marks in Biology; Sara scored 92 in Chemistry.',
        'Which is correct: "their", "there" or "they\'re"?',
        'The library opens at 8:30 am and closes at 5:00 pm.'
      ]
    },
    advanced: {
      hint: 'Difficult keys: numbers, symbols, brackets, quotes, slashes and underscores.',
      texts: [
        'price = (qty * 25) + 10%; total = $1,250 - #7;',
        'if (a[2] >= 40 && b{3} != "x") { return a_b / 2; }',
        'email: user_01@skoolyst.com | path: C:\\docs\\mcqs\\file-2.txt',
        '[1] 7 + 8 = 15; [2] 9 * 6 = 54; [3] 100 / 4 = 25; [4] 2^5 = 32',
        'SELECT * FROM mcqs WHERE id > 10 AND topic = \'bio\' ORDER BY id;',
        '~tilde~ `tick` <tag> {curly} [square] (round) @home #1 !yes ?no'
      ]
    }
  };

  var levelsEl = document.getElementById('skTypingLevels');
  if (!levelsEl) return;

  var playEl = document.getElementById('skTypingPlay');
  var liveEl = document.getElementById('skTypingLive');
  var countEl = document.getElementById('skTypingCount');
  var barEl = document.getElementById('skTypingBar');
  var keysWrap = document.getElementById('skTypingKeys');
  var keyList = document.getElementById('skTypingKeyList');
  var textEl = document.getElementById('skTypingText');
  var inputEl = document.getElementById('skTypingInput');
  var boxEl = document.getElementById('skTypingBox');
  var mistakesEl = document.getElementById('skTypingMistakes');
  var resultEl = document.getElementById('skTypingResult');
  var accuracyEl = document.getElementById('skTypingAccuracy');
  var resultMistakesEl = document.getElementById('skTypingResultMistakes');

  var level = 'basic';
  var target = '';
  var spans = [];
  var mistakes = 0;
  var keystrokes = 0;
  var lastIndex = {};

  function pickText() {
    var list = LEVELS[level].texts;
    var i = Math.floor(Math.random() * list.length);
    if (list.length > 1 && i === lastIndex[level]) i = (i + 1) % list.length;
    lastIndex[level] = i;
    return list[i];
  }

  function showKeys() {
    keyList.innerHTML = '';
    if (level !== 'advanced') { keysWrap.hidden = true; return; }
    var seen = {};
    target.split('').forEach(function (ch) {
      if (/[a-z\s]/i.test(ch) || seen[ch]) return;
      seen[ch] = true;
      var k = document.createElement('kbd');
      k.className = 'sk-typing-key';
      k.textContent = ch;
      keyList.appendChild(k);
    });
    keysWrap.hidden = !keyList.children.length;
  }

  function load(newText) {
    if (newText) target = pickText();
    mistakes = 0;
    keystrokes = 0;
    mistakesEl.textContent = '0';
    resultEl.hidden = true;
    playEl.hidden = false;
    inputEl.disabled = false;
    inputEl.value = '';
    textEl.innerHTML = '';
    spans = target.split('').map(function (ch) {
      var s = document.createElement('span');
      s.textContent = ch;
      textEl.appendChild(s);
      return s;
    });
    showKeys();
    render();
    inputEl.focus();
  }

  function render() {
    var typed = inputEl.value;
    countEl.textContent = typed.length + ' / ' + target.length;
    barEl.style.width = (target.length ? (typed.length / target.length) * 100 : 0) + '%';
    var acc = keystrokes ? Math.max(Math.round(((keystrokes - mistakes) / keystrokes) * 100), 0) : 100;
    liveEl.textContent = acc + '%';
    for (var i = 0; i < spans.length; i++) {
      var cls = '';
      if (i < typed.length) cls = typed[i] === target[i] ? 'ok' : 'bad';
      else if (i === typed.length) cls = 'cur';
      spans[i].className = cls;
    }
  }

  function finish() {
    inputEl.disabled = true;
    var acc = keystrokes ? Math.round(((keystrokes - mistakes) / keystrokes) * 100) : 100;
    accuracyEl.textContent = Math.max(acc, 0) + '%';
    resultMistakesEl.textContent = String(mistakes);
    playEl.hidden = true;
    resultEl.hidden = false;
  }

  inputEl.addEventListener('input', function (e) {
    var v = inputEl.value;
    if (v.length > target.length) { v = v.slice(0, target.length); inputEl.value = v; }
    if (e.inputType && e.inputType.indexOf('insert') === 0 && e.data) {
      for (var i = 0; i < e.data.length; i++) {
        var pos = v.length - e.data.length + i;
        keystrokes++;
        if (pos >= 0 && v[pos] !== target[pos]) mistakes++;
      }
      mistakesEl.textContent = String(mistakes);
    }
    render();
    if (v.length === target.length) finish();
  });

  inputEl.addEventListener('paste', function (e) { e.preventDefault(); });
  inputEl.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') e.preventDefault();
  });
  boxEl.addEventListener('click', function () { inputEl.focus(); });

  levelsEl.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-level]');
    if (!btn) return;
    level = btn.getAttribute('data-level');
    Array.prototype.forEach.call(levelsEl.children, function (b) { b.classList.toggle('active', b === btn); });
    load(true);
  });

  document.getElementById('skTypingRestart').addEventListener('click', function () { load(false); });
  document.getElementById('skTypingNext').addEventListener('click', function () { load(true); });
  document.getElementById('skTypingAgain').addEventListener('click', function () { load(true); });

  load(true);
})();
