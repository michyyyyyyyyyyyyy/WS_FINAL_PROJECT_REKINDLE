import React, { useState, useEffect } from 'react';
import { Link, NavLink, useLocation } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import './Header.css';

const Header = () => {
  const [isScrolled, setIsScrolled] = useState(false);
  const { user, logout, error } = useAuth();
  const { pathname } = useLocation();

  useEffect(() => {
    const handleScroll = () => {
      setIsScrolled(window.scrollY > 10);
    };
    window.addEventListener('scroll', handleScroll);
    return () => window.removeEventListener('scroll', handleScroll);
  }, []);

  return (
    <header className={`header ${isScrolled ? 'scrolled' : ''}`}>
      <div className="container header-container">
        {/* This now points to logo.png */}
        <Link to="/" className="logo">
          <img src="/logo.png" alt="Rekindle Logo" className="logo-img" />
        </Link>
        
        <nav className="header-nav">
          <NavLink to="/">HOME</NavLink>
          <NavLink to="/items">BROWSE ITEMS</NavLink>
          {user && <NavLink to="/add-item">ADD ITEM</NavLink>}
        </nav>

        <div className="header-actions">
          {user ? (
            <>
              <NavLink to="/profile" className="btn btn-secondary">MY PROFILE</NavLink>
              <NavLink to="/dashboard" className="btn btn-secondary">DASHBOARD</NavLink>
              <button onClick={() => logout().catch(() => {})} className="btn btn-primary">LOGOUT</button>
            </>
          ) : (
            <>
              <NavLink to="/login" className="btn btn-secondary">LOGIN</NavLink>
              <NavLink to="/register" className="btn btn-primary">REGISTER</NavLink>
            </>
          )}
        </div>
      </div>
      {error && pathname !== '/login' && pathname !== '/register' && (
        <p className="error-message" role="alert">{error}</p>
      )}
    </header>
  );
};

export default Header;