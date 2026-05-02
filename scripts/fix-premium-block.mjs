import fs from "fs";
import path from "path";
import { fileURLToPath } from "url";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const APP = path.join(__dirname, "..", "resources", "css", "app.css");

const NEW = `
/* ==========================================================
     Organizer theme overrides (scoped to .org-body)
     ========================================================== */

  .org-body {
    background: var(--c-page-bg) !important;
    font-family: var(--font-base);
    color: var(--c-text-primary);
    position: relative;
    isolation: isolate;
  }

  .org-body::before,
  .org-body::after,
  .org-main::before {
    content: none;
    display: none;
  }

  .org-main {
    position: relative;
    isolation: isolate;
    background: var(--c-page-bg);
  }

  .org-main > * {
    position: relative;
    z-index: 1;
  }

  .org-sidebar {
    background: var(--c-surface) !important;
    border-right: 1px solid var(--c-border) !important;
  }

  .org-sidebar-top {
    border-bottom: 1px solid var(--c-border) !important;
    height: var(--navbar-height);
  }

  .org-sidebar-logo {
    color: var(--c-text-primary) !important;
  }

  .org-sidebar-role {
    background: var(--c-row-hover) !important;
    color: var(--c-text-muted) !important;
    border: 1px solid var(--c-border);
  }

  .org-nav {
    scrollbar-width: thin;
    scrollbar-color: var(--c-border-hover) transparent;
  }

  .org-nav::-webkit-scrollbar {
    width: 6px;
  }

  .org-nav::-webkit-scrollbar-track {
    background: transparent;
  }

  .org-nav::-webkit-scrollbar-thumb {
    background: var(--c-border-hover);
    border-radius: var(--r-pill);
  }

  .org-nav-link {
    border-radius: var(--r-md) !important;
    padding: var(--sp-2) var(--sp-3) !important;
    transition-property: background-color, border-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }

  .org-nav-link:hover {
    background: var(--c-nav-hover-bg) !important;
    color: var(--c-text-primary) !important;
  }

  .org-nav-link-active {
    background: var(--c-nav-active-bg) !important;
    box-shadow: none !important;
    color: var(--c-nav-active-text) !important;
    font-weight: var(--fw-medium) !important;
  }

  .org-nav-link-active::before {
    content: '' !important;
    position: absolute;
    left: 0;
    width: 4px;
    height: 60%;
    background: var(--c-primary);
    border-radius: var(--r-sm);
    top: 50%;
    transform: translateY(-50%);
  }

  .org-nav-iconWrap {
    background: var(--c-row-hover) !important;
    color: var(--c-text-muted) !important;
    transition-property: background-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }

  .org-nav-link:hover .org-nav-iconWrap {
    background: var(--c-nav-hover-bg) !important;
    color: var(--c-text-primary) !important;
  }

  .menu-section {
    background: var(--c-row-hover) !important;
    border: 1px solid var(--c-border) !important;
    border-radius: var(--r-lg) !important;
    padding: var(--sp-3) !important;
  }

  .menu-section:hover {
    background: var(--c-row-hover) !important;
  }

  .menu-section-header {
    background: transparent !important;
    border: 1px solid transparent !important;
    border-radius: var(--r-md) !important;
    transition-property: background-color, border-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }

  .menu-section-header:hover {
    background: var(--c-nav-hover-bg) !important;
  }

  .menu-section.open .menu-section-header {
    box-shadow: none !important;
  }

  .menu-section-body a {
    border-radius: var(--r-md) !important;
    transition-property: background-color, border-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }

  .menu-section-body a:hover {
    background: var(--c-nav-hover-bg) !important;
  }

  .menu-section-body a.active {
    background: var(--c-nav-active-bg) !important;
    box-shadow: none !important;
    border-left: 3px solid var(--c-primary) !important;
    border-radius: 0 !important;
    color: var(--c-nav-active-text) !important;
  }

  .org-header {
    background: var(--c-surface) !important;
    border-bottom: 1px solid var(--c-border) !important;
    box-shadow: var(--shadow-card) !important;
  }

  .org-title {
    color: var(--c-text-primary) !important;
  }

  .org-subtitle {
    color: var(--c-text-muted) !important;
  }

  .org-body .card,
  .org-body .section-card,
  .org-body .reg-card,
  .org-body .gen-card,
  .org-body .pay-card,
  .org-body .bill-card,
  .org-body .wid-card,
  .org-body .wid-previewCard,
  .org-body .wid-embedCard,
  .org-body .int-custom,
  .org-body .set-infoCard {
    background: var(--c-surface) !important;
    border: 1px solid var(--c-border) !important;
    border-radius: var(--r-lg) !important;
    box-shadow: var(--shadow-card) !important;
    transition-property: background-color, border-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }

  .org-body .card:hover,
  .org-body .section-card:hover,
  .org-body .reg-card:hover,
  .org-body .gen-card:hover,
  .org-body .pay-card:hover,
  .org-body .bill-card:hover,
  .org-body .wid-card:hover,
  .org-body .wid-previewCard:hover,
  .org-body .wid-embedCard:hover,
  .org-body .int-custom:hover,
  .org-body .set-infoCard:hover {
    border-color: var(--c-border-hover) !important;
    box-shadow: var(--shadow-card) !important;
  }

  .org-body h1,
  .org-body .org-title {
    font-size: var(--text-2xl) !important;
    font-weight: var(--fw-bold) !important;
    letter-spacing: -0.01em;
  }

  .org-body h2 {
    font-size: var(--text-lg) !important;
    font-weight: var(--fw-semibold) !important;
    letter-spacing: -0.005em;
  }

  .org-body p {
    color: var(--c-text-muted) !important;
  }

  .org-body .text-gray-500,
  .org-body .text-gray-600,
  .org-body .text-slate-500,
  .org-body .text-slate-600 {
    color: var(--c-text-muted) !important;
  }

  .org-body .btn-primary,
  .org-body .reg-btn-primary,
  .org-body .wid-btn,
  .org-body .int-customBtn {
    background: var(--c-primary) !important;
    border: none !important;
    border-radius: var(--r-md) !important;
    font-weight: var(--fw-medium) !important;
    box-shadow: none !important;
    color: var(--c-text-inverse) !important;
    transition-property: background-color, border-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }

  .org-body .btn-primary:hover,
  .org-body .reg-btn-primary:hover,
  .org-body .wid-btn:hover,
  .org-body .int-customBtn:hover {
    background: var(--c-primary-hover) !important;
    box-shadow: var(--shadow-focus) !important;
  }

  .org-body .btn-primary:focus-visible,
  .org-body .reg-btn-primary:focus-visible,
  .org-body .wid-btn:focus-visible,
  .org-body .int-customBtn:focus-visible {
    box-shadow: var(--shadow-focus) !important;
    outline: none;
  }

  .org-body .card-icon {
    background: var(--c-primary);
    padding: var(--sp-3);
    border-radius: var(--r-md);
    box-shadow: none;
  }

  .org-body .btn-secondary,
  .org-body .reg-btn-ghost,
  .org-body .bill-download,
  .org-body .int-config {
    background: var(--c-surface) !important;
    border: 1px solid var(--c-border) !important;
    color: var(--c-text-primary) !important;
    border-radius: var(--r-md) !important;
    transition-property: background-color, border-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }

  .org-body .btn-secondary:hover,
  .org-body .reg-btn-ghost:hover,
  .org-body .bill-download:hover,
  .org-body .int-config:hover {
    background: var(--c-row-hover) !important;
  }

  .org-body .table,
  .org-body .reg-table {
    border-radius: var(--r-lg) !important;
    overflow: hidden;
  }

  .org-body .reg-table thead th {
    background: var(--c-thead-bg) !important;
    border-bottom: 2px solid var(--c-border) !important;
    color: var(--c-text-muted) !important;
  }

  .org-body .reg-table tbody tr {
    transition-property: background-color, border-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }

  .org-body .reg-table tbody tr:hover {
    background: var(--c-row-hover) !important;
  }

  .org-body input,
  .org-body select,
  .org-body textarea {
    background: var(--c-surface) !important;
    border: 1px solid var(--c-border) !important;
    border-radius: var(--r-md) !important;
    color: var(--c-text-primary) !important;
    transition-property: border-color, box-shadow, background-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }

  .org-body input::placeholder,
  .org-body textarea::placeholder {
    color: var(--c-text-hint) !important;
  }

  .org-body input:focus,
  .org-body select:focus,
  .org-body textarea:focus {
    border-color: var(--c-primary) !important;
    box-shadow: var(--shadow-focus) !important;
    outline: none;
  }

  .org-body .wizard-step3 .input,
  .org-body .wizard-step3 .select,
  .org-body .wizard-step3 .textarea {
    background: var(--c-surface) !important;
    color: var(--c-text-primary) !important;
    border: 1px solid var(--c-border) !important;
    opacity: 1 !important;
  }

  .org-body .wizard-step3 .input::placeholder,
  .org-body .wizard-step3 .textarea::placeholder {
    color: var(--c-text-hint) !important;
    opacity: 1 !important;
  }

  .org-body .wizard-step3 .input:focus,
  .org-body .wizard-step3 .select:focus,
  .org-body .wizard-step3 .textarea:focus {
    border-color: var(--c-primary) !important;
    box-shadow: var(--shadow-focus) !important;
  }

  .org-body .page-container-tight {
    color: var(--c-text-primary);
  }

  .org-body .page-container-tight td,
  .org-body .page-container-tight th {
    color: var(--c-text-primary);
  }

  .org-body .page-container-tight button {
    opacity: 1 !important;
  }

  .org-body .page-container-tight .text-app-ink {
    color: var(--c-text-primary) !important;
  }

  .org-body .page-container-tight .text-app-ink-secondary {
    color: var(--c-text-muted) !important;
  }

  .org-body .org-main {
    background: var(--c-page-bg) !important;
  }

  .org-body .page-container-tight > .overflow-hidden.rounded-lg.border {
    background: var(--c-surface) !important;
    border-radius: var(--r-lg) !important;
    box-shadow: var(--shadow-card) !important;
    border-color: var(--c-border) !important;
  }

  .org-body .page-container-tight .table-head {
    background: var(--c-thead-bg) !important;
  }

  .org-body .page-container-tight .table-th {
    color: var(--c-text-muted) !important;
    font-weight: var(--fw-medium) !important;
  }

  .org-body .page-container-tight .table-td,
  .org-body .page-container-tight .table-td-ink {
    padding-top: var(--sp-4) !important;
    padding-bottom: var(--sp-4) !important;
  }

  .org-body .page-container-tight .table-td {
    color: var(--c-text-muted) !important;
  }

  .org-body .page-container-tight .table-td-ink {
    color: var(--c-text-primary) !important;
  }

  .org-body .page-container-tight .table-row:hover {
    background: var(--c-row-hover) !important;
  }

  .org-body .page-container-tight tbody.divide-y {
    --tw-divide-opacity: 1 !important;
  }

  .org-body .page-container-tight tbody.divide-y > :not([hidden]) ~ :not([hidden]) {
    border-top-color: var(--c-border) !important;
  }

  .org-body .page-container-tight .table-actions .btn-primary {
    background: var(--c-primary) !important;
    color: var(--c-text-inverse) !important;
    border-radius: var(--r-md) !important;
    padding: var(--sp-2) var(--sp-3) !important;
    box-shadow: none !important;
  }

  .org-body .page-container-tight .table-actions .btn-primary:hover {
    background: var(--c-primary-hover) !important;
    box-shadow: var(--shadow-focus) !important;
  }

  .org-body .page-container-tight .table-actions a.btn-secondary {
    background: var(--c-primary-light) !important;
    color: var(--c-primary-text) !important;
    border: 1px solid var(--c-primary-border) !important;
    border-radius: var(--r-md) !important;
    padding: var(--sp-2) var(--sp-3) !important;
    box-shadow: none !important;
    opacity: 1 !important;
  }

  .org-body .page-container-tight .table-actions a.btn-secondary:hover {
    background: var(--c-row-hover) !important;
  }

  .org-body .page-container-tight .table-actions form .btn-secondary {
    background: var(--c-surface) !important;
    color: var(--c-danger-text) !important;
    border: 1px solid var(--c-danger-border) !important;
    border-radius: var(--r-md) !important;
    padding: var(--sp-2) var(--sp-3) !important;
    box-shadow: none !important;
    opacity: 1 !important;
  }

  .org-body .page-container-tight .table-actions form .btn-secondary:hover {
    background: var(--c-danger-bg) !important;
  }

  .org-body .org-nav-link {
    color: var(--c-text-muted) !important;
  }

  .org-body .org-nav-link:hover {
    background: var(--c-nav-hover-bg) !important;
    color: var(--c-text-primary) !important;
  }

  ::-webkit-scrollbar {
    width: 6px;
  }

  ::-webkit-scrollbar-thumb {
    background: var(--c-border-hover);
    border-radius: var(--r-pill);
  }

  .org-body * {
    transition-property: background-color, border-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease;
  }
`;

let s = fs.readFileSync(APP, "utf8");
const anchor = s.indexOf("Premium Organizer Theme (CSS-only, no markup changes)");
if (anchor < 0) throw new Error("Premium anchor not found");
const START = s.lastIndexOf("/* ===", anchor);
const END = s.indexOf("/* Settings pages */", anchor);
if (START < 0 || END < 0) throw new Error("Could not find premium block boundaries");
s = s.slice(0, START) + NEW + s.slice(END);
fs.writeFileSync(APP, s, "utf8");
console.log("Replaced premium organizer block");
