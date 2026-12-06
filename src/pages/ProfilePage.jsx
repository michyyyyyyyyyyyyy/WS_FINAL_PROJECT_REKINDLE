import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { ProfileSkeleton } from '../components/Skeletons';
import './AuthForm.css';

const emptyPasswords = {
  currentPassword: '',
  newPassword: '',
  confirmPassword: '',
};

const ProfilePage = () => {
  const { user, loading, refreshProfile, updateProfile } = useAuth();
  const navigate = useNavigate();
  const [formData, setFormData] = useState({
    fullName: '',
    email: '',
    ...emptyPasswords,
  });
  const [errors, setErrors] = useState({});
  const [pageError, setPageError] = useState('');
  const [success, setSuccess] = useState('');
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    if (loading) return;
    if (!user) {
      navigate('/login');
      return;
    }

    setFormData((current) => ({ ...current, fullName: user.fullName, email: user.email }));
    refreshProfile()
      .then((profile) => {
        setFormData((current) => ({ ...current, fullName: profile.fullName, email: profile.email }));
      })
      .catch((error) => setPageError(error.message));
  }, [loading, user?.id, navigate, refreshProfile]);

  const handleChange = (event) => {
    setFormData((current) => ({ ...current, [event.target.name]: event.target.value }));
    setErrors((current) => ({ ...current, [event.target.name]: undefined }));
    setSuccess('');
  };

  const handleSubmit = async (event) => {
    event.preventDefault();
    setErrors({});
    setPageError('');
    setSuccess('');
    setSaving(true);
    try {
      const updatedUser = await updateProfile(formData);
      setFormData({
        fullName: updatedUser.fullName,
        email: updatedUser.email,
        ...emptyPasswords,
      });
      setSuccess('Your profile has been updated.');
    } catch (error) {
      setPageError(error.message);
      setErrors(error.errors || {});
    } finally {
      setSaving(false);
    }
  };

  if (loading || !user) {
    return <ProfileSkeleton />;
  }

  return (
    <div className="auth-page">
      <div className="auth-form-container">
        <form className="auth-form" onSubmit={handleSubmit} noValidate>
          <h1 className="auth-title">My Profile</h1>
          <p className="auth-subtitle">Manage your REKINDLE account details.</p>

          <p className="profile-account-type">
            Account type: <strong>{user.type === 'Student' ? 'HCDC Student' : 'Community Member'}</strong>
          </p>
          <p className="auth-subtitle">Your account type is fixed at registration and cannot be changed here.</p>

          {pageError && <p className="error-message auth-error" role="alert">{pageError}</p>}
          {success && <p className="profile-success" role="status">{success}</p>}

          <div className="input-group">
            <label htmlFor="fullName">Full Name</label>
            <input
              type="text"
              id="fullName"
              name="fullName"
              maxLength={150}
              autoComplete="name"
              value={formData.fullName}
              onChange={handleChange}
              className={errors.fullName ? 'is-invalid' : ''}
              disabled={saving}
            />
            {errors.fullName && <p className="error-message">{errors.fullName}</p>}
          </div>

          <div className="input-group">
            <label htmlFor="email">Email</label>
            <input
              type="email"
              id="email"
              name="email"
              maxLength={255}
              autoComplete="email"
              value={formData.email}
              onChange={handleChange}
              className={errors.email ? 'is-invalid' : ''}
              disabled={saving}
            />
            {errors.email && <p className="error-message">{errors.email}</p>}
          </div>

          <h2 className="profile-password-title">Change password (optional)</h2>
          <p className="auth-subtitle">Enter your current password to change your email or password.</p>

          <div className="input-group">
            <label htmlFor="currentPassword">Current Password</label>
            <input
              type="password"
              id="currentPassword"
              name="currentPassword"
              autoComplete="current-password"
              value={formData.currentPassword}
              onChange={handleChange}
              className={errors.currentPassword ? 'is-invalid' : ''}
              disabled={saving}
            />
            {errors.currentPassword && <p className="error-message">{errors.currentPassword}</p>}
          </div>

          <div className="input-group">
            <label htmlFor="newPassword">New Password</label>
            <input
              type="password"
              id="newPassword"
              name="newPassword"
              autoComplete="new-password"
              minLength={8}
              maxLength={72}
              placeholder="8-72 characters"
              value={formData.newPassword}
              onChange={handleChange}
              className={errors.newPassword ? 'is-invalid' : ''}
              disabled={saving}
            />
            {errors.newPassword && <p className="error-message">{errors.newPassword}</p>}
          </div>

          <div className="input-group">
            <label htmlFor="confirmPassword">Confirm New Password</label>
            <input
              type="password"
              id="confirmPassword"
              name="confirmPassword"
              autoComplete="new-password"
              value={formData.confirmPassword}
              onChange={handleChange}
              className={errors.confirmPassword ? 'is-invalid' : ''}
              disabled={saving}
            />
            {errors.confirmPassword && <p className="error-message">{errors.confirmPassword}</p>}
          </div>

          <button type="submit" className="btn btn-primary auth-button" disabled={saving}>
            {saving ? 'Saving...' : 'Save Profile'}
          </button>
        </form>
      </div>
    </div>
  );
};

export default ProfilePage;
