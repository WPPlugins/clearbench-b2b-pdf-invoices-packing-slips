/* Print with the browser's own PDF writer. No network access. */
(function () {
  'use strict';
  const printButton = document.getElementById('clearbench-print');
  if (printButton) printButton.addEventListener('click', () => window.print());
  function mirror(name, selector) {
    const field = document.querySelector('input[name="' + name + '"]');
    const value = document.querySelector(selector);
    if (!field || !value) return;
    const update = () => {
      value.textContent = field.value.trim();
      value.parentElement.hidden = !value.textContent;
    };
    field.addEventListener('input', update);
    update();
  }
  mirror('clearbench_buyer', '[data-cb-tax]');
  mirror('clearbench_po', '[data-cb-po]');
}());
