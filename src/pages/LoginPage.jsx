import React, { useState, useEffect } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import './AuthForm.css';

const LoginPage = () => {
  const [formData, setFormData] = useState({ email: '', password: '' });
  const [errors, setErrors] = useState({});
  const { login, loading, error: authError, user } = useAuth();
  const navigate = useNavigate();

  // Redirect if user is already logged in
  useEffect(() => {
    if (user) {
      navigate('/dashboard');
    }
  }, [user, navigate]);

  const validate = () => {
    const newErrors = {};
    if (!formData.email) newErrors.email = 'Email is required.';
    else if (!/\S+@\S+\.\S+/.test(formData.email)) newErrors.email = 'Email address is invalid.';
    if (!formData.password) newErrors.password = 'Password is required.';
    return newErrors;
  };

  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.id]: e.target.value });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const validationErrors = validate();
    setErrors(validationErrors);

    if (Object.keys(validationErrors).length === 0) {
      try {
        await login(formData.email, formData.password);
      } catch {
        // The authentication error is displayed from AuthContext.
      }
    }
  };

  return (
    <div className="auth-page">
      <div className="auth-form-container">
        <form className="auth-form" onSubmit={handleSubmit} noValidate>
          <h2 className="auth-title">Welcome Back!</h2>
          <p className="auth-subtitle">Log in to continue to REKINDLE.</p>
          
          {authError && <p className="error-message auth-error" role="alert">{authError}</p>}

          <div className="input-group">
            <label htmlFor="email">Email</label>
            <input 
              type="email" 
              id="email" 
              placeholder="Enter your email" 
              value={formData.email}
              onChange={handleChange}
              className={errors.email ? 'is-invalid' : ''}
              disabled={loading}
            />
            {errors.email && <p className="error-message">{errors.email}</p>}
          </div>
          
          <div className="input-group">
            <label htmlFor="password">Password</label>
            <input 
              type="password" 
              id="password" 
              placeholder="Enter your password" 
              value={formData.password}
              onChange={handleChange}
              className={errors.password ? 'is-invalid' : ''}
              disabled={loading}
            />
            {errors.password && <p className="error-message">{errors.password}</p>}
          </div>
          
          <div className="auth-options">
            <a href="#" className="forgot-password">Forgot Password?</a>
          </div>
          
          <button type="submit" className="btn btn-primary auth-button" disabled={loading}>
            {loading ? 'Logging in...' : 'Login'}
          </button>
          
          <p className="auth-redirect">
            Don't have an account? <Link to="/register">Register here</Link>
          </p>
        </form>
      </div>
    </div>
  );
};

export default LoginPage;