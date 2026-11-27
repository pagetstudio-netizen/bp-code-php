<style>
    .console-shell { --console-forest:#425c49; --console-ink:#26352b; --console-muted:#65746a; --console-line:#e1e8e2; --console-wash:#f4f7f3; color:var(--console-ink); }
    .console-shell .console-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; margin:0 0 1.25rem; }
    .console-shell .console-heading h2 { margin:0; color:var(--console-forest); font-weight:600; }
    .console-shell .console-heading p { margin:.35rem 0 0; color:var(--console-muted); }
    .console-shell .console-card { border:1px solid var(--console-line); border-radius:.45rem; box-shadow:0 3px 12px rgba(37,57,43,.045); }
    .console-shell .console-card > .card-header { background:#fff; border-bottom:1px solid var(--console-line); }
    .console-shell .console-card > .card-header h4 { color:var(--console-forest); font-weight:600; }
    .console-shell .console-stat { height:100%; border-left:3px solid var(--console-forest); background:var(--console-wash); padding:1rem 1.1rem; border-radius:.25rem; }
    .console-shell .console-stat span { display:block; color:var(--console-muted); font-size:.82rem; }
    .console-shell .console-stat strong { display:block; margin-top:.35rem; font-size:1.55rem; color:var(--console-forest); font-weight:600; }
    .console-shell .console-table-wrap { width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }
    .console-shell .console-table { min-width:680px; margin:0; }
    .console-shell .console-table thead th { color:#536358; background:#f5f7f5; border-top:0; font-size:.75rem; letter-spacing:.035em; text-transform:uppercase; white-space:nowrap; }
    .console-shell .console-table td { vertical-align:middle; }
    .console-shell .console-form-label { color:#445449; font-weight:500; }
    .console-shell .console-empty { padding:2.2rem 1rem; text-align:center; color:var(--console-muted); background:var(--console-wash); border:1px dashed #cbd7cc; border-radius:.3rem; }
    .console-shell .btn-primary, .console-shell .btn-success { background-color:var(--console-forest); border-color:var(--console-forest); }
    .console-shell .btn-primary:hover, .console-shell .btn-success:hover { background-color:#344b3a; border-color:#344b3a; }
    .console-shell .console-subtitle { color:var(--console-forest); font-weight:600; }
    .console-shell .console-sensitive { border-left:3px solid #bd7d32; background:#fcf8f1; padding:.75rem 1rem; color:#715222; }
    .console-shell .pagination { flex-wrap:wrap; }
    @media (max-width:767.98px) {
        .console-shell .console-heading { flex-direction:column; }
        .console-shell .console-heading .btn { align-self:flex-start; }
        .console-shell .console-card .card-body { padding:1rem; }
        .console-shell .console-table { min-width:620px; }
    }
</style>
