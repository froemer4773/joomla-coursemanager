/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/*
 * Two questions when a date is switched to "cancelled" (FR-001): really cancel, and should the
 * participants be informed. The answer to the second one goes to the hidden field
 * "notify_participants"; without it no mail is sent.
 */
(() => {
  'use strict';

  const form = document.getElementById('date-form');

  if (!form || !window.Joomla) {
    return;
  }

  const submit = Joomla.submitbutton;

  Joomla.submitbutton = (task, formSelector, validate) => {
    const status = document.getElementById('jform_status');
    const notify = document.getElementById('jform_notify_participants');

    if (notify) {
      notify.value = '0';
    }

    const cancelling = ['date.apply', 'date.save', 'date.save2new'].includes(task)
      && form.dataset.cmNew === '0'
      && form.dataset.cmStatus !== 'cancelled'
      && status && status.value === 'cancelled';

    // An invalid form is not saved: let Joomla show the errors without asking first.
    if (cancelling && document.formvalidator.isValid(form)) {
      if (!window.confirm(Joomla.Text._('COM_COURSEMANAGER_DATE_CONFIRM_CANCEL'))) {
        return;
      }

      const recipients = Number(form.dataset.cmRecipients);

      if (notify && recipients > 0 && window.confirm(Joomla.Text._('COM_COURSEMANAGER_DATE_CONFIRM_NOTIFY').replace('%s', recipients))) {
        notify.value = '1';
      }
    }

    submit(task, formSelector, validate);
  };
})();
