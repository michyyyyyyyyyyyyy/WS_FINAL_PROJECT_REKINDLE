import React from 'react';
import { Link } from 'react-router-dom';
import './FeaturedItems.css';

const FeaturedItems = () => {
  const items = [
    {
      title: 'Books & supplies',
      description: 'Textbooks, notebooks, and the essentials of campus life.',
      image: 'https://images.unsplash.com/photo-14565130808-af5307749ee6?auto=format&fit=crop&w=800&q=80',
    },
    {
      title: 'Clothing',
      description: 'Pre-loved pieces ready for a new chapter.',
      image: 'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?auto=format&fit=crop&w=800&q=80',
    },
    {
      title: 'Electronics',
      description: 'Gently used gadgets, chargers, and study tools.',
      image: 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=800&q=80',
    },
    {
      title: 'Home & living',
      description: 'Kitchenware, décor, and comforts for a new space.',
      image: 'https://images.unsplash.com/photo-1556912173-3bb406ef7e77?auto=format&fit=crop&w=800&q=80',
    },
  ];

  return (
    <section className="featured-items-section">
      <div className="container">
        <div className="section-header">
          <p className="kicker">The atelier</p>
          <h2 className="section-title">What you can share</h2>
          <p className="section-subtitle">
            Four refined collections, each waiting for its next keeper.
          </p>
        </div>
        <div className="category-grid">
          {items.map((item) => (
            <Link to="/items" className="category-card" key={item.title}>
              <div className="category-image">
                <img src={item.image} alt={item.title} />
              </div>
              <div className="category-copy">
                <h3>{item.title}</h3>
                <p>{item.description}</p>
                <span>Browse →</span>
              </div>
            </Link>
          ))}
        </div>
      </div>
    </section>
  );
};

export default FeaturedItems;
