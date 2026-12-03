import React from 'react';
import { Link } from 'react-router-dom';
import './HowItWorks.css';

const HowItWorks = () => {
  return (
    <section className="how-it-works-section">
      <div className="container how-it-works-container">
        <div className="how-it-works-content">
          <p className="kicker">The ritual</p>
          <h2 className="section-title">Join, share, and belong.</h2>
          <p className="section-subtitle">
            A graceful way to pass on what still has life in it — and find what you need from people who already care.
          </p>
          <div className="steps">
            <div className="step">
              <div className="step-icon">01</div>
              <div className="step-text">
                <h3>Stronger together</h3>
                <p>A campus circle built on generosity, not excess.</p>
              </div>
            </div>
            <div className="step">
              <div className="step-icon">02</div>
              <div className="step-text">
                <h3>Share with intention</h3>
                <p>Exchange objects, stories, and a quieter kind of abundance.</p>
              </div>
            </div>
          </div>
          <Link to="/register" className="btn btn-primary">Become a member</Link>
        </div>
        <div className="how-it-works-visual">
          <div className="visual-card">
            <img
              src="https://images.unsplash.com/photo-1469571486292-0ba58a3f068b?auto=format&fit=crop&w=900&q=80"
              alt="Hands exchanging a gift"
            />
            <div className="visual-card-content">
              <h4>Create a lasting impression</h4>
              <p>Every listing is a small act of hospitality for the next student who needs it.</p>
              <Link to="/add-item" className="get-started-link">Begin sharing →</Link>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
};

export default HowItWorks;
