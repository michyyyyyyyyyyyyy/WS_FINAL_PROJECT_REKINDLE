import React, { useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import StudentDashboard from '../components/StudentDashboard';
import CommunityDashboard from '../components/CommunityDashboard';
import RequestHistory from '../components/RequestHistory';
import { DashboardSkeleton } from '../components/Skeletons';
import './Dashboard.css'; // This line is correct, the error was elsewhere. Let's ensure all files are correct.

const DashboardPage = () => {
  const { user, loading } = useAuth();
  const navigate = useNavigate();

  // If the user is not logged in after loading, redirect to login page
  useEffect(() => {
    if (!loading && !user) {
      navigate('/login');
    }
  }, [user, loading, navigate]);

  if (loading || !user) {
    return (
      <div className="dashboard-page">
        <div className="container">
          <DashboardSkeleton />
        </div>
      </div>
    );
  }

  return (
    <div className="dashboard-page">
      <div className="container">
        {user.type === 'Student' ? <StudentDashboard user={user} /> : <CommunityDashboard user={user} />}
        <RequestHistory />
      </div>
    </div>
  );
};

export default DashboardPage;