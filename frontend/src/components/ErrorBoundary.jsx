import React from 'react';
import { AlertTriangle } from 'lucide-react';

class ErrorBoundary extends React.Component {
  constructor(props) {
    super(props);
    this.state = { hasError: false, error: null, errorInfo: null };
    this.handleReset = this.handleReset.bind(this);
  }

  static getDerivedStateFromError(error) {
    return { hasError: true, error };
  }

  componentDidCatch(error, errorInfo) {
    this.setState({ errorInfo });
    // PHASE 5 FIX: Only log in development, not production
    if (import.meta.env.DEV) {
      console.error('ErrorBoundary caught:', error, errorInfo);
    }
  }

  // PHASE 5 FIX: Allow resetting without full page reload
  handleReset() {
    this.setState({ hasError: false, error: null, errorInfo: null });
  }

  render() {
    if (this.state.hasError) {
      return (
        <div style={{
          padding: '32px',
          backgroundColor: '#FEF2F2',
          border: '1px solid #FECACA',
          borderRadius: '12px',
          display: 'flex',
          flexDirection: 'column',
          gap: '16px',
          alignItems: 'center',
          textAlign: 'center',
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px', justifyContent: 'center' }}>
            <AlertTriangle size={24} color="#DC2626" strokeWidth={2} />
            <h2 style={{ margin: 0, color: '#DC2626', fontSize: '18px', fontWeight: 700 }}>
              حدث خطأ غير متوقع
            </h2>
          </div>
          <p style={{ margin: 0, color: '#991B1B', fontSize: '14px' }}>
            {this.state.error?.message || 'حدث خطأ في تحميل هذا القسم'}
          </p>
          <div style={{ display: 'flex', gap: '12px' }}>
            {/* PHASE 5 FIX: Try reset first (no reload), fall back to reload */}
            <button
              onClick={this.handleReset}
              style={{
                padding: '10px 20px',
                backgroundColor: '#6B7280',
                color: '#fff',
                border: 'none',
                borderRadius: '8px',
                cursor: 'pointer',
                fontWeight: 600,
                fontSize: '14px',
              }}
            >
              إعادة المحاولة
            </button>
            <button
              onClick={() => window.location.reload()}
              style={{
                padding: '10px 20px',
                backgroundColor: '#DC2626',
                color: '#fff',
                border: 'none',
                borderRadius: '8px',
                cursor: 'pointer',
                fontWeight: 600,
                fontSize: '14px',
              }}
            >
              إعادة تحميل الصفحة
            </button>
          </div>
          {import.meta.env.DEV && (
            <details style={{ marginTop: '16px', width: '100%', textAlign: 'left' }}>
              <summary style={{ cursor: 'pointer', color: '#991B1B', fontWeight: 600 }}>
                تفاصيل الخطأ (للمطورين فقط)
              </summary>
              <pre style={{
                backgroundColor: '#fff',
                padding: '12px',
                borderRadius: '6px',
                overflow: 'auto',
                fontSize: '12px',
                marginTop: '8px',
                color: '#666',
              }}>
                {this.state.error?.toString()}
                {'\n\n'}
                {this.state.errorInfo?.componentStack}
              </pre>
            </details>
          )}
        </div>
      );
    }

    return this.props.children;
  }
}

export default ErrorBoundary;
