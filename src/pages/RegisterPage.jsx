import React, { useState, useEffect } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import './AuthForm.css';

const RegisterPage = () => {
  const [formData, setFormData] = useState({
    fullName: '',
    email: '',
    password: '',
    confirmPassword: '',
  });
  const [errors, setErrors] = useState({});
  const { register, loading, error: authError, user } = useAuth();
  const navigate = useNavigate();

  // Redirect if user is already logged in
  useEffect(() => {
    if (user) {
      navigate('/dashboard');
    }
  }, [user, navigate]);

  const validate = () => {
    const newErrors = {};
    if (!formData.fullName) newErrors.fullName = 'Full name is required.';
    if (!formData.email) newErrors.email = 'Email is required.';
    else if (!/\S+@\S+\.\S+/.test(formData.email)) newErrors.email = 'Email address is invalid.';
    if (!formData.password) newErrors.password = 'Password is required.';
    else if (formData.password.length < 8 || new TextEncoder().encode(formData.password).length > 72) {
      newErrors.password = 'Password must be between 8 and 72 characters.';
    }
    if (formData.password !== formData.confirmPassword) newErrors.confirmPassword = 'Passwords do not match.';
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
        await register(formData.fullName, formData.email, formData.password);
      } catch (error) {
        setErrors(error.errors || {});
      }
    }
  };

  return (
    <div className="auth-page">
      <div className="auth-form-container">
        <form className="auth-form" onSubmit={handleSubmit} noValidate>
          <h2 className="auth-title">Create Your Account</h2>
          <p className="auth-subtitle">Join the REKINDLE community today.</p>
          <p className="auth-subtitle">HCDC student accounts use an @hcdc.edu.ph email. Other valid emails are registered as community accounts.</p>

          {authError && <p className="error-message auth-error" role="alert">{authError}</p>}
          
          <div className="input-group">
            <label htmlFor="fullName">Full Name</label>
            <input 
              type="text" 
              id="fullName" 
              placeholder="Enter your full name" 
              value={formData.fullName}
              onChange={handleChange}
              className={errors.fullName ? 'is-invalid' : ''}
              disabled={loading}
            />
            {errors.fullName && <p className="error-message">{errors.fullName}</p>}
          </div>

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
              placeholder="Create a password (8-72 characters)"
              value={formData.password}
              onChange={handleChange}
              className={errors.password ? 'is-invalid' : ''}
              disabled={loading}
            />
            {errors.password && <p className="error-message">{errors.password}</p>}
          </div>

          <div className="input-group">
            <label htmlFor="confirmPassword">Confirm Password</label>
            <input 
              type="password" 
              id="confirmPassword" 
              placeholder="Confirm your password" 
              value={formData.confirmPassword}
              onChange={handleChange}
              className={errors.confirmPassword ? 'is-invalid' : ''}
              disabled={loading}
            />
            {errors.confirmPassword && <p className="error-message">{errors.confirmPassword}</p>}
          </div>
          
          <button type="submit" className="btn btn-primary auth-button" disabled={loading}>
            {loading ? 'Creating Account...' : 'Create Account'}
          </button>
          
          <p className="auth-redirect">
            Already have an account? <Link to="/login">Login here</Link>
          </p>
        </form>
      </div>
    </div>
  );
};

export default RegisterPage;