import { useState, useEffect, useRef } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from './AuthContext';
import { Package, Mail, Lock, Eye, EyeOff, Check, AlertCircle, Loader2 } from 'lucide-react';
import './LoginScreen.css';

const LoginScreen = () => {
  const { login }  = useAuth();
  const navigate   = useNavigate();
  const emailRef   = useRef(null);

  const [email,    setEmail]    = useState('');
  const [password, setPassword] = useState('');
  const [showPass, setShowPass] = useState(false);
  const [error,    setError]    = useState('');
  const [loading,  setLoading]  = useState(false);
  const [success,  setSuccess]  = useState(false);

  useEffect(() => {
    const t = setTimeout(() => emailRef.current?.focus(), 100);
    return () => clearTimeout(t);
  }, []);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      await login(email, password);
      setSuccess(true);
      setTimeout(() => navigate('/'), 800);
    } catch (err) {
      setError(
        err.response?.data?.message ||
        err.response?.data?.debug   ||
        'البريد أو كلمة المرور غير صحيحة. حاول مرة أخرى.'
      );
      setLoading(false);
    }
  };

  return (
    <div className="ls-root" dir="rtl">
      {/* Wave Decorations */}
      <div className="ls-wave ls-wave-1"></div>
      <div className="ls-wave ls-wave-2"></div>
      <div className="ls-wave ls-wave-3"></div>
      
      <main className="ls-card">
        <div className="ls-form-panel">
          <div className="ls-form-inner">
            <div className="ls-cart-icon" aria-hidden="true">
              <Package size={30} />
            </div>
            <h2 className="ls-form-title">تسجيل الدخول</h2>
            <p className="ls-form-sub">ادخل بياناتك للوصول للوحة التحكم</p>

            {error && (
              <div className="ls-error" role="alert">
                <AlertCircle size={16} strokeWidth={2} style={{ flexShrink: 0 }} />
                {error}
              </div>
            )}

            <form onSubmit={handleSubmit} noValidate>
              <div className="ls-field">
                <div className="ls-input-wrap">
                  <Mail size={20} strokeWidth={2} className="ls-input-icon" />
                  <input
                    ref={emailRef}
                    id="ls-email"
                    type="email"
                    className="ls-input"
                    value={email}
                    onChange={e => setEmail(e.target.value)}
                    placeholder="البريد الإلكتروني"
                    autoComplete="email"
                    required
                    disabled={loading || success}
                  />
                </div>
              </div>

              <div className="ls-field">
                <div className="ls-input-wrap">
                  <Lock size={20} strokeWidth={2} className="ls-input-icon" />
                  <input
                    id="ls-password"
                    type={showPass ? 'text' : 'password'}
                    className="ls-input"
                    value={password}
                    onChange={e => setPassword(e.target.value)}
                    placeholder="كلمة المرور"
                    autoComplete="current-password"
                    required
                    disabled={loading || success}
                  />
                  <button
                    type="button"
                    className="ls-eye-btn"
                    onClick={() => setShowPass(!showPass)}
                    aria-label={showPass ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور'}
                  >
                    {showPass ? <EyeOff size={18} strokeWidth={2} /> : <Eye size={18} strokeWidth={2} />}
                  </button>
                </div>
              </div>

              <button
                type="submit"
                className="ls-submit"
                disabled={loading || success || !email || !password}
              >
                {success ? (
                  <>
                    <Check size={18} strokeWidth={2.5} /> تم الدخول بنجاح
                  </>
                ) : loading ? (
                  <>
                    <Loader2 size={18} strokeWidth={2} className="ls-spin" /> جاري التحقق...
                  </>
                ) : (
                  'دخول'
                )}
              </button>
            </form>
          </div>
        </div>
      </main>
    </div>
  );
};

export default LoginScreen;
