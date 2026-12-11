<?php /* WebMCP (experimental browser standard): one read-only tool for AI agents in the browser. No login, no writes. */ ?>
<script nonce="<?= csp_nonce() ?>">
(function () {
  var mc = navigator.modelContext;
  if (!mc || typeof mc.registerTool !== 'function' || window.__skWebMcp) return;
  window.__skWebMcp = true;

  var searchUrl = <?= json_encode(route('search.api'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

  try {
    mc.registerTool({
      name: 'search_mcqs',
      description: 'Search Skoolyst MCQs (free MCQs with answers for MDCAT, ECAT, CSS, PPSC and school exams) by subject, topic or keyword. Read-only. Returns matching subjects, topics and MCQs with page links.',
      inputSchema: {
        type: 'object',
        properties: {
          query: { type: 'string', minLength: 2, maxLength: 100, description: 'Subject, topic or keyword, e.g. "photosynthesis" or "MDCAT biology".' }
        },
        required: ['query']
      },
      annotations: { readOnlyHint: true },
      execute: async function (args) {
        var q = String((args && args.query) || '').trim().slice(0, 100);
        if (q.length < 2) {
          return { content: [{ type: 'text', text: 'Please give a search word of at least 2 characters.' }] };
        }
        try {
          var res = await fetch(searchUrl + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
          if (!res.ok) throw new Error('HTTP ' + res.status);
          var data = await res.json();
          var lines = [];
          ['subjects', 'topics', 'mcqs'].forEach(function (group) {
            (data[group] || []).forEach(function (item) {
              lines.push('[' + item.type + '] ' + item.title + (item.meta ? ' (' + item.meta + ')' : '') + ' - ' + item.url);
            });
          });
          return { content: [{ type: 'text', text: lines.length ? lines.join('\n') : 'No results for "' + q + '".' }] };
        } catch (e) {
          return { content: [{ type: 'text', text: 'Search is not available right now. Please try again later.' }], isError: true };
        }
      }
    });
  } catch (e) { /* unsupported or duplicate registration: ignore, the site works without it */ }
})();
</script>
