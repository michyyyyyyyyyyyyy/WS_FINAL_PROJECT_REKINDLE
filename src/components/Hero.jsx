import React from 'react';
import { Link } from 'react-router-dom';
import './Hero.css';

const Hero = () => {
  return (
    <section className="hero-section">
      <div className="container hero-container">
        <div className="hero-content">
          <p className="kicker">Holy Cross of Davao College</p>
          <h1 className="hero-title">
            Share more.
            <em>Waste less.</em>
            <span>Live with intention.</span>
          </h1>
          <p className="hero-subtitle">
            REKINDLE is a refined community marketplace for giving, receiving, and renewing pre-loved treasures across campus and beyond.
          </p>
          <div className="hero-buttons">
            <Link to="/items" className="btn btn-primary">Explore collection</Link>
            <Link to="/add-item" className="btn btn-secondary">Offer an item</Link>
          </div>
        </div>
        <div className="hero-gallery">
          <div className="hero-frame hero-frame-main">
            <img
              src="https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=900&q=80"
              alt="Community gathered together"
            />
          </div>
          <div className="hero-frame hero-frame-side">
            <img
              src="https://images.unsplash.com/photo-1513475382585-d06e58bcb0e0?auto=format&fit=crop&w=600&q=80"
              alt="Stack of books ready to share"
            />
            <div className="hero-caption">
              <strong>A quieter kind of luxury</strong>
              <span>Give objects a second life.</span>
            </div>
          </div>
        </div>
      </div>

      <div className="container">
        <div className="features-banner">
          <div className="feature">
            <span className="feature-index">01</span>
            <h3>Find</h3>
            <p>Discover useful items shared by the community.</p>
          </div>
          <div className="feature">
            <span className="feature-index">02</span>
            <h3>Give</h3>
            <p>Offer what you no longer need with care.</p>
          </div>
          <div className="feature">
            <span className="feature-index">03</span>
            <h3>Belong</h3>
            <p>Connect students and neighbors with purpose.</p>
          </div>
          <div className="feature">
            <span className="feature-index">04</span>
            <h3>Sustain</h3>
            <p>Reduce waste through elegant reuse.</p>
          </div>
        </div>
      </div>
    </section>
  );
};

export default Hero;
