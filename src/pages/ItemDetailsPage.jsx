import React from 'react';
import { useParams, Link } from 'react-router-dom';
import { items } from '../dummy-data';
import { useAuth } from '../context/AuthContext';
import './ItemDetailsPage.css';

const ItemDetailsPage = () => {
  const { itemId } = useParams();
  const { user } = useAuth();
  const item = items.find((i) => i.id === parseInt(itemId));

  if (!item) {
    return (
      <div className="item-details-page">
        <div className="container">
          <h2>Item not found</h2>
          <Link to="/items">Back to list</Link>
        </div>
      </div>
    );
  }

  const isOwner = user && user.name === item.owner;

  return (
    <div className="item-details-page">
      <div className="container">
        <Link to="/items" className="back-to-list-btn">← Back to List</Link>
        <div className="item-details-card">
          <div className="item-details-content">
            <div className="item-details-header">
              <h1 className="item-details-name">{item.name}</h1>
              <span className="item-details-status">Available</span>
            </div>
            <div className="item-details-info">
              <p><strong>Category:</strong> {item.category}</p>
              <p><strong>Shared by:</strong> {item.owner}</p>
              <p><strong>Condition:</strong> {item.condition}</p>
            </div>
            <p className="item-details-description">{item.description}</p>
            <div className="item-details-actions">
              {isOwner ? (
                <Link to={`/edit-item/${item.id}`} className="btn btn-secondary">EDIT ITEM</Link>
              ) : (
                <button className="btn btn-primary">REQUEST THIS ITEM</button>
              )}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default ItemDetailsPage;