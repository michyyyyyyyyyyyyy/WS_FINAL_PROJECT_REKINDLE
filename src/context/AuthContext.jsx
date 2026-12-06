import React, { createContext, useState, useContext, useEffect, useCallback } from 'react';
import { apiRequest } from '../api';

const AuthContext = createContext(null);

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    let active = true;
    apiRequest('/api/auth/session.php')
      .then(({ user: sessionUser }) => {
        if (active) setUser(sessionUser);
      })
      .catch((err) => {
        if (active) setError(err.message);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => { active = false; };
  }, []);

  const login = async (email, password) => {
    setLoading(true);
    setError(null);
    try {
      const { user: loggedInUser } = await apiRequest('/api/auth/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
      });
      setUser(loggedInUser);
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const register = async (fullName, email, password) => {
    setLoading(true);
    setError(null);
    try {
      const { user: registeredUser } = await apiRequest('/api/auth/register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ fullName, email, password }),
      });
      setUser(registeredUser);
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const logout = async () => {
    setLoading(true);
    setError(null);
    try {
      await apiRequest('/api/auth/logout.php', { method: 'POST' });
      setUser(null);
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const refreshProfile = useCallback(async () => {
    const { user: profile } = await apiRequest('/api/auth/profile.php');
    setUser(profile);
    return profile;
  }, []);

  const updateProfile = useCallback(async (profile) => {
    setError(null);
    const { user: updatedUser } = await apiRequest('/api/auth/profile.php', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(profile),
    });
    setUser(updatedUser);
    return updatedUser;
  }, []);

  const value = { user, loading, error, login, register, logout, refreshProfile, updateProfile };

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  return useContext(AuthContext);
};