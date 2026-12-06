import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { apiRequest, normalizeItem } from '../api';
import ItemCard from './ItemCard';
import { ItemGridSkeleton } from './Skeletons';
import '../pages/Dashboard.css';

const StudentDashboard = ({ user }) => {
  const [studentItems, setStudentItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    apiRequest('/api/items/list.php')
      .then(({ items }) => setStudentItems(items.filter(item => item.visibility_code === 'hcdc_students').map(normalizeItem)))
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false));
  }, []);

  return (
    <>
      <div className="dashboard-header">
        <h1>Student Dashboard</h1>
        <p>Welcome, {user.fullName}! Here you can manage your items and requests.</p>
      </div>
      <div className="dashboard-section">
        <h2>Items Exclusively for HCDC Students</h2>
        {loading ? (
          <ItemGridSkeleton count={3} />
        ) : error ? (
          <p className="no-items-message" role="alert">{error}</p>
        ) : studentItems.length > 0 ? (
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