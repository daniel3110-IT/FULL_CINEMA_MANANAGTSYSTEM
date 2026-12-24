/**
 * cinehaus.js – Einstiegspunkt aller UI-Module (Phase U3/U4).
 * Wird als <script type="module"> eingebunden; keine Bundler, keine
 * externen Abhängigkeiten. Initialisiert: Menü, Formular-Validierung,
 * Modal. Toast steht als Modul für Seiten zur Verfügung.
 */
import { menuInit } from './menu.js';
import { validateInit } from './validate.js';
import { modalInit } from './modal.js';

menuInit();
validateInit();
modalInit();
