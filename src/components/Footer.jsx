import React from 'react';
import { Link } from 'react-router-dom';
import './Footer.css';

const Footer = () => {
  return (
    <footer className="footer">
      <div className="container footer-main">
        <div className="footer-about">
          <h3 className="footer-logo">REKINDLE</h3>
          <p>A campus atelier of sharing and sustainability at Holy Cross of Davao College.</p>
        </div>
        <div className="footer-links">
          <h4>Atelier</h4>
          <ul>
            <li><Link to="/">Home</Link></li>
            <li><Link to="/items">Browse items</Link></li>
            <li><Link to="/add-item">Share an item</Link></li>
            <li><Link to="/login">Login</Link></li>
            <li><Link to="/register">Register</Link></li>
          </ul>
        </div>
        <div className="footer-links">
          <h4>House notes</h4>
          <ul>
            <li><a href="#guide">Donation guide</a></li>
            <li><a href="#rules">Community rules</a></li>
            <li><a href="#faq">FAQs</a></li>
            <li><a href="#privacy">Privacy</a></li>
            <li><a href="#terms">Terms</a></li>
          </ul>
        </div>
        <div className="footer-contact">
          <h4>Visit</h4>
          <p>Holy Cross of Davao College</p>
          <p>Sta. Ana Ave, Poblacion District, Davao City</p>
          <p>Email: <a href="mailto:contact@rekindle.com">contact@rekindle.com</a></p>
        </div>
      </div>
      <div className="footer-bottom">
        <p>&copy; {new Date().getFullYear()} REKINDLE. Crafted for the HCDC community.</p>
      </div>
    </footer>
  );
};

export default Footer;
