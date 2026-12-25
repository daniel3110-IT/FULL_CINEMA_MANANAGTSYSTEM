/* Rev. 25/38 + Rev. 97: real-time filtering of the Management Center sidebar.
   Matching accordion groups auto-expand while typing, non-matching groups
   collapse/hide. No libraries. */
(function () {
    var feld = document.getElementById('panel-suche');
    if (!feld) { return; }
    feld.addEventListener('input', function () {
        var begriff = feld.value.toLowerCase();
        document.querySelectorAll('.ch-panel-group').forEach(function (gruppe) {
            var treffer = 0;
            gruppe.querySelectorAll('.ch-panel-nav__link').forEach(function (link) {
                var passt = link.textContent.toLowerCase().indexOf(begriff) !== -1;
                link.parentElement.hidden = !passt;
                if (passt) { treffer++; }
            });
            gruppe.hidden = treffer === 0;
            if (begriff !== '' && treffer > 0) { gruppe.open = true; }
        });
    });
})();
