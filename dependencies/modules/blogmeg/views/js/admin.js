/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *
 * Back office of blogmeg: search-and-pick helper for the "Related products"
 * and "Related posts" fields of the post form. The text field keeps the
 * comma separated IDs and stays the value that is saved.
 */
(function () {
  'use strict';

  function ids(input) {
    return (input.value || '').split(/[^0-9]+/).filter(function (v) { return v !== ''; });
  }

  function setup(box) {
    var cfg = window.blogmegAdmin || {};
    var form = box.closest('form');
    if (!form) { return; }
    var target = form.querySelector('[name="' + box.getAttribute('data-target') + '"]');
    if (!target) { return; }
    var search = box.querySelector('.blogmeg-picker-search');
    var results = box.querySelector('.blogmeg-picker-results');
    var chips = box.querySelector('.blogmeg-picker-chips');
    var names = {};
    var timer = null;
    try {
      JSON.parse(box.getAttribute('data-items') || '[]').forEach(function (item) { names[String(item.id)] = item.name; });
    } catch (e) { /* keep ids only */ }

    function renderChips() {
      chips.innerHTML = '';
      ids(target).forEach(function (id) {
        var chip = document.createElement('span');
        chip.className = 'blogmeg-chip-admin';
        chip.textContent = '#' + id + ' ' + (names[id] || '');
        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-link btn-xs';
        remove.setAttribute('aria-label', cfg.remove || 'Remove');
        remove.textContent = '×';
        remove.addEventListener('click', function () {
          target.value = ids(target).filter(function (v) { return v !== id; }).join(', ');
          renderChips();
        });
        chip.appendChild(remove);
        chips.appendChild(chip);
      });
    }

    function add(id, name) {
      id = String(id);
      names[id] = name;
      var list = ids(target);
      if (list.indexOf(id) === -1) {
        list.push(id);
      }
      target.value = list.join(', ');
      renderChips();
    }

    function query() {
      var q = search.value.trim();
      results.innerHTML = '';
      if (q.length < 2 || !cfg.searchUrl) { return; }
      var url = cfg.searchUrl + '&action=search&type=' + encodeURIComponent(box.getAttribute('data-type')) + '&q=' + encodeURIComponent(q);
      fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (list) {
          results.innerHTML = '';
          if (!list || !list.length) {
            var li = document.createElement('li');
            li.className = 'text-muted';
            li.textContent = cfg.noResult || '-';
            results.appendChild(li);
            return;
          }
          list.forEach(function (item) {
            var li = document.createElement('li');
            var a = document.createElement('a');
            a.href = '#';
            a.textContent = '#' + item.id + ' ' + item.name;
            a.addEventListener('click', function (e) {
              e.preventDefault();
              add(item.id, item.name);
              results.innerHTML = '';
              search.value = '';
            });
            li.appendChild(a);
            results.appendChild(li);
          });
        })
        .catch(function () { results.innerHTML = ''; });
    }

    search.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(query, 250);
    });
    search.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); }
    });
    target.addEventListener('change', renderChips);
    renderChips();
  }

  function init() {
    var boxes = document.querySelectorAll('.blogmeg-picker-box');
    for (var i = 0; i < boxes.length; i++) {
      setup(boxes[i]);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
