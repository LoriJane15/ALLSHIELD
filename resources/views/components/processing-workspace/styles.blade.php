<style>
.process-workspace-grid { display:grid; grid-template-columns:minmax(0, 2.55fr) minmax(300px, 1fr); gap:1.35rem; align-items:start; }
.process-workspace-main, .process-workspace-sidebar { min-width:0; }
.process-workspace-sidebar { display:grid; gap:1.15rem; position:sticky; top:1.15rem; }
.process-workspace-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; padding:1.25rem 1.5rem; margin-bottom:1.25rem; color:#0f172a; background:linear-gradient(135deg, #ffffff 0%, #f8fbff 68%, #fffaf0 100%); border:1.5px solid #cbd5e1; border-left:4px solid #002858; border-radius:16px; box-shadow:0 4px 16px -6px rgba(15, 23, 42, 0.08); }
.process-workspace-header h1 { color:#0f172a; font-size:1.35rem; font-weight:800; margin:0; letter-spacing:-0.02em; }
.process-workspace-header p { color:#475569; margin:.3rem 0 0; font-size:.84rem; font-weight:500; }
.process-workspace-status { border:1px solid rgba(11, 77, 162, 0.24); background:#eef4fc; color:#002858; border-radius:999px; padding:.4rem .85rem; font-size:.78rem; font-weight:700; }
.process-draft-toolbar { display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:.85rem 1.1rem; margin-bottom:1.1rem; background:#ffffff; border:1.5px solid #cbd5e1; border-radius:14px; box-shadow:0 2px 8px rgba(15, 23, 42, 0.04); }
.process-autosave-status { display:inline-flex; align-items:center; gap:.45rem; color:#047857; font-size:.8rem; font-weight:700; }
.process-autosave-status.saving { color:#0b4da2; }
.process-autosave-status.unsaved { color:#b45309; }
.process-side-card { background:#ffffff; border:1.5px solid #cbd5e1; border-radius:16px; overflow:hidden; box-shadow:0 4px 16px -6px rgba(15, 23, 42, 0.06); transition:border-color .18s ease, box-shadow .18s ease; }
.process-side-card:hover { border-color:#94a3b8; }
.process-side-toggle { display:flex; align-items:center; justify-content:space-between; width:100%; border:0; border-bottom:1px solid transparent; background:#f8fafc; color:#0f172a; padding:.95rem 1.15rem; font-weight:800; font-size:.875rem; letter-spacing:-0.01em; text-align:left; cursor:pointer; transition:background-color .16s ease, color .16s ease; }
.process-side-toggle:hover { background:#eef4fc; color:#002858; }
.process-side-toggle[aria-expanded="true"] { border-bottom-color:#cbd5e1; background:#f8fafc; }
.process-side-toggle .mdi-chevron-down { color:#64748b; font-size:1.1rem; transition:transform .2s ease, color .16s ease; }
.process-side-toggle[aria-expanded="true"] .mdi-chevron-down { transform:rotate(180deg); color:#0b4da2; }
.process-side-body { padding:1.1rem 1.15rem; background:#ffffff; }
.process-side-count { display:inline-flex; align-items:center; justify-content:center; margin-left:.3rem; padding:.1rem .45rem; border-radius:999px; background:#eef4fc; color:#002858; border:1px solid rgba(11, 77, 162, 0.18); font-size:.7rem; font-weight:800; }
.process-comment-list { display:grid; gap:.75rem; max-height:420px; overflow:auto; }
.process-comment-list > .text-muted { padding:.85rem 1rem; border-radius:10px; background:#f8fafc; border:1px dashed #cbd5e1; color:#64748b !important; font-weight:500; text-align:center; }
.process-comment { border:1px solid #cbd5e1; border-radius:12px; padding:.85rem .95rem; background:#f8fafc; }
.process-comment-head { display:flex; gap:.65rem; align-items:start; }
.process-comment-avatar { display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; flex:0 0 34px; border-radius:50%; background:#eef4fc; color:#002858; border:1px solid rgba(11, 77, 162, 0.2); font-size:.72rem; font-weight:800; }
.process-comment-avatar img { width:100%; height:100%; border-radius:inherit; object-fit:cover; }
.process-comment-name { font-weight:750; color:#0f172a; font-size:.82rem; }
.process-comment-role { display:inline-block; background:#eef4fc; color:#002858; border:1px solid rgba(11, 77, 162, 0.16); border-radius:999px; padding:.1rem .45rem; font-size:.66rem; font-weight:700; margin-top:.1rem; }
.process-comment-time, .process-history-meta { color:#64748b; font-size:.72rem; }
.process-comment-text { margin:.65rem 0 0; white-space:pre-wrap; overflow-wrap:anywhere; color:#334155; font-size:.825rem; line-height:1.5; }
.process-comment-form { border-top:1px solid #e2e8f0; padding-top:1rem; margin-top:1rem; }
.process-comment-form label { display:block; margin-bottom:.45rem; color:#334155; font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
.process-comment-form textarea { min-height:92px; resize:vertical; border:1.5px solid #cbd5e1 !important; border-radius:10px !important; background:#ffffff; color:#0f172a; font-size:.85rem; padding:.65rem .8rem; transition:border-color .16s ease, box-shadow .16s ease; }
.process-comment-form textarea:focus { border-color:#0b4da2 !important; box-shadow:0 0 0 3px rgba(11, 77, 162, 0.14) !important; outline:none; }
.process-comment-form .btn-primary { display:inline-flex; align-items:center; justify-content:center; gap:.35rem; margin-top:.75rem !important; padding:.52rem 1.05rem; border-radius:9px !important; border:none !important; background:linear-gradient(135deg, #002858, #0b4da2) !important; color:#ffffff !important; font-size:.8rem; font-weight:700; box-shadow:0 4px 12px -4px rgba(0, 40, 88, 0.38); transition:all .16s ease; }
.process-comment-form .btn-primary:hover { filter:brightness(1.07); transform:translateY(-1px); box-shadow:0 8px 16px -6px rgba(0, 40, 88, 0.45); }
.process-history-list { list-style:none; margin:0; padding:0 0 0 .6rem; border-left:2px solid #cbd5e1; }
.process-history-item { position:relative; margin:0 0 1rem; padding-left:1rem; }
.process-history-item:last-child { margin-bottom:0; }
.process-history-item::before { content:""; position:absolute; left:-.98rem; top:.32rem; width:.6rem; height:.6rem; border-radius:50%; background:#0b4da2; border:2px solid #ffffff; box-shadow:0 0 0 2px rgba(11, 77, 162, 0.22); }
.process-history-title { color:#0f172a; font-weight:750; font-size:.82rem; line-height:1.35; }
.process-history-context { color:#475569; font-size:.74rem; margin-top:.15rem; }
@media(max-width:991px) { .process-workspace-grid { grid-template-columns:minmax(0, 1fr); } .process-workspace-sidebar { position:static; } }
@media(max-width:575px) { .process-draft-toolbar { align-items:stretch; flex-direction:column; } }
</style>
