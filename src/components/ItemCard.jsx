import React from 'react';
import { Link } from 'react-router-dom';
import './ItemCard.css';

const ItemCard = ({ item }) => {
  return (
    <Link to={`/item/${item.id}`} className="item-card-link">
      <div className="item-card">
        <div className="item-image-container">
          {item.imageUrl && <img src={item.imageUrl} alt={item.title || item.name} className="item-image" />}
          <span className="item-availability">{item.availability || 'Available'}</span>
        </div>
        <div className="item-info">
          <h3 className="item-title">{item.title || item.name}</h3>
          <p className="item-category">{item.category}</p>
          <p className="item-description">{item.description}</p>
          <div className="item-footer">
            <span className="item-condition">{item.condition}</span>
            <span className="btn btn-secondary btn-sm">View Details</span>
          </div>
        </div>
      </div>
    </Link>
  );
};

export default ItemCard;