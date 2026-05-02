import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import App, { type LaravelEmbedProps } from './App';
import './index.css';
import { readBodyFlashToasts } from '../toast.js';

function readConfig(): LaravelEmbedProps {
    const el = document.getElementById('seat-planner-config');
    const raw = el?.textContent?.trim();
    const cfg = raw ? (JSON.parse(raw) as Record<string, unknown>) : {};
    const csrf =
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    return {
        saveUrl: String(cfg.saveUrl ?? ''),
        publishUrl: String(cfg.publishUrl ?? ''),
        readOnly: Boolean(cfg.readOnly),
        csrfToken: csrf,
        ticketTypes: Array.isArray(cfg.ticketTypes) ? (cfg.ticketTypes as LaravelEmbedProps['ticketTypes']) : [],
        initialLayout: cfg.initialLayout && typeof cfg.initialLayout === 'object' ? (cfg.initialLayout as Record<string, unknown>) : null,
    };
}

function initSessionFlashToasts() {
    readBodyFlashToasts();
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSessionFlashToasts);
} else {
    initSessionFlashToasts();
}

const rootEl = document.getElementById('seat-planner-react-root');
if (rootEl) {
    const embed = readConfig();
    createRoot(rootEl).render(
        <StrictMode>
            <App laravelEmbed={embed} />
        </StrictMode>,
    );
}
