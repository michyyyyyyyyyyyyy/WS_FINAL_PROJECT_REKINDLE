import React from 'react';
import './Skeletons.css';

const SkeletonBlock = ({ className = '' }) => (
  <span className={`skeleton-block ${className}`} aria-hidden="true" />
);

export const ItemGridSkeleton = ({ count = 6, label = 'Loading items' }) => (
  <div className="skeleton-grid" role="status" aria-label={label} aria-busy="true">
    {Array.from({ length: count }, (_, index) => (
      <article className="skeleton-item-card" aria-hidden="true" key={index}>
        <SkeletonBlock className="skeleton-item-image" />
        <div className="skeleton-item-content">
          <SkeletonBlock className="skeleton-item-title" />
          <SkeletonBlock className="skeleton-item-category" />
          <SkeletonBlock className="skeleton-item-line" />
          <SkeletonBlock className="skeleton-item-line skeleton-item-line-short" />
          <div className="skeleton-item-footer">
            <SkeletonBlock className="skeleton-item-condition" />
            <SkeletonBlock className="skeleton-item-button" />
          </div>
        </div>
      </article>
    ))}
  </div>
);

export const ItemDetailsSkeleton = () => (
  <div className="container skeleton-details" role="status" aria-label="Loading item details" aria-busy="true">
    <SkeletonBlock className="skeleton-detail-back" />
    <div className="skeleton-detail-card" aria-hidden="true">
      <div className="skeleton-detail-heading">
        <SkeletonBlock className="skeleton-detail-title" />
        <SkeletonBlock className="skeleton-detail-status" />
      </div>
      <SkeletonBlock className="skeleton-detail-line" />
      <SkeletonBlock className="skeleton-detail-line skeleton-detail-line-short" />
      <SkeletonBlock className="skeleton-detail-image" />
      <SkeletonBlock className="skeleton-detail-description" />
      <SkeletonBlock className="skeleton-detail-description skeleton-detail-description-short" />
      <div className="skeleton-detail-actions">
        <SkeletonBlock className="skeleton-detail-button" />
        <SkeletonBlock className="skeleton-detail-button" />
      </div>
    </div>
  </div>
);

export const ItemFormSkeleton = () => (
  <div className="add-item-form skeleton-form" role="status" aria-label="Loading item form" aria-busy="true">
    <SkeletonBlock className="skeleton-form-title" />
    <SkeletonBlock className="skeleton-form-subtitle" />
    <SkeletonBlock className="skeleton-form-label" />
    <SkeletonBlock className="skeleton-form-input" />
    <SkeletonBlock className="skeleton-form-label" />
    <SkeletonBlock className="skeleton-form-textarea" />
    <div className="skeleton-form-row">
      <div><SkeletonBlock className="skeleton-form-label" /><SkeletonBlock className="skeleton-form-input" /></div>
      <div><SkeletonBlock className="skeleton-form-label" /><SkeletonBlock className="skeleton-form-input" /></div>
    </div>
    <SkeletonBlock className="skeleton-form-label" />
    <SkeletonBlock className="skeleton-form-input" />
    <SkeletonBlock className="skeleton-form-button" />
  </div>
);

export const RequestHistorySkeleton = () => (
  <section className="dashboard-section skeleton-request-history" role="status" aria-label="Loading request history" aria-busy="true">
    <SkeletonBlock className="skeleton-history-title" />
    <div className="skeleton-history-columns" aria-hidden="true">
      {[0, 1].map((column) => (
        <div key={column}>
          <SkeletonBlock className="skeleton-history-heading" />
          {[0, 1].map((card) => (
            <div className="skeleton-request-card" key={card}>
              <SkeletonBlock className="skeleton-request-title" />
              <SkeletonBlock className="skeleton-request-line" />
              <SkeletonBlock className="skeleton-request-line skeleton-request-line-short" />
              <SkeletonBlock className="skeleton-request-action" />
            </div>
          ))}
        </div>
      ))}
    </div>
  </section>
);

export const ProfileSkeleton = () => (
  <div className="auth-page">
    <div className="auth-form-container skeleton-profile" role="status" aria-label="Loading profile" aria-busy="true">
      <SkeletonBlock className="skeleton-profile-title" />
      <SkeletonBlock className="skeleton-profile-subtitle" />
      <SkeletonBlock className="skeleton-profile-type" />
      {[0, 1, 2, 3, 4].map((field) => (
        <div className="skeleton-profile-field" key={field}>
          <SkeletonBlock className="skeleton-profile-label" />
          <SkeletonBlock className="skeleton-profile-input" />
        </div>
      ))}
      <SkeletonBlock className="skeleton-profile-button" />
    </div>
  </div>
);

export const DashboardSkeleton = () => (
  <div className="skeleton-dashboard" role="status" aria-label="Loading dashboard" aria-busy="true">
    <div className="skeleton-dashboard-header">
      <SkeletonBlock className="skeleton-dashboard-title" />
      <SkeletonBlock className="skeleton-dashboard-subtitle" />
    </div>
    <section className="dashboard-section" aria-hidden="true">
      <SkeletonBlock className="skeleton-dashboard-section-title" />
      <div className="skeleton-grid">
        {[0, 1, 2].map((card) => (
          <article className="skeleton-item-card" key={card}>
            <SkeletonBlock className="skeleton-item-image" />
            <div className="skeleton-item-content">
              <SkeletonBlock className="skeleton-item-title" />
              <SkeletonBlock className="skeleton-item-category" />
              <SkeletonBlock className="skeleton-item-line" />
              <SkeletonBlock className="skeleton-item-line skeleton-item-line-short" />
            </div>
          </article>
        ))}
      </div>
    </section>
  </div>
);
