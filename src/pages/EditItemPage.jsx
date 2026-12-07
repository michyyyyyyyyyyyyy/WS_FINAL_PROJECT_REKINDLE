import React, { useState, useEffect } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { apiRequest, normalizeItem, toFormData } from '../api';
import { useAuth } from '../context/AuthContext';
import { ItemFormSkeleton } from '../components/Skeletons';
import './AddItemPage.css';

const EditItemPage = () => {
  const { itemId } = useParams();
  const navigate = useNavigate();
  const { user, loading: authLoading } = useAuth();
  
  const [item, setItem] = useState(null);
  const [formData, setFormData] = useState({
    title: '',
    description: '',
    category: 'Books',
    condition: 'Like New',
    meeting_place: '',
    contact_number: '',
    facebook_url: '',
    visibility: 'community',
    image: null,
  });
  const [errors, setErrors] = useState({});
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState('');
  const [loadError, setLoadError] = useState('');

  useEffect(() => {
    let active = true;
    if (authLoading) {
      return () => { active = false; };
    }
    if (!user) {
      navigate('/login', { replace: true });
      return () => { active = false; };
    }

    apiRequest(`/api/items/details.php?id=${encodeURIComponent(itemId)}`)
      .then(({ item: foundItem }) => {
        if (!active) return;
        const loadedItem = normalizeItem(foundItem);
        setItem(loadedItem);
        setFormData({
          title: loadedItem.title,
          description: loadedItem.description,
          category: loadedItem.category,
          condition: loadedItem.condition,
          meeting_place: loadedItem.meeting_place || '',
          contact_number: loadedItem.contact_number || '',
          facebook_url: loadedItem.facebook_url || '',
          visibility: loadedItem.visibility_code,
          image: null,
        });
      })
      .catch((err) => {
        if (active) setLoadError(err.message);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => { active = false; };
  }, [itemId, navigate, authLoading, user?.id]);

  const validate = () => {
    const newErrors = {};
    if (!formData.title) newErrors.title = 'Title is required.';
    if (!formData.description) newErrors.description = 'Description is required.';
    if (formData.description.length < 20) newErrors.description = 'Description must be at least 20 characters long.';
    if (!formData.meeting_place.trim()) newErrors.meeting_place = 'Please provide a meeting place.';
    if (!formData.contact_number.trim()) newErrors.contact_number = 'Please provide a contact number.';
    if (!formData.facebook_url.trim()) newErrors.facebook_url = 'Please provide a Facebook profile link.';
    return newErrors;
  };

  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.id]: e.target.value });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const validationErrors = validate();
    setErrors(validationErrors);
    setSubmitError('');
    if (Object.keys(validationErrors).length > 0) {
      return;
    }
    setSubmitting(true);
    try {
      await apiRequest('/api/items/update.php', {
        method: 'POST',
        body: toFormData({
          id: item.id,
          title: formData.title,
          description: formData.description,
          category: formData.category,
          condition: formData.condition,
          meeting_place: formData.meeting_place,
          contact_number: formData.contact_number,
          facebook_url: formData.facebook_url,
          visibility: formData.visibility,
          photo: formData.image,
        }),
      });
      navigate(`/item/${item.id}`);
    } catch (err) {
      setSubmitError(err.message);
      setErrors(err.errors || {});
    } finally {
      setSubmitting(false);
    }
  };

  if (authLoading || !user) {
    return <div className="add-item-page"><p role="status">Checking your account...</p></div>;
  }
  if (loading) {
    return <div className="add-item-page"><div className="container"><ItemFormSkeleton /></div></div>;
  }
  if (!item) {
    return (
      <div className="add-item-page">
        <p role="alert">{loadError || 'Unable to load this item.'}</p>
        <Link to="/items">Back to items</Link>
      </div>
    );
  }

  return (
    <div className="add-item-page">
      <div className="add-item-container">
        <form className="add-item-form" onSubmit={handleSubmit} noValidate>
          <h2 className="form-title">Edit Your Item</h2>
          <p className="form-subtitle">Update the details for "{item.title}"</p>

          <div className="input-group">
            <label htmlFor="title">Item Title</label>
            <input 
              type="text" 
              id="title" 
              placeholder="e.g., Introduction to Algorithms, 3rd Edition" 
              value={formData.title}
              onChange={handleChange}
              className={errors.title ? 'is-invalid' : ''}
            />
            {errors.title && <p className="error-message">{errors.title}</p>}
          </div>

          <div className="input-group">
            <label htmlFor="description">Description</label>
            <textarea 
              id="description" 
              rows="5"
              placeholder="Describe the item, its condition, and any other relevant details."
              value={formData.description}
              onChange={handleChange}
              className={errors.description ? 'is-invalid' : ''}
            ></textarea>
            {errors.description && <p className="error-message">{errors.description}</p>}
          </div>

          <div className="input-group">
            <label htmlFor="category">Category</label>
            <select 
              id="category"
              value={formData.category}
              onChange={handleChange}
            >
              <option>Books</option>
              <option>School Supplies</option>
              <option>Clothing</option>
              <option>Bags</option>
              <option>Household Items</option>
              <option>Electronics</option>
              <option>Other</option>
            </select>
          </div>

          <div className="input-group">
            <label htmlFor="condition">Condition</label>
            <select 
              id="condition"
              value={formData.condition}
              onChange={handleChange}
            >
              <option>New</option>
              <option>Like New</option>
              <option>Good</option>
              <option>Fair</option>
            </select>
          </div>

          <div className="form-section">
            <h3>Owner Contact & Meetup</h3>
            <p className="contact-privacy-note">
              Your name comes from your account. Contact details are visible to users who can view this listing; choose a public place to meet.
            </p>
            <div className="input-group">
              <label htmlFor="meeting_place">Meeting Place</label>
              <input
                type="text"
                id="meeting_place"
                placeholder="e.g., HCDC main lobby"
                value={formData.meeting_place}
                onChange={handleChange}
                className={errors.meeting_place ? 'is-invalid' : ''}
                maxLength={255}
                required
              />
              {errors.meeting_place && <p className="error-message">{errors.meeting_place}</p>}
            </div>
            <div className="input-group">
              <label htmlFor="contact_number">Contact Number</label>
              <input
                type="tel"
                id="contact_number"
                placeholder="e.g., +63 917 123 4567"
                value={formData.contact_number}
                onChange={handleChange}
                className={errors.contact_number ? 'is-invalid' : ''}
                maxLength={32}
                required
              />
              {errors.contact_number && <p className="error-message">{errors.contact_number}</p>}
            </div>
            <div className="input-group">
              <label htmlFor="facebook_url">Facebook Profile Link</label>
              <input
                type="url"
                id="facebook_url"
                placeholder="https://www.facebook.com/your-profile"
                value={formData.facebook_url}
                onChange={handleChange}
                className={errors.facebook_url ? 'is-invalid' : ''}
                maxLength={2048}
                required
              />
              {errors.facebook_url && <p className="error-message">{errors.facebook_url}</p>}
            </div>
          </div>

          <div className="input-group">
            <label htmlFor="visibility">Who can see this item?</label>
            <select id="visibility" value={formData.visibility} onChange={handleChange}>
              <option value="community">Community (Everyone)</option>
              <option value="hcdc_students">HCDC Students Only</option>
            </select>
          </div>

          <div className="input-group">
            <label htmlFor="image">Replace image (optional)</label>
            <input type="file" id="image" accept="image/jpeg,image/png,image/gif,image/webp"
              onChange={(e) => setFormData({ ...formData, image: e.target.files[0] || null })} />
            {errors.photo && <p className="error-message">{errors.photo}</p>}
          </div>

          <div className="form-actions">
            <button type="button" className="btn btn-secondary" onClick={() => navigate(`/item/${item.id}`)}>
              Cancel
            </button>
            {submitError && <p className="error-message" role="alert">{submitError}</p>}
            <button type="submit" className="btn btn-primary" disabled={submitting}>
              {submitting ? 'Saving...' : 'Save Changes'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default EditItemPage;