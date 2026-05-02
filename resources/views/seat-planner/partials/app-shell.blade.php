<div id="seat-planner-app">

    <header id="top-bar" class="top-bar">
        <div class="top-bar-left">
            <span class="app-title">Floor Plan Designer</span>
            <button type="button" id="btn-dimensions" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" aria-label="Room dimensions">
                <svg class="top-bar-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="3"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>
                </svg>
                Dimensions
            </button>
        </div>
        <div class="top-bar-center">
            <span id="room-dimensions">90' × 90'</span>
        </div>
        <div class="top-bar-right d-flex flex-wrap gap-1 align-items-center justify-content-end">
            <button type="button" id="btn-clear-all" class="btn btn-sm btn-danger">Clear All</button>
            <button type="button" id="btn-save" class="btn btn-sm btn-primary">Save</button>
            @stack('seat-planner-toolbar-extra')
            <button type="button" id="btn-export" class="btn btn-sm btn-dark">Export</button>
        </div>
    </header>

    <div id="main-body">

        <aside id="left-sidebar" class="d-flex flex-column" aria-label="Tools">
            <div class="d-flex flex-row flex-grow-1 min-h-0">
                <div id="sidebar-icons" role="tablist" aria-label="Tool categories">
                    <button type="button" class="sidebar-icon-btn" data-tab="select" role="tab" aria-selected="false" title="Select" aria-label="Select">
                        <svg class="sidebar-tool-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M4.5 3.5L20 13.75l-7.25.85L9.25 20.5 4.5 3.5z" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <button type="button" class="sidebar-icon-btn" data-tab="marquee" role="tab" aria-selected="false" title="Marquee" aria-label="Marquee">
                        <svg class="sidebar-tool-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <rect x="3.5" y="3.5" width="17" height="17" rx="2" stroke="currentColor" stroke-width="1.75" stroke-dasharray="3.5 3.5"/>
                        </svg>
                    </button>
                    <button type="button" class="sidebar-icon-btn active" data-tab="rows" role="tab" aria-selected="true" title="Seating Rows" aria-label="Seating rows">
                        <svg class="sidebar-tool-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <g fill="currentColor" stroke="none">
                                <circle cx="6" cy="8" r="1.75"/><circle cx="10" cy="8" r="1.75"/><circle cx="14" cy="8" r="1.75"/><circle cx="18" cy="8" r="1.75"/>
                                <circle cx="6" cy="12" r="1.75"/><circle cx="10" cy="12" r="1.75"/><circle cx="14" cy="12" r="1.75"/><circle cx="18" cy="12" r="1.75"/>
                                <circle cx="6" cy="16" r="1.75"/><circle cx="10" cy="16" r="1.75"/><circle cx="14" cy="16" r="1.75"/><circle cx="18" cy="16" r="1.75"/>
                            </g>
                        </svg>
                    </button>
                    <button type="button" class="sidebar-icon-btn" data-tab="tables" role="tab" aria-selected="false" title="Tables" aria-label="Tables">
                        <svg class="sidebar-tool-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.75"/>
                            <path d="M3 9h18M9 3v18" stroke="currentColor" stroke-width="1.75"/>
                        </svg>
                    </button>
                    <button type="button" class="sidebar-icon-btn" data-tab="text" role="tab" aria-selected="false" title="Text" aria-label="Text label">
                        <svg class="sidebar-tool-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M6 5h12M12 5v14" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <button type="button" class="sidebar-icon-btn" data-tab="shapes" role="tab" aria-selected="false" title="Shapes" aria-label="Shapes">
                        <svg class="sidebar-tool-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <circle cx="8.5" cy="15" r="5" stroke="currentColor" stroke-width="1.75"/>
                            <rect x="14" y="5" width="8" height="8" rx="1.5" stroke="currentColor" stroke-width="1.75"/>
                        </svg>
                    </button>
                    <button type="button" class="sidebar-icon-btn" data-tab="tags" role="tab" aria-selected="false" title="Tags" aria-label="Tags">
                        <svg class="sidebar-tool-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M3 7.5a2 2 0 012-2h3.6L19.2 15.1l-5 5L3 12.5V7.5z" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/>
                            <circle cx="6" cy="7.5" r="1.35" fill="currentColor"/>
                        </svg>
                    </button>
                </div>
                <div id="sidebar-panel" role="tabpanel" aria-live="polite"></div>
            </div>
            <div id="sidebar-hint" class="sidebar-hint small text-secondary px-2 py-2 border-top d-none" aria-live="polite"></div>
        </aside>

        <div id="canvas-wrapper">
            <div id="seat-planner-loader" class="seat-planner-loader d-flex align-items-center justify-content-center" role="status" aria-live="polite">
                <span class="seat-planner-loader-text text-secondary small">Loading seat map…</span>
            </div>
            <div id="konva-container"></div>
            <div id="pan-controls" aria-label="Pan canvas">
                <button type="button" class="pan-btn pan-up" aria-label="Pan up">▲</button>
                <div class="pan-row">
                    <button type="button" class="pan-btn pan-left" aria-label="Pan left">◀</button>
                    <button type="button" class="pan-btn pan-center" aria-label="Reset pan">●</button>
                    <button type="button" class="pan-btn pan-right" aria-label="Pan right">▶</button>
                </div>
                <button type="button" class="pan-btn pan-down" aria-label="Pan down">▼</button>
            </div>
            <div id="zoom-controls" aria-label="Zoom">
                <button type="button" id="zoom-out" aria-label="Zoom out">−</button>
                <span id="zoom-level">2%</span>
                <button type="button" id="zoom-in" aria-label="Zoom in">+</button>
            </div>
        </div>

        <aside id="right-panel" aria-label="Properties">
            <div id="right-panel-empty">
                <p class="mb-0 text-secondary">Select an object to see its properties</p>
            </div>
            <div id="right-panel-content" class="d-none"></div>
        </aside>

    </div>

    <div id="modal-dimensions" class="sp-modal-overlay" style="display: none" role="dialog" aria-modal="true" aria-labelledby="dim-modal-title" aria-hidden="true">
        <div class="sp-modal">
            <div class="sp-modal-header">
                <span id="dim-modal-title">Room Dimensions</span>
                <button type="button" class="sp-modal-close" id="dim-modal-close" aria-label="Close">×</button>
            </div>
            <div class="sp-modal-body">
                <div class="sp-modal-row">
                    <label for="dim-width">Width (feet)</label>
                    <input type="number" id="dim-width" value="90" min="10" max="500" step="1" class="form-control form-control-sm" />
                </div>
                <div class="sp-modal-row">
                    <label for="dim-height">Height (feet)</label>
                    <input type="number" id="dim-height" value="90" min="10" max="500" step="1" class="form-control form-control-sm" />
                </div>
            </div>
            <div class="sp-modal-footer">
                <button type="button" id="dim-cancel" class="btn btn-sm btn-outline-secondary">Cancel</button>
                <button type="button" id="dim-apply" class="btn btn-sm btn-primary">Apply</button>
            </div>
        </div>
    </div>

    <div id="modal-clear-all" class="sp-modal-overlay" style="display: none" role="alertdialog" aria-modal="true" aria-labelledby="clear-all-title" aria-describedby="clear-all-desc" aria-hidden="true">
        <div class="sp-modal">
            <div class="sp-modal-header">
                <span id="clear-all-title">Clear canvas</span>
                <button type="button" class="sp-modal-close" id="clear-all-modal-close" aria-label="Close">×</button>
            </div>
            <div class="sp-modal-body">
                <p id="clear-all-desc" class="mb-0 text-secondary small">Clear all objects from the canvas? You can undo with Ctrl+Z or ⌘Z on Mac.</p>
            </div>
            <div class="sp-modal-footer">
                <button type="button" id="clear-all-cancel" class="btn btn-sm btn-outline-secondary">Cancel</button>
                <button type="button" id="clear-all-confirm" class="btn btn-sm btn-danger">Clear all</button>
            </div>
        </div>
    </div>

    <div id="context-menu" class="context-menu-root d-none" role="menu" aria-label="Object actions">
        <ul class="context-menu-list list-unstyled mb-0">
            <li role="menuitem" data-action="delete">Delete</li>
            <li role="menuitem" data-action="duplicate">Duplicate</li>
            <li class="context-separator" aria-hidden="true"></li>
            <li role="menuitem" data-action="bring-front">Bring to Front</li>
            <li role="menuitem" data-action="send-back">Send to Back</li>
        </ul>
    </div>

    <div id="seat-tooltip" class="seat-tooltip d-none" role="tooltip"></div>

</div>
