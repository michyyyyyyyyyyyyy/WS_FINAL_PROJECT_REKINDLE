import React, { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { apiRequest, normalizeItem } from '../api';
import { useAuth } from '../context/AuthContext';
import { ItemDetailsSkeleton } from '../components/Skeletons';
import './ItemDetailsPage.css';

const ItemDetailsPage = () => {
  const { itemId } = useParams();
  const { user, loading: authLoading } = useAuth();
  const [item, setItem] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [requestError, setRequestError] = useState('');
  const [submittedRequest, setSubmittedRequest] = useState(null);
  const [requestingType, setRequestingType] = useState('');

  useEffect(() => {
    let active = true;
    setLoading(true);
    apiRequest(`/api/items/details.php?id=${encodeURIComponent(itemId)}`)
      .then(({ item: foundItem }) => {
        if (active) setItem(normalizeItem(foundItem));
      })
      .catch((err) => {
        if (active) setError(err.message);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => { active = false; };
  }, [itemId]);

  const submitRequest = async (requestType) => {
    setRequestingType(requestType);
    setRequestError('');
    try {
      const { request } = await apiRequest('/api/requests/create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ item_id: item.id, request_type: requestType }),
      });
      setSubmittedRequest(request);
    } catch (err) {
      setRequestError(err.message);
    } finally {
      setRequestingType('');
    }
  };

  if (loading) {
    return <div className="item-details-page"><ItemDetailsSkeleton /></div>;
  }

  if (!item) {
    return (
      <div className="item-details-page">
        <div className="container">
          <h2>{error ? 'Unable to load item' : 'Item not found'}</h2>
          {error && <p role="alert">{error}</p>}
          <Link to="/items">Back to list</Link>
        </div>
      </div>
    );
  }

  const isOwner = item.is_owner;

  return (
    <div className="item-details-page">
      <div className="container">
        <Link to="/items" className="back-to-list-btn">← Back to List</Link>
        <div className="item-details-card">
          <div className="item-details-content">
            <div className="item-details-header">
              <h1 className="item-details-name">{item.name}</h1>
              <span className="item-details-status">{item.availability}</span>
            </div>
            <div className="item-details-info">
              <p><strong>Category:</strong> {item.category}</p>
              <p><strong>Shared by:</strong> {item.owner}</p>
              <p><strong>Condition:</strong> {item.condition}</p>
            </div>
            {item.imageUrl && <img src={item.imageUrl} alt={item.title} className="item-details-image" />}
            <p className="item-details-description">{item.description}</p>
            <div className="item-details-actions">
              {isOwner ? (
                <Link to={`/edit-item/${item.id}`} className="btn btn-secondary">EDIT ITEM</Link>
              ) : submittedRequest ? (
                <p role="status">Your {submittedRequest.request_type.toLowerCase()} request is pending.</p>
              ) : item.availability !== 'Available' ? (
                <p>This item is not currently available to request.</p>
              ) : authLoading ? (
                <span className="skeleton-block skeleton-auth-check" role="status" aria-label="Checking your account" />
              ) : user ? (
                <>
                  <button
                    className="btn btn-primary"
                    onClick={() => submitRequest('Donation')}
                    disabled={Boolean(requestingType)}
                  >
                    {requestingType === 'Donation' ? 'Sending...' : 'Request as Donation'}
                  </button>
                  <button
                    className="btn btn-secondary"
                    onClick={() => submitRequest('Exchange')}
                    disabled={Boolean(requestingType)}
                  >
                    {requestingType === 'Exchange' ? 'Sending...' : 'Request as Exchange'}
                  </button>
                </>
              ) : (
                <p><Link to="/login">Log in</Link> to send a donation or exchange request.</p>
              )}
            </div>
            {requestError && <p className="error-message" role="alert">{requestError}</p>}
          </div>
        </div>
      </div>
    </div>
  );
};

export default ItemDetailsPage;