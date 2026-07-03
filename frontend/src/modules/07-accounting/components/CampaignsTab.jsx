import React from 'react';
import { Edit, Trash2 } from 'lucide-react';
import { getStatusStyle } from '../accountingUtils';

const CampaignsTab = ({
  campaigns,
  canManage,
  openEdit,
  handleDelete,
}) => {
  return (
    <div className="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>الحملة</th>
            <th>المنتج</th>
            <th>المتجر</th>
            <th>الميزانية</th>
            <th>المدة</th>
            <th>الحالة</th>
            <th>الإجراءات</th>
          </tr>
        </thead>
        <tbody>
          {campaigns.length === 0 ? (
            <tr>
              <td colSpan={7} style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>
                لا توجد حملات
              </td>
            </tr>
          ) : (
            campaigns.map(item => {
              const st = getStatusStyle(item.status);
              return (
                <tr key={item.id}>
                  <td style={{ fontWeight: 600 }}>{item.name}</td>
                  <td style={{ fontSize: '13px' }}>{item.product?.name || '—'}</td>
                  <td style={{ fontSize: '13px' }}>{item.store?.name || '—'}</td>
                  <td style={{ fontWeight: 700 }}>{parseFloat(item.budget).toLocaleString('en-US')} EGP</td>
                  <td style={{ fontSize: '12px' }}>
                    <span dir="ltr">
                      {item.start_date && item.end_date ? `${String(item.start_date).slice(0, 10)} - ${String(item.end_date).slice(0, 10)}` : '—'}
                    </span>
                  </td>
                  <td>
                    <span style={{ background: st.bg, color: st.color, padding: '4px 12px', borderRadius: '20px', fontSize: '12px', fontWeight: 600 }}>
                      {st.text}
                    </span>
                  </td>
                  <td>
                    {canManage ? (
                      <div style={{ display: 'flex', gap: '6px' }}>
                        <button className="btn btn-secondary" style={{ padding: '4px 10px', fontSize: '12px' }} onClick={() => openEdit(item)}>
                          <Edit size={12} />
                        </button>
                        <button className="btn btn-secondary" style={{ padding: '4px 10px', fontSize: '12px', color: '#dc2626' }} onClick={() => handleDelete('campaign', item.id)}>
                          <Trash2 size={12} />
                        </button>
                      </div>
                    ) : (
                      <span style={{ fontSize: '12px', color: 'var(--text-muted)' }}>—</span>
                    )}
                  </td>
                </tr>
              );
            })
          )}
        </tbody>
      </table>
    </div>
  );
};

export default CampaignsTab;
