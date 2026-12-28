const deduplicator = document.querySelector('[data-deduplicate]');
if (deduplicator) {
  const input = deduplicator.querySelector('[data-email-list]');
  const output = deduplicator.querySelector('[data-unique-list]');
  const summary = deduplicator.querySelector('[data-duplicate-summary]');
  const outputGroup = deduplicator.querySelector('[data-deduplicate-output]');

  deduplicator.querySelector('[data-remove-duplicates]').addEventListener('click', () => {
    const rows = input.value.split(/\r\n?|\n/).map(row => row.trim()).filter(Boolean);
    const unique = new Map();
    for (const address of rows) {
      const key = address.toLowerCase();
      if (!unique.has(key)) unique.set(key, address);
    }
    output.value = [...unique.values()].join('\n');
    outputGroup.hidden = unique.size === 0;
    summary.textContent = rows.length
      ? rows.length.toLocaleString() + ' rows · ' + unique.size.toLocaleString() + ' unique · ' + (rows.length - unique.size).toLocaleString() + ' duplicates removed'
      : 'Paste at least one address to begin.';
  });
}
