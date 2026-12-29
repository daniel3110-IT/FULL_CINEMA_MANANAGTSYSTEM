// Setzt Jahr + Copyright-Text im Footer (Element mit id="copyright") – ohne document.write.
(function () {
    var el = document.getElementById('copyright');
    if (el) {
        // Rev. 109: owner aligned with the Konfiguration (firma_name) — the former
        // placeholder owner was removed; CINEHAUS Frankfurt (Kinogasse 1, 60311).
        el.textContent = new Date().getFullYear() + ' \u00A9 Copyright by CINEHAUS Kino- und Veranstaltungs-GmbH';
    }
})();