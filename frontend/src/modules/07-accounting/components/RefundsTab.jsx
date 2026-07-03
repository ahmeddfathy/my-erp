import React from 'react';
import { RefreshCw, DollarSign } from 'lucide-react';
import StatCard from '../../../components/StatCard';

const RefundsTab = ({
  allPendingRefunds,
  allPaidRefunds,
  refundsSubTab,
  setRefundsSubTab,
  canRecordCollection,
  openRefundModal,
}) => {
  const typeBadge = (type) => type === 'return'
    ? { label: 'استرجاع', bg: '#fef3c7', color: '#d97706' }
    : { label: 'استبدال', bg: '#dbeafe', color: '#1d4ed8' };

  const pendingTotal = allPendingRefunds.reduce((s, r) => s + r._amount, 0);
  const paidTotal = allPaidRefunds.reduce((s, r) => s + r._amount, 0);

  return (
    <div>
      <div className="stats-grid" style={{ marginBottom: '20px' }}>
        <StatCard label="ينتظر الاستلام" value={allPendingRefunds.length} color="#dc2626" icon={<RefreshCw size={22} />} />
        <StatCard label="إجمالي معلق" value={`${pendingTotal.toLocaleString('en-US')} EGP`} color="#dc2626" icon={<DollarSign size={22} />} />
        <StatCard label="استلم فعلاً (الفترة)" value={allPaidRefunds.length} color="#16a34a" icon={<RefreshCw size={22} />} />
        <StatCard label="إجمالي مُصرف (الفترة)" value={`${paidTotal.toLocaleString('en-US')} EGP`} color="#16a34a" icon={<DollarSign size={22} />} />
      </div>

      <div style={{ display: 'flex', gap: '4px', marginBottom: '16px', backgroundColor: '#f8fafc', padding: '4px', borderRadius: '10px', width: 'fit-content', border: '1px solid #e2e8f0' }}>
        {[
          { id: 'pending', label: `لم يستلم بعد${allPendingRefunds.length > 0 ? ` (${allPendingRefunds.length})` : ''}`, danger: allPendingRefunds.length > 0 },
          { id: 'history', label: `استلم فعلاً${allPaidRefunds.length > 0 ? ` (${allPaidRefunds.length})` : ''}`, danger: false },
        ].map(st => (
          <button
            key={st.id}
            onClick={() => setRefundsSubTab(st.id)}
            style={{
              padding: '8px 20px',
              borderRadius: '7px',
              border: 'none',
              cursor: 'pointer',
              fontWeight: refundsSubTab === st.id ? 700 : 500,
              fontSize: '13px',
              transition: 'all 0.15s',
              backgroundColor: refundsSubTab === st.id ? (st.danger ? '#dc2626' : '#16a34a') : 'transparent',
              color: refundsSubTab === st.id ? '#fff' : (st.danger ? '#dc2626' : '#64748b'),
            }}
          >
            {st.label}
          </button>
        ))}
      </div>

      {refundsSubTab === 'pending' && (
        <div style={{ overflowX: 'auto', borderRadius: '12px', border: '1px solid #fecaca' }}>
          {allPendingRefunds.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '48px', color: '#94a3b8', fontSize: '13px' }}>
              <RefreshCw size={36} style={{ opacity: 0.2, display: 'block', margin: '0 auto 10px' }} />
              كل العملاء استلموا مستحقاتهم ✓
            </div>
          ) : (
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr style={{ background: 'linear-gradient(135deg,#dc2626,#ef4444)' }}>
                  {['العميل','رقم الهاتف','الأوردر','النوع','المبلغ المسترد','استُلم بالمخزن','السبب','تسجيل الصرف'].map((h, i) => (
                    <th key={i} style={{ padding: '11px 12px', textAlign: 'right', fontSize: '12px', fontWeight: 700, color: '#fff', whiteSpace: 'nowrap' }}>{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {allPendingRefunds.map((item, idx) => {
                  const badge = typeBadge(item._refundType);
                  return (
                    <tr key={`pend-${item._refundType}-${item.id}`} style={{ backgroundColor: idx % 2 === 0 ? '#fff' : '#fff5f5', borderBottom: '1px solid #fef2f2' }}>
                      <td style={{ padding: '11px 12px', fontWeight: 600, fontSize: '13px' }}>{item.order?.customer_name || '—'}</td>
                      <td style={{ padding: '11px 12px', fontSize: '12px', color: '#64748b', fontFamily: 'monospace' }}>{item.order?.customer_phone || '—'}</td>
                      <td style={{ padding: '11px 12px' }}>
                        <span style={{ fontFamily: 'var(--font-mono)', fontWeight: 700, color: '#4338ca', background: '#eef2ff', padding: '3px 8px', borderRadius: '6px', fontSize: '13px' }}>{item.order?.order_number || `#${item.order_id}`}</span>
                      </td>
                      <td style={{ padding: '11px 12px' }}>
                        <span style={{ padding: '3px 10px', borderRadius: '6px', fontSize: '12px', fontWeight: 700, backgroundColor: badge.bg, color: badge.color }}>{badge.label}</span>
                      </td>
                      <td style={{ padding: '11px 12px', fontWeight: 800, color: '#dc2626', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>{item._amount.toLocaleString('en-US')} EGP</td>
                      <td style={{ padding: '11px 12px', fontSize: '12px', color: '#64748b' }}>
                        {item.warehouse_received_at ? new Date(item.warehouse_received_at).toLocaleDateString('ar-EG', { day: 'numeric', month: 'short', year: 'numeric' }) : '—'}
                      </td>
                      <td style={{ padding: '11px 12px', fontSize: '12px', color: '#475569', maxWidth: '140px' }}>{item.reason || item.reason_category || '—'}</td>
                      <td style={{ padding: '11px 12px', textAlign: 'center' }}>
                        {canRecordCollection ? (
                          <button className="btn" style={{ padding: '6px 14px', fontSize: '12px', backgroundColor: '#16a34a', whiteSpace: 'nowrap' }} onClick={() => openRefundModal(item)}>
                            تسجيل الصرف
                          </button>
                        ) : <span style={{ fontSize: '11px', color: '#94a3b8' }}>—</span>}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
              <tfoot>
                <tr style={{ backgroundColor: '#fff5f5', borderTop: '2px solid #fecaca' }}>
                  <td colSpan={4} style={{ padding: '10px 12px', fontWeight: 700, color: '#b91c1c' }}>الإجمالي المعلق ({allPendingRefunds.length} عميل)</td>
                  <td style={{ padding: '10px 12px', fontWeight: 800, color: '#dc2626', fontFamily: 'monospace' }}>{pendingTotal.toLocaleString('en-US')} EGP</td>
                  <td colSpan={3} />
                </tr>
              </tfoot>
            </table>
          )}
        </div>
      )}

      {refundsSubTab === 'history' && (
        <div style={{ overflowX: 'auto', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
          {allPaidRefunds.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '48px', color: '#94a3b8', fontSize: '13px' }}>لا توجد مبالغ مصروفة في هذه الفترة</div>
          ) : (
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr style={{ background: 'linear-gradient(135deg,#16a34a,#22c55e)' }}>
                  {['تاريخ الاستلام','العميل','رقم الهاتف','الأوردر','النوع','المبلغ','خرج من محفظة','اعتمد بواسطة'].map((h, i) => (
                    <th key={i} style={{ padding: '11px 12px', textAlign: 'right', fontSize: '12px', fontWeight: 700, color: '#fff', whiteSpace: 'nowrap' }}>{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {allPaidRefunds.map((item, idx) => {
                  const badge = typeBadge(item._refundType);
                  const approver = item.refund_approver || item.refundApprover;
                  return (
                    <tr key={`paid-${item._refundType}-${item.id}`} style={{ backgroundColor: idx % 2 === 0 ? '#fff' : '#fafafa', borderBottom: '1px solid #f1f5f9' }}>
                      <td style={{ padding: '11px 12px', fontSize: '12px', color: '#64748b', whiteSpace: 'nowrap' }}>{item._paidAt ? new Date(item._paidAt).toLocaleDateString('ar-EG', { day: 'numeric', month: 'short', year: 'numeric' }) : '—'}</td>
                      <td style={{ padding: '11px 12px', fontWeight: 600, fontSize: '13px' }}>{item.order?.customer_name || '—'}</td>
                      <td style={{ padding: '11px 12px', fontSize: '12px', color: '#64748b', fontFamily: 'monospace' }}>{item.order?.customer_phone || '—'}</td>
                      <td style={{ padding: '11px 12px' }}>
                        <span style={{ fontFamily: 'var(--font-mono)', fontWeight: 700, color: '#4338ca', background: '#eef2ff', padding: '3px 8px', borderRadius: '6px', fontSize: '13px' }}>{item.order?.order_number || `#${item.order_id}`}</span>
                      </td>
                      <td style={{ padding: '11px 12px' }}>
                        <span style={{ padding: '3px 10px', borderRadius: '6px', fontSize: '12px', fontWeight: 700, backgroundColor: badge.bg, color: badge.color }}>{badge.label}</span>
                      </td>
                      <td style={{ padding: '11px 12px', fontWeight: 700, color: '#16a34a', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>{item._amount.toLocaleString('en-US')} EGP</td>
                      <td style={{ padding: '11px 12px', fontSize: '12px' }}>
                        {item.cash_account?.name
                          ? <span style={{ color: '#0f766e', backgroundColor: '#f0fdfa', padding: '3px 8px', borderRadius: '6px', border: '1px solid #ccfbf1' }}>{item.cash_account.name}</span>
                          : <span style={{ color: '#94a3b8' }}>—</span>}
                      </td>
                      <td style={{ padding: '11px 12px', fontSize: '12px', color: '#64748b' }}>{approver?.name || '—'}</td>
                    </tr>
                  );
                })}
              </tbody>
              <tfoot>
                <tr style={{ backgroundColor: '#f8fafc', borderTop: '2px solid #e2e8f0' }}>
                  <td colSpan={5} style={{ padding: '10px 12px', fontWeight: 700, color: '#334155' }}>الإجمالي ({allPaidRefunds.length} عميل)</td>
                  <td style={{ padding: '10px 12px', fontWeight: 800, color: '#16a34a', fontFamily: 'monospace' }}>{paidTotal.toLocaleString('en-US')} EGP</td>
                  <td colSpan={2} />
                </tr>
              </tfoot>
            </table>
          )}
        </div>
      )}
    </div>
  );
};

export default RefundsTab;
