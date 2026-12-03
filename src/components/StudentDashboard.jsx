import React from 'react';
import { Link } from 'react-router-dom';
import { dummyItems } from '../dummy-data';
import ItemCard from './ItemCard';
import '../pages/Dashboard.css'; // This path is correct

const StudentDashboard = ({ user }) => {
  // For now, we'll just show all HCDC Only items as a demonstration
  const studentItems = dummyItems.filter(item => item.type === 'HCDC Only');

  return (
    <>
      <div className="dashboard-header">
        <h1>Student Dashboard</h1>
        <p>Welcome, {user.fullName}! Here you can manage your items and requests.</p>
      </div>
      <div className="dashboard-section">
        <h2>Items Exclusively for HCDC Students</h2>
        {studentItems.length > 0 ? (
          <div className="dashboard-item-list">
            {studentItems.map(item => <ItemCard key={item.id} item={item} />)}
          </div>
        ) : (
          <p className="no-items-message">No exclusive items available right now.</p>
        )}
      </div>
    </>
  );
};

export default StudentDashboard;