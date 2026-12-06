import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { apiRequest, normalizeItem } from '../api';
import ItemCard from './ItemCard';
import { ItemGridSkeleton } from './Skeletons';
import '../pages/Dashboard.css';

const CommunityDashboard = ({ user }) => {
  const [myItems, setMyItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    apiRequest('/api/items/my-items.php')
      .then(({ items }) => setMyItems(items.map(normalizeItem)))
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false));
  }, []);

  return (
    <>
      <div className="dashboard-header">
        <h1>Community Dashboard</h1>
        <p>Welcome, {user.fullName}! Thank you for being part of our community.</p>
      </div>
      <div className="dashboard-section">
        <h2>Your Shared Items</h2>
        {loading ? (
          <ItemGridSkeleton count={3} label="Loading your items" />
        ) : error ? (
          <p className="no-items-message" role="alert">{error}</p>
        ) : myItems.length > 0 ? (
          <div className="dashboard-item-list">
            {myItems.map(item => <ItemCard key={item.id} item={item} />)}
          </div>
        ) : (
          <p className="no-items-message">You haven't shared any items yet. <Link to="/add-item">Share one today!</Link></p>
        )}
      </div>
    </>
  );
};

export default CommunityDashboard;