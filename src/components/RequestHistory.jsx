import React, { useCallback, useEffect, useState } from 'react';
import { apiRequest } from '../api';
import { RequestHistorySkeleton } from './Skeletons';
import './RequestHistory.css';

const RequestCard = ({ request, direction, onStatusChange, updating }) => {
  const isIncoming = direction === 'received';
  return (
    <article className="request-card">
      <div className="request-card-header">
        <h3>{request.item_title}</h3>
        <span className={`request-status status-${request.status.toLowerCase()}`}>{request.status}</span>
      </div>
      <p><strong>Type:</strong> {request.request_type}</p>
      <p><strong>{isIncoming ? 'Requested by:' : 'Item owner:'}</strong> {isIncoming ? request.requester_name : request.owner_name}</p>
      {request.message && <p><strong>Message:</strong> {request.message}</p>}
      <p className="request-date">Submitted {request.created_at}</p>
      <div className="request-actions">
        {isIncoming && request.status === 'Pending' && (
          <>
            <button className="btn btn-primary" disabled={updating} onClick={() => onStatusChange(request.id, 'Accepted')}>
              Accept
            </button>
            <button className="btn btn-secondary" disabled={updating} onClick={() => onStatusChange(request.id, 'Rejected')}>
              Reject
            </button>
          </>
        )}
        {request.status === 'Accepted' && (
          <button className="btn btn-secondary" disabled={updating} onClick={() => onStatusChange(request.id, 'Completed')}>
            Mark completed
          </button>
        )}
      </div>
    </article>
  );
};

const RequestHistory = () => {
  const [sent, setSent] = useState([]);
  const [received, setReceived] = useState([]);
  const [loading, setLoading] = useState(true);
  const [updatingId, setUpdatingId] = useState(null);
  const [error, setError] = useState('');

  const loadHistory = useCallback(async () => {
    setError('');
    try {
      const history = await apiRequest('/api/requests/history.php');
      setSent(history.sent);
      setReceived(history.received);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadHistory();
  }, [loadHistory]);

  const updateStatus = async (requestId, status) => {
    setUpdatingId(requestId);
    setError('');
    try {
      await apiRequest('/api/requests/update-status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ request_id: requestId, status }),
      });
      await loadHistory();
    } catch (err) {
      setError(err.message);
    } finally {
      setUpdatingId(null);
    }
  };

  if (loading) {
    return <RequestHistorySkeleton />;
  }

  return (
    <section className="dashboard-section request-history">
      <h2>Request History</h2>
      {error && <p className="error-message" role="alert">{error}</p>}
      <div className="request-history-columns">
        <section>
          <h3>Requests you sent</h3>
          {sent.length === 0 ? (
            <p className="no-items-message">You have not sent any requests yet.</p>
          ) : sent.map((request) => (
            <RequestCard
              key={request.id}
              request={request}
              direction="sent"
              onStatusChange={updateStatus}
              updating={updatingId === request.id}
            />
          ))}
        </section>
        <section>
          <h3>Requests on your items</h3>
          {received.length === 0 ? (
            <p className="no-items-message">You have not received any requests yet.</p>
          ) : received.map((request) => (
            <RequestCard
              key={request.id}
              request={request}
              direction="received"
              onStatusChange={updateStatus}
              updating={updatingId === request.id}
            />
          ))}
        </section>
      </div>
    </section>
  );
};

export default RequestHistory;
