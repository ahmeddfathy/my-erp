import React from 'react';
import { MessageSquare, Trash2 } from 'lucide-react';
import {
  subCard,
  sectionH,
  inlineError,
  inlineSuccess,
} from '../orderDetailConstants';

const NotesSection = ({
  order = {},
  note,
  setNote,
  savingNote,
  noteError,
  noteSuccess,
  handleAddNote,
  handleDeleteNote,
}) => {
  return (
    <section style={{ ...subCard, padding: '20px' }}>
      <h4 style={{ ...sectionH, fontSize: '16px', marginBottom: '20px' }}>
        <MessageSquare size={18} style={{ marginLeft: '10px', color: '#f59e0b' }} /> المـلاحـظـات ({order.notes?.length || 0})
      </h4>
      <div style={{ display: 'flex', flexDirection: 'column', gap: '10px', marginBottom: '16px' }}>
        {(order.notes || []).map(n => (
          <div key={n.id} style={{ backgroundColor: '#f8fafc', borderRadius: '12px', padding: '12px', border: '1px solid #e5eaf2' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', gap: '10px', alignItems: 'flex-start' }}>
              <div style={{ fontWeight: 600, fontSize: '13px', lineHeight: 1.6 }}>{n.body}</div>
              <button type="button" onClick={() => handleDeleteNote(n.id)} className="btn-ghost" style={{ color: '#ef4444', padding: '4px', flexShrink: 0 }}>
                <Trash2 size={14} />
              </button>
            </div>
            <div style={{ marginTop: '6px', fontSize: '10px', opacity: 0.6 }}>{n.author?.name} · {new Date(n.created_at).toLocaleDateString('ar-EG')}</div>
          </div>
        ))}
      </div>
      {noteError && <div style={inlineError}>{noteError}</div>}
      {noteSuccess && <div style={inlineSuccess}>{noteSuccess}</div>}
      <form onSubmit={handleAddNote} style={{ display: 'flex', gap: '8px' }}>
        <textarea className="input-field" placeholder="أضف ملاحظة..." value={note} onChange={e => setNote(e.target.value)} style={{ flex: 1, margin: 0, borderRadius: '10px', padding: '8px 12px', fontSize: '12px' }} />
        <button type="submit" disabled={!note.trim() || savingNote} className="btn-magic" style={{ width: '64px', minHeight: '44px', alignSelf: 'center', padding: '0 10px', background: '#f59e0b', fontSize: '12px', borderRadius: '10px' }}>{savingNote ? '...' : 'إضافة'}</button>
      </form>
    </section>
  );
};

export default NotesSection;
