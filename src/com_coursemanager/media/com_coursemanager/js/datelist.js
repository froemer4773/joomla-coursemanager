/**
 * com_coursemanager: live search, info dialog and booking dialog of the public date list.
 * Works for several lists per page; every list is independent.
 */
(() => {
  'use strict';

  const init = (root) => {
    const search = root.querySelector('[data-cm-search]');
    const rows = Array.from(root.querySelectorAll('[data-cm-row]'));
    const empty = root.querySelector('[data-cm-empty]');
    const status = root.querySelector('[data-cm-status]');
    const infoDialog = root.querySelector('[data-cm-info-dialog]');
    const bookDialog = root.querySelector('[data-cm-book-dialog]');

    const filter = () => {
      const query = (search ? search.value : '').trim().toLowerCase();
      let visible = 0;

      rows.forEach((row) => {
        const show = query === '' || row.dataset.search.includes(query);
        row.hidden = !show;
        visible += show ? 1 : 0;
      });

      if (empty) {
        empty.hidden = visible > 0;
      }
    };

    if (search) {
      search.addEventListener('input', filter);
      filter();
    }

    root.querySelectorAll('[data-cm-close]').forEach((button) => {
      button.addEventListener('click', () => button.closest('dialog').close());
    });

    root.querySelectorAll('[data-cm-info]').forEach((button) => {
      button.addEventListener('click', () => {
        infoDialog.querySelector('[data-cm-info-title]').textContent = button.dataset.title;
        infoDialog.querySelector('[data-cm-info-text]').textContent = button.dataset.text;
        infoDialog.showModal();
      });
    });

    if (!bookDialog) {
      return;
    }

    const form = bookDialog.querySelector('[data-cm-form]');
    const error = bookDialog.querySelector('[data-cm-error]');
    const submit = bookDialog.querySelector('[data-cm-submit]');

    const showError = (message) => {
      error.textContent = message;
      error.hidden = false;
      error.focus?.();
    };

    root.querySelectorAll('[data-cm-book]').forEach((button) => {
      button.addEventListener('click', () => {
        const waitlist = button.dataset.waitlist === '1';

        form.querySelector('input[name="jform[date_id]"]').value = button.dataset.dateId;
        // Template overrides of the layout may still use the one-line summary.
        const summary = bookDialog.querySelector('[data-cm-summary]');

        if (summary) {
          summary.textContent = button.dataset.summary;
        }

        bookDialog.querySelectorAll('[data-cm-fact]').forEach((fact) => {
          const value = button.dataset[fact.dataset.cmFact] || '';
          fact.textContent = value;
          const row = fact.closest('[data-cm-fact-row]');

          if (row && fact.tagName === 'DD') {
            row.hidden = value === '';
          }
        });
        const seriesNote = bookDialog.querySelector('[data-cm-series-note]');

        if (seriesNote) {
          seriesNote.textContent = button.dataset.seriesNote || '';
          seriesNote.hidden = !button.dataset.seriesNote;
        }
        const article = bookDialog.querySelector('[data-cm-article]');

        if (article) {
          article.href = button.dataset.article || '#';
          article.closest('[data-cm-article-row]').hidden = !button.dataset.article;
        }

        bookDialog.querySelector('[data-cm-book-title]').textContent = waitlist ? root.dataset.titleWaitlist : root.dataset.titleBook;
        submit.textContent = waitlist ? root.dataset.submitWaitlist : root.dataset.submitBook;
        error.hidden = true;
        bookDialog.showModal();
        form.querySelector('input[name="jform[name]"]').focus();
      });
    });

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      error.hidden = true;

      if (!form.reportValidity()) {
        return;
      }

      // With a captcha the page is submitted normally (the widget has to be reset by a page load).
      if (form.querySelector('[data-cm-captcha]')) {
        return form.submit();
      }

      const data = new FormData(form);
      data.append('ajax', '1');
      submit.disabled = true;

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: data,
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
        });
        const result = await response.json();

        if (!result.success) {
          showError(result.message || root.dataset.error);
          return;
        }

        form.reset();
        bookDialog.close();
        status.className = 'cm-status alert alert-success';
        status.textContent = result.message;

        const state = result.data;
        const row = state ? root.querySelector(`[data-cm-row][data-id="${state.id}"]`) : null;

        if (row && state.slots) {
          const book = row.querySelector('[data-cm-book]');
          row.querySelector('[data-cm-slots]').textContent = state.slots;
          book.dataset.waitlist = state.waitlist ? '1' : '0';
          book.textContent = state.waitlist ? root.dataset.waitlistLabel : root.dataset.bookLabel;
          book.classList.toggle('btn-primary', !state.waitlist);
          book.classList.toggle('btn-outline-primary', state.waitlist);
        }

        status.scrollIntoView({ block: 'nearest' });
      } catch (e) {
        showError(root.dataset.error);
      } finally {
        submit.disabled = false;
      }
    });
  };

  const start = () => document.querySelectorAll('[data-cm-datelist]').forEach(init);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
