import React from 'react';
import { Link } from 'react-router-dom';
import { dummyItems } from '../dummy-data';
import ItemCard from './ItemCard';
import '../pages/Dashboard.css'; // This path is correct

const CommunityDashboard = ({ user }) => {
  // For now, we'll just show items shared by the user "John Smith"
  const myItems = dummyItems.filter(item => item.owner === 'John Smith');

  return (
    <>
      <div className="dashboard-header">
        <h1>Community Dashboard</h1>
        <p>Welcome, {user.fullName}! Thank you for being part of our community.</p>
      </div>
      <div className="dashboard-section">
        <h2>Your Shared Items</h2>
        {myItems.length > 0 ? (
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