/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *
 * Comment form of blogmeg. No jQuery, no global dependencies. The post page
 * may come from a full-page cache, so the form token (and the name and
 * e-mail of a signed-in customer) is asked from the comment endpoint when
 * the visitor first interacts with the form.
 */
(function () {
  'use strict';

  function post(url, data) {
    var body = new FormData();
    for (var key in data) {
      if (Object.prototype.hasOwnProperty.call(data, key)) {
        body.append(key, data[key]);
      }
    }
    return fetch(url, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); });
  }

  function field(form, name) {
    return form.querySelector('[name="' + name + '"]');
  }

  function setup(form) {
    var url = form.getAttribute('action');
    var idPost = field(form, 'id_post').value;
    var tokenInput = field(form, 'token');
    var message = form.querySelector('.blogmeg-comment-form__message');
    var fields = form.querySelector('.blogmeg-comment-form__fields');
    var login = form.querySelector('.blogmeg-comment-form__login');
    var guests = form.getAttribute('data-guests') === '1';
    var pending = null;
    var sending = false;

    if (!guests) {
      fields.hidden = true;
    }

    function fetchToken() {
      if (!pending) {
        pending = post(url, { action: 'token', id_post: idPost }).then(function (res) {
          if (res && res.ok) {
            tokenInput.value = res.token;
            var name = field(form, 'name');
            var email = field(form, 'email');
            if (res.logged) {
              if (name && !name.value) { name.value = res.name; }
              if (email) { email.value = res.email; email.readOnly = true; }
              fields.hidden = false;
              login.hidden = true;
            } else if (!guests) {
              fields.hidden = true;
              login.hidden = false;
            }
          }
          return res;
        }).catch(function () {
          pending = null;
        });
      }
      return pending;
    }

    function showMessage(text, ok) {
      message.textContent = text || '';
      message.className = 'blogmeg-comment-form__message ' + (text ? (ok ? 'is-ok' : 'is-error') : '');
    }

    // Field checks (blogmegFormCheck, views/js/formcheck.js): the message goes
    // under its field, is announced, and the focus moves to the first field to
    // correct. The server answers with the same field names.
    var fc = window.blogmegFormCheck || null;
    if (fc) {
      fc.attach(form);
    }

    function clearErrors() {
      if (fc) {
        fc.clearAll(form);
        return;
      }
      var errs = form.querySelectorAll('.blogmeg-field__error');
      for (var i = 0; i < errs.length; i++) {
        errs[i].textContent = '';
        if (errs[i].parentNode) { errs[i].parentNode.classList.remove('blogmeg-field--invalid'); }
      }
    }

    form.addEventListener('focusin', fetchToken);
    form.addEventListener('pointerdown', fetchToken);
    if (!guests) {
      // Members-only comments: find out right away whether the visitor is signed in.
      fetchToken();
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (sending) { return; }
      showMessage('', true);
      if (fc && !fc.validate(form)) { return; }
      sending = true;
      var button = form.querySelector('.blogmeg-comment-form__submit');
      if (fc) {
        fc.lock(button, form.getAttribute('data-msg-sending'));
      } else {
        button.disabled = true;
      }
      Promise.resolve(fetchToken()).then(function () {
        var data = {
          action: 'submit',
          id_post: idPost,
          id_parent: field(form, 'id_parent').value,
          token: tokenInput.value,
          name: field(form, 'name').value,
          email: field(form, 'email').value,
          content: field(form, 'content').value,
          consent: field(form, 'consent').checked ? '1' : '',
          blogmeg_url: field(form, 'blogmeg_url').value
        };
        return post(url, data);
      }).then(function (res) {
        if (!res) { throw new Error('empty'); }
        if (res.errors && fc) {
          fc.showErrors(form, res.errors);
        } else if (res.errors) {
          for (var name in res.errors) {
            if (Object.prototype.hasOwnProperty.call(res.errors, name)) {
              var holder = form.querySelector('.blogmeg-field__error[data-for="' + name + '"]');
              if (holder) {
                holder.textContent = res.errors[name];
                holder.parentNode.classList.add('blogmeg-field--invalid');
              }
            }
          }
        }
        showMessage(res.message, !!res.ok);
        if (res.ok) {
          field(form, 'content').value = '';
          field(form, 'consent').checked = false;
          clearErrors();
          cancelReply();
        }
        if (res.retry) {
          pending = null;
        } else if (res.ok) {
          // A token is good for one comment; the next one asks again.
          pending = null;
          tokenInput.value = '';
        }
      }).catch(function () {
        pending = null;
        showMessage(form.getAttribute('data-error'), false);
      }).then(function () {
        sending = false;
        if (fc) {
          fc.unlock(button);
        } else {
          button.disabled = false;
        }
      });
    });

    var replying = form.querySelector('.blogmeg-comment-form__replying');
    var replyText = form.querySelector('.blogmeg-comment-form__replying-text');

    function cancelReply() {
      field(form, 'id_parent').value = '0';
      replying.hidden = true;
    }

    form.querySelector('.blogmeg-comment-form__cancel').addEventListener('click', cancelReply);

    var section = form.closest('.blogmeg-comments');
    if (section) {
      section.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-blogmeg-reply]');
        if (!btn) { return; }
        field(form, 'id_parent').value = btn.getAttribute('data-blogmeg-reply');
        replyText.textContent = (replyText.getAttribute('data-template') || '%s').replace('%s', btn.getAttribute('data-blogmeg-name'));
        replying.hidden = false;
        var content = field(form, 'content');
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        content.focus({ preventScroll: true });
      });
    }
  }

  function init() {
    var forms = document.querySelectorAll('[data-blogmeg-comment-form]');
    for (var i = 0; i < forms.length; i++) {
      if (!forms[i].getAttribute('data-blogmeg-ready')) {
        forms[i].setAttribute('data-blogmeg-ready', '1');
        setup(forms[i]);
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
