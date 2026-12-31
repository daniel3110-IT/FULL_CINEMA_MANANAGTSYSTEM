<?php

/** Phase II S2-003 (F-039): drag&drop row-swap script (same-hall time swap). */

declare(strict_types=1);
?>
<script>
(function () {
  var dragSid = null, dragHall = null;
  document.querySelectorAll('.ch-sched-row').forEach(function (tr) {
    tr.addEventListener('dragstart', function (e) {
      dragSid = tr.getAttribute('data-sid'); dragHall = tr.getAttribute('data-hall');
      e.dataTransfer.effectAllowed = 'move';
    });
    tr.addEventListener('dragover', function (e) {
      if (dragSid && tr.getAttribute('data-hall') === dragHall
          && tr.getAttribute('data-sid') !== dragSid) { e.preventDefault(); }
    });
    tr.addEventListener('drop', function (e) {
      e.preventDefault();
      if (!dragSid || tr.getAttribute('data-sid') === dragSid) { return; }
      var tk = document.querySelector('input[name="csrf_token"]');
      var f = document.createElement('form');
      f.method = 'post'; f.action = '';
      var items = {csrf_token: tk ? tk.value : '', aktion: 'tauschen',
        id_a: dragSid, id_b: tr.getAttribute('data-sid')};
      Object.keys(items).forEach(function (k) {
        var i = document.createElement('input');
        i.type = 'hidden'; i.name = k; i.value = items[k]; f.appendChild(i);
      });
      document.body.appendChild(f); f.submit();
    });
  });
})();
</script>
