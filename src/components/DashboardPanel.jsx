import React from 'react';
import './DashboardPanel.css';

const DashboardPanel = ({ title, children }) => {
  return (
    <section className="dashboard-panel">
      <h2 className="panel-title">{title}</h2>
      <div className="panel-content">
        {children}
      </div>
    </section>
  );
};

export default DashboardPanel;