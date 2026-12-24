// Setzt Jahr + Copyright-Text im Footer (Element mit id="copyright") – ohne document.write.
(function () {
    var el = document.getElementById('copyright');
    if (el) {
        // Rev. 11.1 (A1): Owner = Max Mustermann (Eigentümerwechsel; keine
        // Vornamen des Vorgängerteams mehr im Footer-Copyright – siehe Anforderung A1).
        el.textContent = new Date().getFullYear() + ' \u00A9 Copyright by Max Mustermann';
    }
})();